<?php
class PlanRepository extends BaseRepository
{
    public function all(bool $enabledOnly = false): array
    {
        $sql = 'SELECT * FROM plans' . ($enabledOnly ? ' WHERE enabled = 1' : '') . ' ORDER BY sort_order, id';
        return $this->fetchAll($sql);
    }

    public function find(int $id): ?array
    {
        return $this->fetchOne('SELECT * FROM plans WHERE id = ?', [$id]);
    }

    public function findBySlug(string $slug): ?array
    {
        return $this->fetchOne('SELECT * FROM plans WHERE slug = ?', [$slug]);
    }

    public function save(array $data): int
    {
        if (!empty($data['id'])) {
            $this->run(
                'UPDATE plans SET slug=?, name=?, description=?, price_monthly=?, currency_code=?,
                        monthly_credits=?, max_dimension=?, enabled=?, sort_order=?, features=?, updated_at=UTC_TIMESTAMP()
                  WHERE id=?',
                [
                    $data['slug'], $data['name'], $data['description'] ?? '',
                    $data['price_monthly'], $data['currency_code'] ?? 'INR',
                    (int)$data['monthly_credits'], (int)$data['max_dimension'],
                    !empty($data['enabled']) ? 1 : 0, (int)($data['sort_order'] ?? 0),
                    isset($data['features']) ? json_encode($data['features'], JSON_UNESCAPED_UNICODE) : null,
                    $data['id'],
                ]
            );
            return (int)$data['id'];
        }
        $this->run(
            'INSERT INTO plans (slug, name, description, price_monthly, currency_code, monthly_credits, max_dimension, enabled, sort_order, features, created_at, updated_at)
             VALUES (?,?,?,?,?,?,?,?,?,?,UTC_TIMESTAMP(),UTC_TIMESTAMP())',
            [
                $data['slug'], $data['name'], $data['description'] ?? '',
                $data['price_monthly'], $data['currency_code'] ?? 'INR',
                (int)$data['monthly_credits'], (int)$data['max_dimension'],
                !empty($data['enabled']) ? 1 : 0, (int)($data['sort_order'] ?? 0),
                isset($data['features']) ? json_encode($data['features'], JSON_UNESCAPED_UNICODE) : null,
            ]
        );
        return $this->lastId();
    }
}
