<?php
class NotificationRepository extends BaseRepository
{
    public function listForUser(int $userId, int $limit = 20): array
    {
        return $this->fetchAll('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT ' . $limit, [$userId]);
    }

    public function markRead(int $id, int $userId): void
    {
        $this->run('UPDATE notifications SET read_at = UTC_TIMESTAMP() WHERE id = ? AND user_id = ? AND read_at IS NULL', [$id, $userId]);
    }
}
