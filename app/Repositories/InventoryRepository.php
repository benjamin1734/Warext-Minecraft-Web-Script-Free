<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Repositories;

final class InventoryRepository
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    public function grantFromOrderItem(
        int $userId,
        int $orderId,
        int $orderItemId,
        string $productPublicId,
        string $productName,
        ?string $sku,
        string $productSnapshot,
        string $serverRestrictionsSnapshot,
        string $commandsSnapshot,
        int $quantity,
        ?string $expiresAt
    ): int {
        if ($quantity <= 0) {
            throw new \InvalidArgumentException('Inventory grant quantity must be positive.');
        }

        $statement = $this->pdo->prepare(
            'INSERT INTO user_inventory_items (
                public_id, user_id, order_id, order_item_id,
                source_type, source_id, source_key,
                product_public_id_snapshot, product_name_snapshot, sku_snapshot,
                product_snapshot, server_restrictions_snapshot, commands_snapshot,
                quantity_total, quantity_available, expires_at
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)'
        );
        $statement->execute([
            strtoupper(substr(bin2hex(random_bytes(16)), 0, 26)),
            $userId,
            $orderId,
            $orderItemId,
            'order',
            $orderId,
            'order-item:' . $orderItemId,
            $productPublicId,
            $productName,
            $sku,
            $productSnapshot,
            $serverRestrictionsSnapshot,
            $commandsSnapshot,
            $quantity,
            $quantity,
            $expiresAt,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /** @return list<array<string,mixed>> */
    public function forUser(int $userId): array
    {
        $statement = $this->pdo->prepare(
            "SELECT i.*, o.order_number,
                    CASE
                        WHEN i.expires_at IS NOT NULL
                             AND i.expires_at <= UTC_TIMESTAMP()
                             AND i.status = 'available'
                            THEN 'expired'
                        ELSE i.status
                    END AS effective_status
             FROM user_inventory_items i
             LEFT JOIN orders o ON o.id = i.order_id
             WHERE i.user_id = ?
             ORDER BY i.id DESC"
        );
        $statement->execute([$userId]);

        return array_values(array_filter($statement->fetchAll(), 'is_array'));
    }

    /** @return array<string,mixed>|null */
    public function findForUser(int $id, int $userId): ?array
    {
        $statement = $this->pdo->prepare(
            "SELECT i.*, o.order_number,
                    CASE
                        WHEN i.expires_at IS NOT NULL
                             AND i.expires_at <= UTC_TIMESTAMP()
                             AND i.status = 'available'
                            THEN 'expired'
                        ELSE i.status
                    END AS effective_status
             FROM user_inventory_items i
             LEFT JOIN orders o ON o.id = i.order_id
             WHERE i.id = ? AND i.user_id = ?
             LIMIT 1"
        );
        $statement->execute([$id, $userId]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    /** @return array<string,mixed>|null */
    public function lockForUser(int $id, int $userId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT *
             FROM user_inventory_items
             WHERE id = ? AND user_id = ?
             LIMIT 1 FOR UPDATE'
        );
        $statement->execute([$id, $userId]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    /** @return array<string,mixed>|null */
    public function lockClaim(int $claimId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT c.*, i.quantity_available, i.status AS inventory_status
             FROM inventory_claims c
             JOIN user_inventory_items i ON i.id = c.inventory_item_id
             WHERE c.id = ? LIMIT 1 FOR UPDATE'
        );
        $statement->execute([$claimId]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    public function reserveQuantity(int $inventoryId, int $quantity): void
    {
        $statement = $this->pdo->prepare(
            "UPDATE user_inventory_items
             SET quantity_available = CAST(
                    GREATEST(CAST(quantity_available AS SIGNED) - ?, 0)
                    AS UNSIGNED
                 ),
                 status = CASE
                    WHEN quantity_available = 0 THEN 'depleted'
                    ELSE 'available'
                 END,
                 updated_at = UTC_TIMESTAMP()
             WHERE id = ?
               AND status = 'available'
               AND (expires_at IS NULL OR expires_at > UTC_TIMESTAMP())
               AND quantity_available >= ?"
        );
        $statement->execute([$quantity, $inventoryId, $quantity]);

        if ($statement->rowCount() !== 1) {
            throw new \RuntimeException('Inventory quantity is no longer available.');
        }
    }

    public function restoreQuantity(int $inventoryId, int $quantity): void
    {
        $statement = $this->pdo->prepare(
            "UPDATE user_inventory_items
             SET quantity_available = LEAST(quantity_total, quantity_available + ?),
                 status = CASE
                    WHEN expires_at IS NOT NULL
                         AND expires_at <= UTC_TIMESTAMP()
                        THEN 'expired'
                    WHEN LEAST(quantity_total, quantity_available + ?) > 0
                        THEN 'available'
                    ELSE status
                 END,
                 updated_at = UTC_TIMESTAMP()
             WHERE id = ? AND status <> 'cancelled'"
        );
        $statement->execute([$quantity, $quantity, $inventoryId]);
    }

    public function markExpired(int $inventoryId): void
    {
        $this->pdo->prepare(
            "UPDATE user_inventory_items
             SET status = 'expired', updated_at = UTC_TIMESTAMP()
             WHERE id = ?
               AND status = 'available'
               AND expires_at IS NOT NULL
               AND expires_at <= UTC_TIMESTAMP()"
        )->execute([$inventoryId]);
    }

    public function createClaim(
        string $publicId,
        int $inventoryId,
        int $userId,
        int $quantity,
        string $minecraftUsername,
        string $idempotencyKey
    ): int {
        $statement = $this->pdo->prepare(
            'INSERT INTO inventory_claims (
                public_id, inventory_item_id, user_id, quantity,
                minecraft_username_snapshot, idempotency_key
             ) VALUES (?, ?, ?, ?, ?, ?)'
        );
        $statement->execute([
            $publicId,
            $inventoryId,
            $userId,
            $quantity,
            $minecraftUsername,
            $idempotencyKey,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /** @return array<string,mixed>|null */
    public function findClaimByIdempotencyKey(string $key): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM inventory_claims WHERE idempotency_key = ? LIMIT 1'
        );
        $statement->execute([$key]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    /** @return array<string,mixed>|null */
    public function findClaimForUser(int $claimId, int $userId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT c.*, i.product_name_snapshot
             FROM inventory_claims c
             JOIN user_inventory_items i ON i.id = c.inventory_item_id
             WHERE c.id = ? AND c.user_id = ? LIMIT 1'
        );
        $statement->execute([$claimId, $userId]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    /** @return list<array<string,mixed>> */
    public function claimsForUser(int $userId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT c.*, i.product_name_snapshot,
                    SUM(CASE WHEN j.status = \'completed\' THEN 1 ELSE 0 END) AS completed_jobs,
                    SUM(CASE WHEN j.status = \'failed\' THEN 1 ELSE 0 END) AS failed_jobs,
                    SUM(CASE WHEN j.status = \'cancelled\' THEN 1 ELSE 0 END) AS cancelled_jobs,
                    SUM(CASE WHEN j.status = \'processing\' THEN 1 ELSE 0 END) AS processing_jobs,
                    COUNT(h.id) AS total_jobs,
                    CASE
                        WHEN c.status = \'cancelled\' THEN \'cancelled\'
                        WHEN SUM(CASE WHEN j.status = \'failed\' THEN 1 ELSE 0 END) > 0 THEN \'failed\'
                        WHEN COUNT(h.id) > 0
                             AND SUM(CASE WHEN j.status = \'completed\' THEN 1 ELSE 0 END) = COUNT(h.id)
                            THEN \'completed\'
                        WHEN SUM(CASE WHEN j.status = \'processing\' THEN 1 ELSE 0 END) > 0 THEN \'processing\'
                        ELSE \'queued\'
                    END AS effective_status
             FROM inventory_claims c
             JOIN user_inventory_items i ON i.id = c.inventory_item_id
             LEFT JOIN inventory_claim_handoffs h ON h.claim_id = c.id
             LEFT JOIN minecraft_delivery_jobs j ON j.id = h.queue_job_id
             WHERE c.user_id = ?
             GROUP BY c.id, i.product_name_snapshot
             ORDER BY c.id DESC'
        );
        $statement->execute([$userId]);

        return array_values(array_filter($statement->fetchAll(), 'is_array'));
    }

    public function addClaimHandoff(
        int $claimId,
        int $unit,
        int $serverId,
        string $commandText,
        int $queueJobId,
        string $idempotencyKey
    ): void {
        $this->pdo->prepare(
            'INSERT INTO inventory_claim_handoffs (
                claim_id, delivery_unit, server_id, command_text,
                queue_job_id, idempotency_key
             ) VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE queue_job_id = VALUES(queue_job_id)'
        )->execute([
            $claimId,
            $unit,
            $serverId,
            $commandText,
            $queueJobId,
            $idempotencyKey,
        ]);
    }

    /** @return list<array<string,mixed>> */
    public function claimHandoffs(int $claimId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT h.*, j.status AS queue_status, j.attempts, j.max_attempts,
                    j.last_error, s.name AS server_name
             FROM inventory_claim_handoffs h
             JOIN minecraft_delivery_jobs j ON j.id = h.queue_job_id
             JOIN minecraft_servers s ON s.id = h.server_id
             WHERE h.claim_id = ?
             ORDER BY h.delivery_unit, h.id'
        );
        $statement->execute([$claimId]);

        return array_values(array_filter($statement->fetchAll(), 'is_array'));
    }

    /** @return list<array<string,mixed>> */
    public function recentItems(int $limit = 100): array
    {
        $limit = max(1, min(500, $limit));
        $rows = $this->pdo->query(
            "SELECT i.*, u.username, o.order_number,
                    CASE
                        WHEN i.expires_at IS NOT NULL
                             AND i.expires_at <= UTC_TIMESTAMP()
                             AND i.status = 'available'
                            THEN 'expired'
                        ELSE i.status
                    END AS effective_status
             FROM user_inventory_items i
             JOIN users u ON u.id = i.user_id
             LEFT JOIN orders o ON o.id = i.order_id
             ORDER BY i.id DESC
             LIMIT " . $limit
        )->fetchAll();

        return array_values(array_filter($rows, 'is_array'));
    }

    /** @return list<array<string,mixed>> */
    public function recentClaims(int $limit = 100): array
    {
        $limit = max(1, min(500, $limit));
        $rows = $this->pdo->query(
            'SELECT c.*, i.product_name_snapshot, u.username,
                    SUM(CASE WHEN j.status = \'completed\' THEN 1 ELSE 0 END) AS completed_jobs,
                    SUM(CASE WHEN j.status = \'failed\' THEN 1 ELSE 0 END) AS failed_jobs,
                    SUM(CASE WHEN j.status = \'cancelled\' THEN 1 ELSE 0 END) AS cancelled_jobs,
                    SUM(CASE WHEN j.status = \'processing\' THEN 1 ELSE 0 END) AS processing_jobs,
                    COUNT(h.id) AS total_jobs,
                    CASE
                        WHEN c.status = \'cancelled\' THEN \'cancelled\'
                        WHEN SUM(CASE WHEN j.status = \'failed\' THEN 1 ELSE 0 END) > 0 THEN \'failed\'
                        WHEN COUNT(h.id) > 0
                             AND SUM(CASE WHEN j.status = \'completed\' THEN 1 ELSE 0 END) = COUNT(h.id)
                            THEN \'completed\'
                        WHEN SUM(CASE WHEN j.status = \'processing\' THEN 1 ELSE 0 END) > 0 THEN \'processing\'
                        ELSE \'queued\'
                    END AS effective_status
             FROM inventory_claims c
             JOIN user_inventory_items i ON i.id = c.inventory_item_id
             JOIN users u ON u.id = c.user_id
             LEFT JOIN inventory_claim_handoffs h ON h.claim_id = c.id
             LEFT JOIN minecraft_delivery_jobs j ON j.id = h.queue_job_id
             GROUP BY c.id, i.product_name_snapshot, u.username
             ORDER BY c.id DESC
             LIMIT ' . $limit
        )->fetchAll();

        return array_values(array_filter($rows, 'is_array'));
    }

    public function markClaimCancelled(int $claimId): void
    {
        $this->pdo->prepare(
            "UPDATE inventory_claims
             SET status = 'cancelled', cancelled_at = UTC_TIMESTAMP(),
                 updated_at = UTC_TIMESTAMP()
             WHERE id = ?"
        )->execute([$claimId]);
    }
}
