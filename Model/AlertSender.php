<?php
declare(strict_types=1);

namespace Mconnect\AdminLoginAlert\Model;

use Magento\Backend\App\Area\FrontNameResolver;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Store\Model\Store;
use Psr\Log\LoggerInterface;

class AlertSender
{
    public const TEMPLATE_NEW_LOGIN = 'mconnect_admin_login_alert_new_login';
    public const TEMPLATE_FAILED_LOGINS = 'mconnect_admin_login_alert_failed_logins';

    /** @var TransportBuilder */
    private $transportBuilder;

    /** @var Config */
    private $config;

    /** @var TimezoneInterface */
    private $timezone;

    /** @var LoggerInterface */
    private $logger;

    public function __construct(
        TransportBuilder $transportBuilder,
        Config $config,
        TimezoneInterface $timezone,
        LoggerInterface $logger
    ) {
        $this->transportBuilder = $transportBuilder;
        $this->config = $config;
        $this->timezone = $timezone;
        $this->logger = $logger;
    }

    public function sendNewLogin(string $username, string $ip, string $userAgent, string $createdAtUtc): bool
    {
        return $this->send(self::TEMPLATE_NEW_LOGIN, [
            'username' => $username,
            'ip' => $ip,
            'browser' => $userAgent !== '' ? $userAgent : '(none)',
            'time' => $this->formatStoreTime($createdAtUtc),
        ]);
    }

    public function sendFailedLogins(
        string $username,
        string $ip,
        string $userAgent,
        string $createdAtUtc,
        int $usernameFailures,
        int $ipFailures,
        int $windowMinutes
    ): bool {
        return $this->send(self::TEMPLATE_FAILED_LOGINS, [
            'username' => $username,
            'ip' => $ip,
            'browser' => $userAgent !== '' ? $userAgent : '(none)',
            'time' => $this->formatStoreTime($createdAtUtc),
            'username_failures' => (string)$usernameFailures,
            'ip_failures' => (string)$ipFailures,
            'window_minutes' => (string)$windowMinutes,
        ]);
    }

    /**
     * @param string $templateId
     * @param array<string, string> $vars
     * @return bool
     */
    private function send(string $templateId, array $vars): bool
    {
        $recipients = $this->config->getRecipients();
        if (!$recipients) {
            $this->logger->warning('No alert recipient configured and no General Contact email set', [
                'template' => $templateId,
            ]);
            return false;
        }

        try {
            $this->transportBuilder
                ->setTemplateIdentifier($templateId)
                ->setTemplateOptions([
                    'area' => FrontNameResolver::AREA_CODE,
                    'store' => Store::DEFAULT_STORE_ID,
                ])
                ->setTemplateVars($vars)
                ->setFromByScope($this->config->getSenderIdentity(), Store::DEFAULT_STORE_ID);
            foreach ($recipients as $email) {
                $this->transportBuilder->addTo($email);
            }
            $this->transportBuilder->getTransport()->sendMessage();
            $this->logger->info('Alert email sent', [
                'template' => $templateId,
                'username' => $vars['username'],
                'ip' => $vars['ip'],
                'to' => implode(',', $recipients),
            ]);
            return true;
        } catch (\Throwable $e) {
            $this->logger->error('Alert email failed: ' . $e->getMessage(), ['template' => $templateId]);
            return false;
        }
    }

    private function formatStoreTime(string $createdAtUtc): string
    {
        try {
            $date = new \DateTime($createdAtUtc, new \DateTimeZone('UTC'));
            $zone = (string)$this->timezone->getConfigTimezone();
            if ($zone !== '') {
                $date->setTimezone(new \DateTimeZone($zone));
            }
            return $date->format('Y-m-d H:i:s T');
        } catch (\Throwable $e) {
            return $createdAtUtc . ' UTC';
        }
    }
}
