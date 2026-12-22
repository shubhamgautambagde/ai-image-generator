<?php
class AuditRepository extends BaseRepository
{
    public function list(array $filters = [], int $limit = 50, int $offset = 0): array
    {
        $where = [];
        $params = [];
        if (!empty($filters['action'])) {
            $where[] = 'action LIKE ?';
            $params[] = '%' . $filters['action'] . '%';
        }
        if (!empty($filters['user_id'])) {
            $where[] = 'actor_user_id = ?';
            $params[] = $filters['user_id'];
        }
        return $this->fetchAll(
            'SELECT a.*, u.email FROM audit_logs a LEFT JOIN users u ON u.id = a.actor_user_id
              ' . ($where ? 'WHERE ' . implode(' AND ', $where) : '') . '
              ORDER BY a.id DESC LIMIT ' . $limit . ' OFFSET ' . $offset,
            $params
        );
    }
}
