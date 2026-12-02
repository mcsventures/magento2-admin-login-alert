<?php
declare(strict_types=1);

namespace Mconnect\AdminLoginAlert\Cron;

use Mconnect\AdminLoginAlert\Model\Config;
use Mconnect\AdminLoginAlert\Model\ResourceModel\LoginLog as LoginLogResource;
use Psr\Log\LoggerInterface;

class CleanLog
{
    /** @var Config */
    private $config;

    /** @var LoginLogResource */
    private $resource;

    /** @var LoggerInterface */
    private $logger;

    public function __construct(Config $config, LoginLogResource $resource, LoggerInterface $logger)
    {
        $this->config = $config;
        $this->resource = $resource;
        $this->logger = $logger;
    }

    public function execute(): void
    {
        if (!$this->config->isEnabled()) {
            return;
        }
        try {
            $beforeUtc = gmdate('Y-m-d H:i:s', time() - $this->config->getRetentionDays() * 86400);
            $deleted = $this->resource->deleteOlderThan($beforeUtc);
            if ($deleted > 0) {
                $this->logger->info('Old login history removed', ['rows' => $deleted, 'before_utc' => $beforeUtc]);
            }
        } catch (\Throwable $e) {
            $this->logger->error('Login history cleanup failed: ' . $e->getMessage());
        }
    }
}
