<?php
declare(strict_types=1);

namespace Mconnect\AdminLoginAlert\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Mconnect\AdminLoginAlert\Model\LoginMonitor;
use Psr\Log\LoggerInterface;

/**
 * backend_auth_user_login_failed, payload ['user_name' => string, 'exception' => LocalizedException]
 * (dispatched in Magento\Backend\Model\Auth::login()).
 */
class LoginFailed implements ObserverInterface
{
    /** @var LoginMonitor */
    private $monitor;

    /** @var LoggerInterface */
    private $logger;

    public function __construct(LoginMonitor $monitor, LoggerInterface $logger)
    {
        $this->monitor = $monitor;
        $this->logger = $logger;
    }

    public function execute(Observer $observer)
    {
        try {
            if (!$this->monitor->isEnabled()) {
                return;
            }
            $username = $observer->getEvent()->getData('user_name');
            $this->monitor->handleFailure(is_scalar($username) ? (string)$username : '');
        } catch (\Throwable $e) {
            try {
                $this->logger->error('Login failed observer failed: ' . $e->getMessage());
            } catch (\Throwable $ignored) {
                // Never block an admin login.
            }
        }
    }
}
