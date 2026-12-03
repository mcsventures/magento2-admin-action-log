<?php
declare(strict_types=1);

namespace Mconnect\AdminActionLog\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * Dates in mconnect_admin_action_log are UTC ("Y-m-d H:i:s").
 */
class Log extends AbstractDb
{
    public const TABLE = 'mconnect_admin_action_log';

    protected function _construct()
    {
        $this->_init(self::TABLE, 'log_id');
    }

    public function addRecord(array $row): void
    {
        $this->getConnection()->insert($this->getMainTable(), $row);
    }

    /**
     * Delete rows older than the cutoff in batches, stopping after the time budget. Returns deleted rows.
     */
    public function deleteOlderThan(string $beforeUtc, int $batchSize = 1000, int $seconds = 60): int
    {
        $connection = $this->getConnection();
        $table = $this->getMainTable();
        $deleted = 0;
        $stopAt = microtime(true) + $seconds;
        while (microtime(true) < $stopAt) {
            $ids = $connection->fetchCol(
                $connection->select()
                    ->from($table, ['log_id'])
                    ->where('created_at < ?', $beforeUtc)
                    ->order('log_id ASC')
                    ->limit($batchSize)
            );
            if (!$ids) {
                break;
            }
            $deleted += (int)$connection->delete($table, ['log_id IN (?)' => $ids]);
            if (count($ids) < $batchSize) {
                break;
            }
        }
        return $deleted;
    }
}
