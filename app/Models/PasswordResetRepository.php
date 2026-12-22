<?php
class PasswordResetRepository extends BaseRepository
{
    public function create(int $userId, string $tokenPlain): string
    {
        $hash = hash('sha256', $tokenPlain);
        $this->run(
            'INSERT INTO password_reset_tokens (user_id, token_hash, expires_at, created_at)
             VALUES (?, ?, UTC_TIMESTAMP() + INTERVAL ? SECOND, UTC_TIMESTAMP())',
            [$userId, $hash, (int)Config::get('security.reset_token_ttl', 3600)]
        );
        return $tokenPlain;
    }

    public function findValid(string $tokenPlain): ?array
    {
        $hash = hash('sha256', $tokenPlain);
        return $this->fetchOne(
            'SELECT * FROM password_reset_tokens WHERE token_hash = ? AND used_at IS NULL AND expires_at > UTC_TIMESTAMP()',
            [$hash]
        );
    }

    public function markUsed(int $id): void
    {
        $this->run('UPDATE password_reset_tokens SET used_at = UTC_TIMESTAMP() WHERE id = ?', [$id]);
    }

    public function invalidateAllForUser(int $userId): void
    {
        $this->run('UPDATE password_reset_tokens SET used_at = UTC_TIMESTAMP() WHERE user_id = ? AND used_at IS NULL', [$userId]);
    }
}
