<?php
class WorkspaceRepository extends BaseRepository
{
    public function findByOwner(int $userId): ?array
    {
        return $this->fetchOne('SELECT * FROM workspaces WHERE owner_user_id = ?', [$userId]);
    }

    public function createForOwner(int $userId, string $name, ?int $planId = null): int
    {
        $this->run(
            'INSERT INTO workspaces (owner_user_id, name, plan_id, created_at, updated_at) VALUES (?, ?, ?, UTC_TIMESTAMP(), UTC_TIMESTAMP())',
            [$userId, $name, $planId]
        );
        return $this->lastId();
    }

    public function setPlan(int $workspaceId, ?int $planId): void
    {
        $this->run('UPDATE workspaces SET plan_id = ?, updated_at = UTC_TIMESTAMP() WHERE id = ?', [$planId, $workspaceId]);
    }

    /** Row lock used to serialize credit/quota operations for one user. */
    public function lockForOwner(int $userId): ?array
    {
        return $this->fetchOne('SELECT * FROM workspaces WHERE owner_user_id = ? FOR UPDATE', [$userId]);
    }
}
