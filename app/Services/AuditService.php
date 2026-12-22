<?php
/** Append-only audit log for security and business-critical actions. */
class AuditService
{
    public static function log(string $action, string $subjectType = '', ?int $subjectId = null, array $detail = []): void
    {
        try {
            $pdo = Database::pdo();
            $pdo->prepare(
                'INSERT INTO audit_logs (actor_user_id, action, subject_type, subject_id, ip, detail, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, UTC_TIMESTAMP())'
            )->execute([
                Auth::id(),
                substr($action, 0, 120),
                substr($subjectType, 0, 60),
                $subjectId,
                substr($_SERVER['REMOTE_ADDR'] ?? 'cli', 0, 45),
                json_encode($detail, JSON_UNESCAPED_UNICODE),
            ]);
        } catch (Throwable $e) {
            Logger::error('audit write failed', ['action' => $action, 'error' => $e->getMessage()]);
        }
    }
}
