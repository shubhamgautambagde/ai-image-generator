<?php
class JobRepository extends BaseRepository
{
    public function create(array $data): int
    {
        $this->run(
            'INSERT INTO image_jobs (project_id, user_id, provider, status, attempts, reserved_credits, queued_at)
             VALUES (?, ?, ?, "queued", 0, ?, UTC_TIMESTAMP())',
            [$data['project_id'], $data['user_id'], $data['provider'], (int)$data['reserved_credits']]
        );
        return $this->lastId();
    }

    public function find(int $jobId): ?array
    {
        return $this->fetchOne('SELECT j.*, p.prompt_text, p.negative_prompt, p.seed, p.style, p.aspect_ratio, p.resolution, p.title
                             FROM image_jobs j JOIN image_projects p ON p.id = j.project_id
                            WHERE j.id = ?', [$jobId]);
    }

    public function findOwned(int $jobId, int $userId): ?array
    {
        return $this->fetchOne(
            'SELECT j.*, p.prompt_text, p.negative_prompt, p.seed, p.style, p.aspect_ratio, p.resolution, p.title
               FROM image_jobs j JOIN image_projects p ON p.id = j.project_id
              WHERE j.id = ? AND j.user_id = ?',
            [$jobId, $userId]
        );
    }

    public function markProcessing(int $jobId): void
    {
        $this->run(
            'UPDATE image_jobs SET status = "processing", attempts = attempts + 1, started_at = COALESCE(started_at, UTC_TIMESTAMP()) WHERE id = ?',
            [$jobId]
        );
    }

    public function finish(int $jobId, string $status, string $errorCode = '', string $errorMessage = ''): void
    {
        $this->run(
            'UPDATE image_jobs SET status = ?, error_code = ?, error_message = ?, finished_at = UTC_TIMESTAMP() WHERE id = ?',
            [$status, $errorCode, substr($errorMessage, 0, 500), $jobId]
        );
    }

    public function recordProviderId(int $jobId, string $providerJobId): void
    {
        $this->run('UPDATE image_jobs SET provider_job_id = ? WHERE id = ?', [$providerJobId, $jobId]);
    }

    public function nextDue(int $limit = 5): array
    {
        return $this->fetchAll(
            'SELECT j.*, p.prompt_text, p.negative_prompt, p.seed, p.style, p.aspect_ratio, p.resolution
               FROM image_jobs j JOIN image_projects p ON p.id = j.project_id
              WHERE j.status = "queued" AND j.queued_at <= UTC_TIMESTAMP()
              ORDER BY j.id ASC LIMIT ' . (int)$limit
        );
    }

    public function listForUser(int $userId, array $filters = [], int $limit = 20, int $offset = 0): array
    {
        $where = ['j.user_id = ?'];
        $params = [$userId];
        if (!empty($filters['status'])) {
            $where[] = 'j.status = ?';
            $params[] = $filters['status'];
        }
        return $this->fetchAll(
            'SELECT j.*, p.prompt_text, p.style, p.aspect_ratio,
                    (SELECT a.id FROM generated_assets a WHERE a.job_id = j.id LIMIT 1) AS asset_id
               FROM image_jobs j JOIN image_projects p ON p.id = j.project_id
              WHERE ' . implode(' AND ', $where) . '
              ORDER BY j.id DESC LIMIT ' . $limit . ' OFFSET ' . $offset,
            $params
        );
    }

    public function listAdmin(array $filters = [], int $limit = 25, int $offset = 0): array
    {
        $where = [];
        $params = [];
        if (!empty($filters['status'])) {
            $where[] = 'j.status = ?';
            $params[] = $filters['status'];
        }
        return $this->fetchAll(
            'SELECT j.*, u.email, p.prompt_text
               FROM image_jobs j
               JOIN users u ON u.id = j.user_id
               JOIN image_projects p ON p.id = j.project_id
              ' . ($where ? 'WHERE ' . implode(' AND ', $where) : '') . '
              ORDER BY j.id DESC LIMIT ' . $limit . ' OFFSET ' . $offset,
            $params
        );
    }

    public function statusCounts(): array
    {
        $rows = $this->fetchAll('SELECT status, COUNT(*) c FROM image_jobs GROUP BY status');
        $out = [];
        foreach ($rows as $r) {
            $out[$r['status']] = (int)$r['c'];
        }
        return $out + ['queued' => 0, 'processing' => 0, 'succeeded' => 0, 'failed' => 0, 'rejected' => 0, 'cancelled' => 0];
    }
}
