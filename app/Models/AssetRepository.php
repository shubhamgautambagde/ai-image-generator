<?php
class AssetRepository extends BaseRepository
{
    public function create(array $data): int
    {
        $this->run(
            'INSERT INTO generated_assets (job_id, project_id, user_id, storage_path, original_name, mime_type,
                     width, height, file_size, moderation_status, checksum, created_at)
             VALUES (?,?,?,?,?,?,?,?,?, "pending", ?, UTC_TIMESTAMP())',
            [
                $data['job_id'], $data['project_id'], $data['user_id'], $data['storage_path'],
                $data['original_name'], $data['mime_type'], (int)$data['width'], (int)$data['height'],
                (int)$data['file_size'], $data['checksum'],
            ]
        );
        return $this->lastId();
    }

    public function findByJob(int $jobId): ?array
    {
        return $this->fetchOne('SELECT * FROM generated_assets WHERE job_id = ?', [$jobId]);
    }

    public function find(int $assetId): ?array
    {
        return $this->fetchOne('SELECT * FROM generated_assets WHERE id = ?', [$assetId]);
    }

    /** Ownership gate: every public read/download goes through this method. */
    public function findOwned(int $assetId, int $userId): ?array
    {
        return $this->fetchOne('SELECT * FROM generated_assets WHERE id = ? AND user_id = ?', [$assetId, $userId]);
    }

    public function gallery(int $userId, array $filters = [], int $limit = 24, int $offset = 0): array
    {
        $where = ['a.user_id = ?', 'a.moderation_status = "approved"'];
        $params = [$userId];
        if (!empty($filters['favorite'])) {
            $where[] = 'a.is_favorite = 1';
        }
        if (!empty($filters['aspect'])) {
            $where[] = 'p.aspect_ratio = ?';
            $params[] = $filters['aspect'];
        }
        if (!empty($filters['style'])) {
            $where[] = 'p.style = ?';
            $params[] = $filters['style'];
        }
        if (!empty($filters['q'])) {
            $where[] = 'p.prompt_text LIKE ?';
            $params[] = '%' . $filters['q'] . '%';
        }
        return $this->fetchAll(
            'SELECT a.*, p.prompt_text, p.style, p.aspect_ratio,
                    (SELECT COUNT(*) FROM asset_variants v WHERE v.parent_asset_id = a.id) AS child_count
               FROM generated_assets a
               JOIN image_projects p ON p.id = a.project_id
              WHERE ' . implode(' AND ', $where) . '
              ORDER BY a.id DESC LIMIT ' . $limit . ' OFFSET ' . $offset,
            $params
        );
    }

    public function countGallery(int $userId, array $filters = []): int
    {
        $where = ['a.user_id = ?', 'a.moderation_status = "approved"'];
        $params = [$userId];
        if (!empty($filters['favorite'])) {
            $where[] = 'a.is_favorite = 1';
        }
        $row = $this->fetchOne(
            'SELECT COUNT(*) c FROM generated_assets a JOIN image_projects p ON p.id = a.project_id
              WHERE ' . implode(' AND ', $where),
            $params
        );
        return (int)($row['c'] ?? 0);
    }

    public function toggleFavorite(int $assetId, int $userId): bool
    {
        $asset = $this->findOwned($assetId, $userId);
        if (!$asset) {
            return false;
        }
        $next = $asset['is_favorite'] ? 0 : 1;
        $this->run('UPDATE generated_assets SET is_favorite = ? WHERE id = ?', [$next, $assetId]);
        return (bool)$next;
    }

    public function incrementDownloads(int $assetId): void
    {
        $this->run('UPDATE generated_assets SET downloads_count = downloads_count + 1 WHERE id = ?', [$assetId]);
    }

    public function setModerationStatus(int $assetId, string $status): void
    {
        $this->run('UPDATE generated_assets SET moderation_status = ? WHERE id = ?', [$status, $assetId]);
    }

    public function recordVariant(int $parentId, int $childId, string $modifier): void
    {
        $this->run(
            'INSERT IGNORE INTO asset_variants (parent_asset_id, child_asset_id, prompt_modifier, created_at)
             VALUES (?,?,?,UTC_TIMESTAMP())',
            [$parentId, $childId, $modifier]
        );
    }

    public function variantsOf(int $parentId): array
    {
        return $this->fetchAll(
            'SELECT v.*, a.mime_type, a.width, a.height, a.created_at
               FROM asset_variants v JOIN generated_assets a ON a.id = v.child_asset_id
              WHERE v.parent_asset_id = ? ORDER BY v.id DESC',
            [$parentId]
        );
    }

    public function listForModeration(array $filters = [], int $limit = 25, int $offset = 0): array
    {
        $where = ['a.moderation_status <> "approved"'];
        $params = [];
        if (!empty($filters['status'])) {
            $where[] = 'a.moderation_status = ?';
            $params[] = $filters['status'];
        }
        return $this->fetchAll(
            'SELECT a.*, u.email, p.prompt_text FROM generated_assets a
               JOIN users u ON u.id = a.user_id
               JOIN image_projects p ON p.id = a.project_id
              WHERE ' . implode(' AND ', $where) . '
              ORDER BY a.id DESC LIMIT ' . $limit . ' OFFSET ' . $offset,
            $params
        );
    }

    public function dashboardCounts(int $userId): array
    {
        $row = $this->fetchOne(
            'SELECT COUNT(*) total,
                    SUM(is_favorite) fav,
                    COALESCE(SUM(downloads_count),0) downloads
               FROM generated_assets WHERE user_id = ? AND moderation_status = "approved"',
            [$userId]
        );
        return [
            'total'      => (int)($row['total'] ?? 0),
            'favorites'  => (int)($row['fav'] ?? 0),
            'downloads'  => (int)($row['downloads'] ?? 0),
        ];
    }
}
