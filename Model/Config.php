<?php
declare(strict_types=1);

namespace Mconnect\AdminActionLog\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;

/**
 * Admin actions are not tied to a store view, so every value is read at default scope.
 */
class Config
{
    private const PREFIX = 'mconnect_admin_action_log/';

    /** @var ScopeConfigInterface */
    private $scopeConfig;

    public function __construct(ScopeConfigInterface $scopeConfig)
    {
        $this->scopeConfig = $scopeConfig;
    }

    public function isEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::PREFIX . 'general/enabled');
    }

    public function isGroupEnabled(string $group): bool
    {
        return $this->isEnabled() && $this->scopeConfig->isSetFlag(self::PREFIX . 'entities/' . $group);
    }

    public function logBulkRows(): bool
    {
        return $this->scopeConfig->isSetFlag(self::PREFIX . 'general/log_bulk_rows');
    }

    public function showHistoryButtons(): bool
    {
        return $this->isEnabled() && $this->scopeConfig->isSetFlag(self::PREFIX . 'general/history_buttons');
    }

    public function getRetentionDays(): int
    {
        $value = (int)$this->scopeConfig->getValue(self::PREFIX . 'log/retention_days');
        return $value > 0 ? $value : 90;
    }
}
