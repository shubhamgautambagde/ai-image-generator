<?php
class SessionRepository extends BaseRepository
{
    public function touch(int $userId, string $sessionId): void
    {
        $this->run(
            'INSERT INTO sessions (id, user_id, ip, user_agent, expires_at, created_at, last_activity_at)
             VALUES (?, ?, ?, ?, ?, UTC_TIMESTAMP(), UTC_TIMESTAMP())
             ON DUPLICATE KEY UPDATE user_id = VALUES(user_id), ip = VALUES(ip),
                                     user_agent = VALUES(user_agent), expires_at = VALUES(expires_at),
                                     last_activity_at = UTC_TIMESTAMP()',
            [
                $sessionId, $userId, $_SERVER['REMOTE_ADDR'] ?? 'cli',
                substr($_SERVER['HTTP_USER_AGENT'] ?? 'cli', 0, 255),
                time() + (int)Config::get('app.session_lifetime', 10800),
            ]
        );
    }

    public function prune(int $olderThanSeconds): int
    {
        return $this->run('DELETE FROM sessions WHERE expires_at < ?', [time() - $olderThanSeconds]);
    }
}
