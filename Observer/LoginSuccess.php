<?php
declare(strict_types=1);

namespace Mconnect\AdminLoginAlert\Observer;

use Magento\Framework\DataObject;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Mconnect\AdminLoginAlert\Model\LoginMonitor;
use Psr\Log\LoggerInterface;

/**
 * backend_auth_user_login_success, payload ['user' => Magento\User\Model\User]
 * (dispatched in Magento\Backend\Model\Auth::login()).
 */
class LoginSuccess implements ObserverInterface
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
            $user = $observer->getEvent()->getData('user');
            if (!$user instanceof DataObject || !$user->getId()) {
                return;
            }
            $this->monitor->handleSuccess((int)$user->getId(), (string)$user->getData('username'));
        } catch (\Throwable $e) {
            try {
                $this->logger->error('Login success observer failed: ' . $e->getMessage());
            } catch (\Throwable $ignored) {
                // Never block an admin login.
            }
        }
    }
}
