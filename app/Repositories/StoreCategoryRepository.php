<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Repositories;

final class StoreCategoryRepository
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    /** @return list<array<string,mixed>> */
    public function all(bool $onlyActive = false): array
    {
        $where = $onlyActive ? 'WHERE c.is_active = 1' : '';
        $rows = $this->pdo->query(
            "SELECT c.*, p.name AS parent_name
             FROM store_categories c
             LEFT JOIN store_categories p ON p.id = c.parent_id
             {$where}
             ORDER BY c.sort_order ASC, c.name ASC"
        )->fetchAll();

        return array_values(array_filter($rows, 'is_array'));
    }

    /** @return array<string,mixed>|null */
    public function find(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM store_categories WHERE id = ? LIMIT 1'
        );
        $statement->execute([$id]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    /** @return array<string,mixed>|null */
    public function findPublicBySlug(string $slug): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM store_categories
             WHERE slug = ? AND is_active = 1
             LIMIT 1'
        );
        $statement->execute([$slug]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    public function serverExists(int $serverId): bool
    {
        $statement = $this->pdo->prepare('SELECT 1 FROM minecraft_servers WHERE id = ? LIMIT 1');
        $statement->execute([$serverId]);
        return $statement->fetchColumn() !== false;
    }

    /** @return list<array<string,mixed>> */
    public function servers(): array
    {
        $rows = $this->pdo->query('SELECT id, name, slug FROM minecraft_servers ORDER BY name, id')->fetchAll();
        return array_values(array_filter($rows, 'is_array'));
    }

    /** @param array<string,mixed> $data */
    public function create(array $data): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO store_categories
                (server_id, parent_id, name, slug, description, image_url, is_active,
                 sort_order, seo_title, seo_description)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $statement->execute([
            $data['server_id'] ?? null,
            $data['parent_id'],
            $data['name'],
            $data['slug'],
            $data['description'],
            $data['image_url'],
            $data['is_active'] ? 1 : 0,
            $data['sort_order'],
            $data['seo_title'],
            $data['seo_description'],
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /** @param array<string,mixed> $data */
    public function update(int $id, array $data): void
    {
        $this->pdo->prepare(
            'UPDATE store_categories
             SET server_id = ?, parent_id = ?, name = ?, slug = ?, description = ?,
                 image_url = ?, is_active = ?, sort_order = ?,
                 seo_title = ?, seo_description = ?, updated_at = UTC_TIMESTAMP()
             WHERE id = ?'
        )->execute([
            $data['server_id'] ?? null,
            $data['parent_id'],
            $data['name'],
            $data['slug'],
            $data['description'],
            $data['image_url'],
            $data['is_active'] ? 1 : 0,
            $data['sort_order'],
            $data['seo_title'],
            $data['seo_description'],
            $id,
        ]);
    }

    public function delete(int $id): void
    {
        $this->pdo->prepare('DELETE FROM store_categories WHERE id = ?')->execute([$id]);
    }
}
