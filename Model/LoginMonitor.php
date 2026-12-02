<?php
declare(strict_types=1);

namespace Mconnect\AdminLoginAlert\Model;

use Magento\Framework\App\CacheInterface;
use Magento\Framework\HTTP\Header;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Mconnect\AdminLoginAlert\Model\ResourceModel\LoginLog as LoginLogResource;

/**
 * Records admin logins and decides when an alert email is due.
 * Callers (the observers) catch every exception, so nothing here can block a login.
 */
class LoginMonitor
{
    private const FLAG_PREFIX = 'MCONNECT_ADMIN_LOGIN_ALERT_FAILED_';
    private const FLAG_LIFETIME = 3600;

    /** @var Config */
    private $config;

    /** @var LoginLogResource */
    private $resource;

    /** @var AlertSender */
    private $alertSender;

    /** @var RemoteAddress */
    private $remoteAddress;

    /** @var Header */
    private $httpHeader;

    /** @var CacheInterface */
    private $cache;

    public function __construct(
        Config $config,
        LoginLogResource $resource,
        AlertSender $alertSender,
        RemoteAddress $remoteAddress,
        Header $httpHeader,
        CacheInterface $cache
    ) {
        $this->config = $config;
        $this->resource = $resource;
        $this->alertSender = $alertSender;
        $this->remoteAddress = $remoteAddress;
        $this->httpHeader = $httpHeader;
        $this->cache = $cache;
    }

    public function isEnabled(): bool
    {
        return $this->config->isEnabled();
    }

    public function handleSuccess(int $userId, string $username): void
    {
        $username = $this->truncate($username, 255);
        $ip = $this->getIp();
        $fullAgent = $this->getUserAgent();
        $agentHash = hash('sha256', $fullAgent);
        $agent = $this->truncate($fullAgent, 255);
        $now = time();
        $nowUtc = gmdate('Y-m-d H:i:s', $now);

        $firstRecord = !$this->resource->hasAnyRowForUser($userId, $username);
        $known = false;
        if (!$firstRecord) {
            $sinceUtc = gmdate('Y-m-d H:i:s', $now - $this->config->getNewDeviceDays() * 86400);
            $known = $this->resource->hasKnownSuccess($userId, $ip, $agentHash, $sinceUtc);
        }

        $this->resource->addRecord(
            $username,
            $userId,
            $ip,
            $agentHash,
            $agent,
            LoginLogResource::RESULT_SUCCESS,
            $nowUtc
        );

        // No successful login on record for this admin yet (first login after install): record it, do not email.
        if ($firstRecord || $known || !$this->config->isNewDeviceEnabled()) {
            return;
        }
        $this->alertSender->sendNewLogin($username, $ip, $agent, $nowUtc);
    }

    public function handleFailure(string $username): void
    {
        $username = $this->truncate($username, 255);
        $ip = $this->getIp();
        $fullAgent = $this->getUserAgent();
        $agentHash = hash('sha256', $fullAgent);
        $agent = $this->truncate($fullAgent, 255);
        $now = time();
        $nowUtc = gmdate('Y-m-d H:i:s', $now);

        $this->resource->addRecord(
            $username,
            null,
            $ip,
            $agentHash,
            $agent,
            LoginLogResource::RESULT_FAILED,
            $nowUtc
        );

        if (!$this->config->isFailedEnabled()) {
            return;
        }

        $threshold = $this->config->getFailedThreshold();
        $window = $this->config->getFailedWindowMinutes();
        $sinceUtc = gmdate('Y-m-d H:i:s', $now - $window * 60);

        $userFailures = $username !== '' ? $this->resource->countFailuresByUsername($username, $sinceUtc) : 0;
        $ipFailures = $ip !== '' ? $this->resource->countFailuresByIp($ip, $sinceUtc) : 0;

        $flags = [];
        if ($userFailures >= $threshold) {
            $flags[] = self::FLAG_PREFIX . 'USER_' . hash('sha256', strtolower($username));
        }
        if ($ipFailures >= $threshold) {
            $flags[] = self::FLAG_PREFIX . 'IP_' . hash('sha256', $ip);
        }
        if (!$flags) {
            return;
        }

        $due = false;
        foreach ($flags as $flag) {
            if (!$this->cache->load($flag)) {
                $due = true;
            }
        }
        if (!$due) {
            return;
        }
        foreach ($flags as $flag) {
            $this->cache->save('1', $flag, [], self::FLAG_LIFETIME);
        }

        $this->alertSender->sendFailedLogins($username, $ip, $agent, $nowUtc, $userFailures, $ipFailures, $window);
    }

    private function getIp(): string
    {
        $ip = $this->remoteAddress->getRemoteAddress();
        return is_string($ip) ? $this->truncate($ip, 45) : '';
    }

    private function getUserAgent(): string
    {
        return (string)$this->httpHeader->getHttpUserAgent(true);
    }

    private function truncate(string $value, int $length): string
    {
        $value = trim($value);
        if (function_exists('mb_substr')) {
            return (string)mb_substr($value, 0, $length, 'UTF-8');
        }
        return substr($value, 0, $length);
    }
}
