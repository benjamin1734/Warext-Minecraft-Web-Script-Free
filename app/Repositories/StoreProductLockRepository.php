<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Repositories;

final class StoreProductLockRepository
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    /** @return array<string,mixed>|null */
    public function lockPurchasable(int $productId): ?array
    {
        $statement = $this->pdo->prepare(
            "SELECT p.*, c.name AS category_name, c.slug AS category_slug,
                    c.is_active AS category_active
             FROM store_products p
             JOIN store_categories c ON c.id = p.category_id
             WHERE p.id = ?
             LIMIT 1 FOR UPDATE"
        );
        $statement->execute([$productId]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    public function decrementStock(int $productId, int $quantity): void
    {
        $statement = $this->pdo->prepare(
            "UPDATE store_products
             SET stock_quantity = stock_quantity - ?, updated_at = UTC_TIMESTAMP()
             WHERE id = ? AND stock_mode = 'finite' AND stock_quantity >= ?"
        );
        $statement->execute([$quantity, $productId, $quantity]);

        if ($statement->rowCount() !== 1) {
            throw new \RuntimeException('Product stock changed during checkout.');
        }
    }

    public function restoreStock(int $productId, int $quantity): void
    {
        $this->pdo->prepare(
            "UPDATE store_products
             SET stock_quantity = stock_quantity + ?, updated_at = UTC_TIMESTAMP()
             WHERE id = ? AND stock_mode = 'finite'"
        )->execute([$quantity, $productId]);
    }
}
