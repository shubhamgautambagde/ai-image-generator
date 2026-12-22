<?php
class CollectionRepository extends BaseRepository
{
    public function listForUser(int $userId): array
    {
        return $this->fetchAll(
            'SELECT c.*, COUNT(ca.asset_id) AS item_count
               FROM collections c LEFT JOIN collection_assets ca ON ca.collection_id = c.id
              WHERE c.user_id = ? GROUP BY c.id ORDER BY c.id DESC',
            [$userId]
        );
    }

    public function create(int $userId, string $name): int
    {
        $this->run(
            'INSERT INTO collections (user_id, name, created_at, updated_at) VALUES (?, ?, UTC_TIMESTAMP(), UTC_TIMESTAMP())',
            [$userId, $name]
        );
        return $this->lastId();
    }

    public function findOwned(int $collectionId, int $userId): ?array
    {
        return $this->fetchOne('SELECT * FROM collections WHERE id = ? AND user_id = ?', [$collectionId, $userId]);
    }

    public function deleteOwned(int $collectionId, int $userId): bool
    {
        $this->run('DELETE FROM collection_assets WHERE collection_id = ?', [$collectionId]);
        return $this->run('DELETE FROM collections WHERE id = ? AND user_id = ?', [$collectionId, $userId]) > 0;
    }

    public function addAsset(int $collectionId, int $assetId): void
    {
        $this->run(
            'INSERT IGNORE INTO collection_assets (collection_id, asset_id, added_at) VALUES (?, ?, UTC_TIMESTAMP())',
            [$collectionId, $assetId]
        );
    }

    public function removeAsset(int $collectionId, int $assetId): void
    {
        $this->run('DELETE FROM collection_assets WHERE collection_id = ? AND asset_id = ?', [$collectionId, $assetId]);
    }

    public function assetIds(int $collectionId): array
    {
        $rows = $this->fetchAll('SELECT asset_id FROM collection_assets WHERE collection_id = ? ORDER BY added_at DESC', [$collectionId]);
        return array_column($rows, 'asset_id');
    }
}
