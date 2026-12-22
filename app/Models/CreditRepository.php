<?php
/**
 * Credit ledger. Balance = SUM(amount) signed entries. Mutating methods that reserve or
 * refund credits must run inside a transaction begun by the service (which also locks
 * the workspace row) to prevent quota races.
 */
class CreditRepository extends BaseRepository
{
    public function balance(int $userId): int
    {
        $row = $this->fetchOne('SELECT COALESCE(SUM(amount),0) AS bal FROM credit_ledger WHERE user_id = ?', [$userId]);
        return (int)$row['bal'];
    }

    public function latestBalanceAfter(int $userId): int
    {
        $row = $this->fetchOne(
            'SELECT balance_after FROM credit_ledger WHERE user_id = ? ORDER BY id DESC LIMIT 1',
            [$userId]
        );
        return $row ? (int)$row['balance_after'] : 0;
    }

    public function record(int $userId, string $eventType, int $amount, ?int $jobId, string $reason): int
    {
        $balance = $this->balance($userId) + $amount;
        $this->run(
            'INSERT INTO credit_ledger (user_id, job_id, event_type, amount, balance_after, reason, created_at)
             VALUES (?, ?, ?, ?, ?, ?, UTC_TIMESTAMP())',
            [$userId, $jobId, $eventType, $amount, $balance, $reason]
        );
        return $this->lastId();
    }

    public function listForUser(int $userId, int $limit = 50, int $offset = 0): array
    {
        return $this->fetchAll(
            'SELECT * FROM credit_ledger WHERE user_id = ? ORDER BY id DESC LIMIT ' . $limit . ' OFFSET ' . $offset,
            [$userId]
        );
    }

    public function entriesForJob(int $jobId): array
    {
        return $this->fetchAll('SELECT * FROM credit_ledger WHERE job_id = ? ORDER BY id', [$jobId]);
    }

    public function lastEntryForJob(int $jobId): ?array
    {
        return $this->fetchOne('SELECT * FROM credit_ledger WHERE job_id = ? ORDER BY id DESC LIMIT 1', [$jobId]);
    }
}
