<?php
/** In-app notifications (job done/failed, moderation decisions, plan changes). */
class NotificationService
{
    public static function push(int $userId, string $type, string $title, string $body): void
    {
        Database::pdo()->prepare(
            'INSERT INTO notifications (user_id, type, title, body, created_at) VALUES (?, ?, ?, ?, UTC_TIMESTAMP())'
        )->execute([$userId, substr($type, 0, 40), substr($title, 0, 160), substr($body, 0, 1000)]);
    }

    public static function unreadCount(int $userId): int
    {
        $stmt = Database::pdo()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL');
        $stmt->execute([$userId]);
        return (int)$stmt->fetchColumn();
    }
}
