<?php
class WebhookRepository extends BaseRepository
{
    public function seen(string $provider, string $eventRef): bool
    {
        $row = $this->fetchOne('SELECT id FROM webhook_events WHERE provider = ? AND event_ref = ?', [$provider, $eventRef]);
        return $row !== null;
    }

    public function record(string $provider, string $eventRef, string $payloadHash, string $status = 'received'): int
    {
        $this->run(
            'INSERT IGNORE INTO webhook_events (provider, event_ref, payload_hash, status, created_at)
             VALUES (?,?,?,?,UTC_TIMESTAMP())',
            [$provider, $eventRef, $payloadHash, $status]
        );
        return $this->lastId();
    }

    public function markProcessed(int $id): void
    {
        $this->run('UPDATE webhook_events SET status = "processed", processed_at = UTC_TIMESTAMP() WHERE id = ?', [$id]);
    }
}
