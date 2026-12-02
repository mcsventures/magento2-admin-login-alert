<?php
declare(strict_types=1);

namespace Mconnect\AdminLoginAlert\Model\ResourceModel;

use Magento\Framework\DB\Sql\Expression;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * All dates in mconnect_admin_login_log are UTC ("Y-m-d H:i:s"). Magento sets the
 * MySQL session time zone to +00:00, and rows are written with an explicit UTC value.
 */
class LoginLog extends AbstractDb
{
    public const TABLE = 'mconnect_admin_login_log';
    public const RESULT_SUCCESS = 1;
    public const RESULT_FAILED = 0;

    protected function _construct()
    {
        $this->_init(self::TABLE, 'entity_id');
    }

    public function addRecord(
        string $username,
        ?int $userId,
        string $ip,
        string $userAgentHash,
        string $userAgent,
        int $result,
        string $createdAtUtc
    ): void {
        $this->getConnection()->insert($this->getMainTable(), [
            'username' => $username,
            'user_id' => $userId,
            'ip' => $ip,
            'user_agent_hash' => $userAgentHash,
            'user_agent' => $userAgent,
            'result' => $result,
            'created_at' => $createdAtUtc,
        ]);
    }

    /** True when this admin has at least one successful login on record. */
    public function hasAnyRowForUser(int $userId, string $username): bool
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getMainTable(), ['entity_id'])
            ->where('result = ?', 1)
            ->where(
                $connection->quoteInto('user_id = ?', $userId) . ' OR ' . $connection->quoteInto('username = ?', $username)
            )
            ->limit(1);
        return (bool)$connection->fetchOne($select);
    }

    public function hasKnownSuccess(int $userId, string $ip, string $userAgentHash, string $sinceUtc): bool
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getMainTable(), ['entity_id'])
            ->where('user_id = ?', $userId)
            ->where('result = ?', self::RESULT_SUCCESS)
            ->where('ip = ?', $ip)
            ->where('user_agent_hash = ?', $userAgentHash)
            ->where('created_at >= ?', $sinceUtc)
            ->limit(1);
        return (bool)$connection->fetchOne($select);
    }

    public function countFailuresByUsername(string $username, string $sinceUtc): int
    {
        return $this->countFailures('username', $username, $sinceUtc);
    }

    public function countFailuresByIp(string $ip, string $sinceUtc): int
    {
        return $this->countFailures('ip', $ip, $sinceUtc);
    }

    /**
     * Delete rows older than the cutoff in batches. Returns the number of deleted rows.
     */
    public function deleteOlderThan(string $beforeUtc, int $batchSize = 1000, int $maxBatches = 1000): int
    {
        $connection = $this->getConnection();
        $table = $this->getMainTable();
        $deleted = 0;
        for ($i = 0; $i < $maxBatches; $i++) {
            $ids = $connection->fetchCol(
                $connection->select()
                    ->from($table, ['entity_id'])
                    ->where('created_at < ?', $beforeUtc)
                    ->order('entity_id ASC')
                    ->limit($batchSize)
            );
            if (!$ids) {
                break;
            }
            $deleted += (int)$connection->delete($table, ['entity_id IN (?)' => $ids]);
            if (count($ids) < $batchSize) {
                break;
            }
        }
        return $deleted;
    }

    private function countFailures(string $column, string $value, string $sinceUtc): int
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getMainTable(), ['cnt' => new Expression('COUNT(*)')])
            ->where($column . ' = ?', $value)
            ->where('result = ?', self::RESULT_FAILED)
            ->where('created_at >= ?', $sinceUtc);
        return (int)$connection->fetchOne($select);
    }
}
