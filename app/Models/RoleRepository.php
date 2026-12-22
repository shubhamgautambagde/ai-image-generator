<?php
class RoleRepository extends BaseRepository
{
    public function findBySlug(string $slug): ?array
    {
        return $this->fetchOne('SELECT * FROM roles WHERE slug = ?', [$slug]);
    }

    public function assign(int $userId, string $slug): void
    {
        $role = $this->findBySlug($slug);
        if (!$role) {
            throw new RuntimeException("Unknown role: $slug");
        }
        $this->run(
            'INSERT IGNORE INTO user_roles (user_id, role_id) VALUES (?, ?)',
            [$userId, $role['id']]
        );
    }

    public function revoke(int $userId, string $slug): void
    {
        $role = $this->findBySlug($slug);
        if ($role) {
            $this->run('DELETE FROM user_roles WHERE user_id = ? AND role_id = ?', [$userId, $role['id']]);
        }
    }

    public function permissionSlugsFor(int $userId): array
    {
        $rows = $this->fetchAll(
            'SELECT DISTINCT p.slug FROM user_roles ur
               JOIN role_permissions rp ON rp.role_id = ur.role_id
               JOIN permissions p ON p.id = rp.permission_id
              WHERE ur.user_id = ?',
            [$userId]
        );
        return array_column($rows, 'slug');
    }
}
