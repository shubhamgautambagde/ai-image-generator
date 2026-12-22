<?php
/**
 * Database-backed fixed-window limiter for public/auth endpoints. Table: rate_limits.
 * Key = route + identity (ip or email). Blocks while blocked_until in the future.
 */
class RateLimiter
{
    public static function tooMany(string $key, int $maxHits, int $windowSeconds): bool
    {
        $pdo = Database::pdo();
        $now = time();
        $row = $pdo->prepare('SELECT hits, blocked_until FROM rate_limits WHERE rl_key = ?');
        $row->execute([$key]);
        $row = $row->fetch();
        if ($row && (int)$row['blocked_until'] > $now) {
            return true;
        }
        if (!$row) {
            return false;
        }
        $windowStart = $now - $windowSeconds;
        return (int)$row['hits'] >= $maxHits && strtotime((string)$row['created_at']) > $windowStart;
    }

    public static function hit(string $key, int $lockSeconds = 900): void
    {
        $pdo = Database::pdo();
        $pdo->prepare(
            'INSERT INTO rate_limits (rl_key, hits, blocked_until, created_at) VALUES (?, 1, 0, UTC_TIMESTAMP())
             ON DUPLICATE KEY UPDATE hits = hits + 1, created_at = UTC_TIMESTAMP()'
        )->execute([$key]);
        $count = (int)$pdo->query("SELECT hits FROM rate_limits WHERE rl_key = " . $pdo->quote($key))->fetchColumn();
        if ($count >= 5) {
            $pdo->prepare('UPDATE rate_limits SET blocked_until = ? WHERE rl_key = ?')
                ->execute([time() + $lockSeconds, $key]);
        }
    }

    public static function reset(string $key): void
    {
        Database::pdo()->prepare('DELETE FROM rate_limits WHERE rl_key = ?')->execute([$key]);
    }
}
