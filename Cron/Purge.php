<?php
declare(strict_types=1);

namespace Mconnect\AdminActionLog\Cron;

use Mconnect\AdminActionLog\Model\Config;
use Mconnect\AdminActionLog\Model\ResourceModel\Log as LogResource;
use Psr\Log\LoggerInterface;

/**
 * Deletes log rows older than the retention setting. Runs even when logging is switched off,
 * so old rows still expire.
 */
class Purge
{
    /** @var Config */
    private $config;

    /** @var LogResource */
    private $resource;

    /** @var LoggerInterface */
    private $logger;

    public function __construct(Config $config, LogResource $resource, LoggerInterface $logger)
    {
        $this->config = $config;
        $this->resource = $resource;
        $this->logger = $logger;
    }

    public function execute(): void
    {
        try {
            $beforeUtc = gmdate('Y-m-d H:i:s', time() - $this->config->getRetentionDays() * 86400);
            $deleted = $this->resource->deleteOlderThan($beforeUtc);
            if ($deleted > 0) {
                $this->logger->info('Old admin action log rows removed', ['rows' => $deleted, 'before_utc' => $beforeUtc]);
            }
        } catch (\Throwable $e) {
            $this->logger->error('Admin action log purge failed: ' . $e->getMessage());
        }
    }
}
