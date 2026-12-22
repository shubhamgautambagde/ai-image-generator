<?php
class UserRepository extends BaseRepository
{
    public function findByEmail(string $email): ?array
    {
        return $this->fetchOne(
            'SELECT u.*, r.slug AS role_slug,
                    (SELECT GROUP_CONCAT(p.slug) FROM user_roles ur
                       JOIN role_permissions rp ON rp.role_id = ur.role_id
                       JOIN permissions p ON p.id = rp.permission_id
                      WHERE ur.user_id = u.id) AS permission_csv
               FROM users u
               LEFT JOIN user_roles ur ON ur.user_id = u.id
               LEFT JOIN roles r ON r.id = ur.role_id
              WHERE u.email = ? LIMIT 1',
            [mb_strtolower(trim($email))]
        );
    }

    public function findActive(int $id): ?array
    {
        $row = $this->fetchOne(
            'SELECT u.*, r.slug AS role_slug,
                    (SELECT GROUP_CONCAT(p.slug) FROM user_roles ur
                       JOIN role_permissions rp ON rp.role_id = ur.role_id
                       JOIN permissions p ON p.id = rp.permission_id
                      WHERE ur.user_id = u.id) AS permission_csv
               FROM users u
               LEFT JOIN user_roles ur ON ur.user_id = u.id
               LEFT JOIN roles r ON r.id = ur.role_id
              WHERE u.id = ? LIMIT 1',
            [$id]
        );
        if ($row && $row['permission_csv']) {
            $row['permissions'] = explode(',', $row['permission_csv']);
        } else {
            $row['permissions'] = [];
        }
        return $row;
    }

    public function create(string $email, string $passwordHash, string $fullName, string $timezone, string $locale): int
    {
        $pdo = $this->pdo();
        $pdo->prepare(
            'INSERT INTO users (email, password_hash, full_name, timezone, locale, status, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, "active", UTC_TIMESTAMP(), UTC_TIMESTAMP())'
        )->execute([mb_strtolower(trim($email)), $passwordHash, $fullName, $timezone, $locale]);
        return $this->lastId();
    }

    public function updatePasswordHash(int $userId, string $hash): void
    {
        $this->run('UPDATE users SET password_hash = ?, updated_at = UTC_TIMESTAMP() WHERE id = ?', [$hash, $userId]);
    }

    public function recordLogin(int $userId): void
    {
        $this->run('UPDATE users SET last_login_at = UTC_TIMESTAMP() WHERE id = ?', [$userId]);
    }

    public function updateProfile(int $userId, array $fields): void
    {
        $allowed = ['full_name' => 'full_name', 'timezone' => 'timezone', 'locale' => 'locale'];
        $sets = [];
        $params = [];
        foreach ($fields as $k => $v) {
            if (isset($allowed[$k])) {
                $sets[] = $allowed[$k] . ' = ?';
                $params[] = $v;
            }
        }
        if (!$sets) {
            return;
        }
        $params[] = $userId;
        $this->run('UPDATE users SET ' . implode(', ', $sets) . ', updated_at = UTC_TIMESTAMP() WHERE id = ?', $params);
    }

    public function setStatus(int $userId, string $status): void
    {
        $this->run('UPDATE users SET status = ?, updated_at = UTC_TIMESTAMP() WHERE id = ?', [$status, $userId]);
    }

    public function softDelete(int $userId): void
    {
        $this->run('UPDATE users SET status = "deleted", updated_at = UTC_TIMESTAMP() WHERE id = ?', [$userId]);
    }

    public function list(array $filters = [], int $limit = 20, int $offset = 0): array
    {
        $where = [];
        $params = [];
        if (!empty($filters['status'])) {
            $where[] = 'u.status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['q'])) {
            $where[] = '(u.email LIKE ? OR u.full_name LIKE ?)';
            $params[] = '%' . $filters['q'] . '%';
            $params[] = '%' . $filters['q'] . '%';
        }
        $sql = 'SELECT u.id, u.email, u.full_name, u.status, u.timezone, u.created_at, u.last_login_at,
                       r.slug AS role_slug
                  FROM users u LEFT JOIN user_roles ur ON ur.user_id = u.id LEFT JOIN roles r ON r.id = ur.role_id
                  ' . ($where ? 'WHERE ' . implode(' AND ', $where) : '') . '
                 ORDER BY u.id DESC LIMIT ' . $limit . ' OFFSET ' . $offset;
        return $this->fetchAll($sql, $params);
    }

    public function count(array $filters = []): int
    {
        $row = $this->fetchOne('SELECT COUNT(*) c FROM users u');
        return (int)($row['c'] ?? 0);
    }
}
