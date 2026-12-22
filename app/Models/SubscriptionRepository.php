<?php
class SubscriptionRepository extends BaseRepository
{
    public function activeForUser(int $userId): ?array
    {
        return $this->fetchOne(
            'SELECT s.*, p.name AS plan_name, p.slug AS plan_slug, p.monthly_credits, p.max_dimension
               FROM subscriptions s JOIN plans p ON p.id = s.plan_id
              WHERE s.user_id = ? AND s.status = "active" ORDER BY s.id DESC LIMIT 1',
            [$userId]
        );
    }

    public function activate(int $userId, int $planId, string $periodEnd): int
    {
        $this->run(
            'INSERT INTO subscriptions (user_id, plan_id, status, current_period_end, created_at, updated_at)
             VALUES (?, ?, "active", ?, UTC_TIMESTAMP(), UTC_TIMESTAMP())',
            [$userId, $planId, $periodEnd]
        );
        return $this->lastId();
    }

    public function cancel(int $userId): void
    {
        $this->run(
            'UPDATE subscriptions SET status = "cancelled", cancelled_at = UTC_TIMESTAMP(), updated_at = UTC_TIMESTAMP()
              WHERE user_id = ? AND status = "active"',
            [$userId]
        );
    }
}
