<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Repositories;

final class StoreFavoriteRepository
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    /** @param list<array<string,mixed>> $products @return array<int,bool> */
    public function states(int $userId, array $products): array
    {
        $ids = array_values(array_unique(array_filter(array_map(
            static fn(array $product): int => (int) ($product['id'] ?? 0), $products
        ), static fn(int $id): bool => $id > 0)));
        if ($ids === []) return [];
        $sql = 'SELECT product_id FROM store_favorites WHERE user_id = ? AND product_id IN ('
            . implode(',', array_fill(0, count($ids), '?')) . ')';
        $statement = $this->pdo->prepare($sql);
        $statement->execute([$userId, ...$ids]);
        $found = array_fill_keys(array_map('intval', $statement->fetchAll(\PDO::FETCH_COLUMN)), true);
        $states = [];
        foreach ($ids as $id) $states[$id] = isset($found[$id]);
        return $states;
    }

    public function toggle(int $userId, int $productId): bool
    {
        $check = $this->pdo->prepare('SELECT 1 FROM store_favorites WHERE user_id = ? AND product_id = ?');
        $check->execute([$userId, $productId]);
        if ($check->fetchColumn() !== false) {
            $this->pdo->prepare('DELETE FROM store_favorites WHERE user_id = ? AND product_id = ?')
                ->execute([$userId, $productId]);
            return false;
        }
        $this->pdo->prepare(
            "INSERT IGNORE INTO store_favorites (user_id, product_id) SELECT ?, p.id FROM store_products p
             JOIN store_categories c ON c.id = p.category_id
             WHERE p.id = ? AND p.status = 'active' AND c.is_active = 1
               AND (p.published_at IS NULL OR p.published_at <= UTC_TIMESTAMP())"
        )->execute([$userId, $productId]);
        if ($this->pdo->lastInsertId() === '0') {
            $verify = $this->pdo->prepare('SELECT 1 FROM store_favorites WHERE user_id = ? AND product_id = ?');
            $verify->execute([$userId, $productId]);
            if ($verify->fetchColumn() === false) return false;
        }
        return true;
    }

    /** @return list<array<string,mixed>> */
    public function products(int $userId): array
    {
        $statement = $this->pdo->prepare(
            "SELECT p.*, c.name AS category_name, c.slug AS category_slug,
                    (SELECT image_url FROM store_product_images i WHERE i.product_id = p.id
                     ORDER BY i.sort_order, i.id LIMIT 1) AS cover_image
             FROM store_favorites f JOIN store_products p ON p.id = f.product_id
             JOIN store_categories c ON c.id = p.category_id
             WHERE f.user_id = ? AND p.status = 'active' AND c.is_active = 1
               AND (p.published_at IS NULL OR p.published_at <= UTC_TIMESTAMP())
             ORDER BY f.created_at DESC"
        );
        $statement->execute([$userId]);
        return array_values(array_filter($statement->fetchAll(), 'is_array'));
    }
}
