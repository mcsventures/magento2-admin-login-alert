<?php
declare(strict_types=1);

namespace Mconnect\AdminLoginAlert\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;

/**
 * Admin logins are not tied to a store view, so every value is read at default scope.
 */
class Config
{
    private const PREFIX = 'mconnect_admin_login_alert/';
    private const XML_PATH_GENERAL_EMAIL = 'trans_email/ident_general/email';

    /** @var ScopeConfigInterface */
    private $scopeConfig;

    public function __construct(ScopeConfigInterface $scopeConfig)
    {
        $this->scopeConfig = $scopeConfig;
    }

    public function isEnabled(): bool
    {
        return $this->flag('general/enabled');
    }

    public function isNewDeviceEnabled(): bool
    {
        return $this->isEnabled() && $this->flag('new_device/enabled');
    }

    public function isFailedEnabled(): bool
    {
        return $this->isEnabled() && $this->flag('failed/enabled');
    }

    public function getNewDeviceDays(): int
    {
        return $this->positiveInt('new_device/days', 90);
    }

    public function getFailedThreshold(): int
    {
        return $this->positiveInt('failed/threshold', 5);
    }

    public function getFailedWindowMinutes(): int
    {
        return $this->positiveInt('failed/window_minutes', 15);
    }

    public function getRetentionDays(): int
    {
        return $this->positiveInt('log/retention_days', 90);
    }

    public function getSenderIdentity(): string
    {
        $value = trim((string)$this->value('general/sender'));
        return $value !== '' ? $value : 'general';
    }

    /**
     * @return string[]
     */
    public function getRecipients(): array
    {
        $result = [];
        foreach (explode(',', (string)$this->value('general/recipients')) as $email) {
            $email = trim($email);
            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $result[] = $email;
            }
        }
        if (!$result) {
            $fallback = trim((string)$this->scopeConfig->getValue(self::XML_PATH_GENERAL_EMAIL));
            if ($fallback !== '' && filter_var($fallback, FILTER_VALIDATE_EMAIL)) {
                $result[] = $fallback;
            }
        }
        return array_values(array_unique($result));
    }

    /**
     * @return mixed
     */
    private function value(string $path)
    {
        return $this->scopeConfig->getValue(self::PREFIX . $path);
    }

    private function flag(string $path): bool
    {
        return $this->scopeConfig->isSetFlag(self::PREFIX . $path);
    }

    private function positiveInt(string $path, int $default): int
    {
        $value = (int)$this->value($path);
        return $value > 0 ? $value : $default;
    }
}
