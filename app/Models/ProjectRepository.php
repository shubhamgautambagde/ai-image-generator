<?php
class ProjectRepository extends BaseRepository
{
    public function create(array $data): int
    {
        $this->run(
            'INSERT INTO image_projects (workspace_id, user_id, title, prompt_text, negative_prompt, style, aspect_ratio, resolution, seed, status, created_at, updated_at)
             VALUES (?,?,?,?,?,?,?,?,?,"draft",UTC_TIMESTAMP(),UTC_TIMESTAMP())',
            [
                $data['workspace_id'], $data['user_id'], $data['title'], $data['prompt_text'],
                $data['negative_prompt'] ?? '', $data['style'], $data['aspect_ratio'],
                $data['resolution'], $data['seed'] ?? null,
            ]
        );
        return $this->lastId();
    }

    public function findOwned(int $projectId, int $userId): ?array
    {
        return $this->fetchOne('SELECT * FROM image_projects WHERE id = ? AND user_id = ?', [$projectId, $userId]);
    }

    public function find(int $projectId): ?array
    {
        return $this->fetchOne('SELECT * FROM image_projects WHERE id = ?', [$projectId]);
    }

    public function updateStatus(int $projectId, string $status): void
    {
        $this->run('UPDATE image_projects SET status = ?, updated_at = UTC_TIMESTAMP() WHERE id = ?', [$status, $projectId]);
    }

    public function listForUser(int $userId, array $filters = [], int $limit = 24, int $offset = 0): array
    {
        $where = ['user_id = ?'];
        $params = [$userId];
        if (!empty($filters['style'])) {
            $where[] = 'style = ?';
            $params[] = $filters['style'];
        }
        if (!empty($filters['q'])) {
            $where[] = 'prompt_text LIKE ?';
            $params[] = '%' . $filters['q'] . '%';
        }
        return $this->fetchAll(
            'SELECT p.*, (SELECT COUNT(*) FROM image_jobs j WHERE j.project_id = p.id) AS job_count
               FROM image_projects p WHERE ' . implode(' AND ', $where) . '
              ORDER BY p.id DESC LIMIT ' . $limit . ' OFFSET ' . $offset,
            $params
        );
    }
}
