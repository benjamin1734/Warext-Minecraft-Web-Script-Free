<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Repositories;

final class CartRepository
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    public function getOrCreate(int $userId): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO shopping_carts (user_id)
             VALUES (?)
             ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id), updated_at = UTC_TIMESTAMP()'
        );
        $statement->execute([$userId]);

        return (int) $this->pdo->lastInsertId();
    }

    /** @return array<string,mixed>|null */
    public function findByUser(int $userId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM shopping_carts WHERE user_id = ? LIMIT 1'
        );
        $statement->execute([$userId]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    /** @return list<array<string,mixed>> */
    public function items(int $cartId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT i.id AS cart_item_id, i.cart_id, i.product_id, i.quantity,
                    p.*, c.name AS category_name, c.slug AS category_slug,
                    c.is_active AS category_active
             FROM shopping_cart_items i
             JOIN store_products p ON p.id = i.product_id
             JOIN store_categories c ON c.id = p.category_id
             WHERE i.cart_id = ?
             ORDER BY i.id ASC'
        );
        $statement->execute([$cartId]);

        return array_values(array_filter($statement->fetchAll(), 'is_array'));
    }

    public function quantityForUser(int $userId): int
    {
        $statement = $this->pdo->prepare(
            'SELECT COALESCE(SUM(i.quantity), 0)
             FROM shopping_carts c
             LEFT JOIN shopping_cart_items i ON i.cart_id = c.id
             WHERE c.user_id = ?'
        );
        $statement->execute([$userId]);

        return max(0, (int) $statement->fetchColumn());
    }

    public function add(int $cartId, int $productId, int $quantity): void
    {
        $this->pdo->prepare(
            'INSERT INTO shopping_cart_items (cart_id, product_id, quantity)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity),
                                     updated_at = UTC_TIMESTAMP()'
        )->execute([$cartId, $productId, $quantity]);
    }

    public function setQuantity(int $cartId, int $productId, int $quantity): void
    {
        $this->pdo->prepare(
            'UPDATE shopping_cart_items
             SET quantity = ?, updated_at = UTC_TIMESTAMP()
             WHERE cart_id = ? AND product_id = ?'
        )->execute([$quantity, $cartId, $productId]);
    }

    public function remove(int $cartId, int $productId): void
    {
        $this->pdo->prepare(
            'DELETE FROM shopping_cart_items
             WHERE cart_id = ? AND product_id = ?'
        )->execute([$cartId, $productId]);
    }

    public function clear(int $cartId): void
    {
        $this->pdo->prepare(
            'DELETE FROM shopping_cart_items WHERE cart_id = ?'
        )->execute([$cartId]);
    }
}
