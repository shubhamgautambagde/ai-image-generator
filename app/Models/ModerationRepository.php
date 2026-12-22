<?php
class ModerationRepository extends BaseRepository
{
    public function record(?int $assetId, ?int $jobId, string $rule, string $verdict, string $reason, ?int $actorId): void
    {
        $this->run(
            'INSERT INTO moderation_events (asset_id, job_id, rule_name, verdict, reason, actor_user_id, created_at)
             VALUES (?,?,?,?,?,?,UTC_TIMESTAMP())',
            [$assetId, $jobId, $rule, $verdict, substr($reason, 0, 500), $actorId]
        );
    }

    public function eventsForAsset(int $assetId, int $limit = 20): array
    {
        return $this->fetchAll(
            'SELECT m.*, u.email AS actor_email FROM moderation_events m
               LEFT JOIN users u ON u.id = m.actor_user_id
              WHERE m.asset_id = ? ORDER BY m.id DESC LIMIT ' . $limit,
            [$assetId]
        );
    }
}
