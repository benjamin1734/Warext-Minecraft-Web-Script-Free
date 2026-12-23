<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Repositories;

final class OrderRepository
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    /** @param array<string,mixed> $data */
    public function create(array $data): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO orders (
                public_id, order_number, user_id, status, currency,
                subtotal_minor, discount_minor, tax_minor, tax_rate_percent, total_minor,
                minecraft_username_snapshot
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $statement->execute([
            $data['public_id'], $data['order_number'], $data['user_id'],
            $data['status'], $data['currency'], $data['subtotal_minor'],
            $data['discount_minor'], $data['tax_minor'] ?? 0, $data['tax_rate_percent'] ?? 0,
            $data['total_minor'], $data['minecraft_username_snapshot'],
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /** @param array<string,mixed> $data */
    public function addItem(int $orderId, array $data): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO order_items (
                order_id, product_id, product_public_id_snapshot,
                product_name_snapshot, product_slug_snapshot, sku_snapshot,
                category_name_snapshot, unit_price_minor, quantity,
                line_total_minor, server_targets_snapshot, commands_snapshot,
                product_snapshot
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $statement->execute([
            $orderId, $data['product_id'], $data['product_public_id_snapshot'],
            $data['product_name_snapshot'], $data['product_slug_snapshot'],
            $data['sku_snapshot'], $data['category_name_snapshot'],
            $data['unit_price_minor'], $data['quantity'], $data['line_total_minor'],
            $data['server_targets_snapshot'], $data['commands_snapshot'],
            $data['product_snapshot'],
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function addHistory(
        int $orderId,
        ?string $from,
        string $to,
        ?int $actorUserId,
        ?string $note = null
    ): void {
        $this->pdo->prepare(
            'INSERT INTO order_status_history
                (order_id, from_status, to_status, actor_user_id, note)
             VALUES (?, ?, ?, ?, ?)'
        )->execute([$orderId, $from, $to, $actorUserId, $note]);
    }

    /** @return array<string,mixed>|null */
    public function lock(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM orders WHERE id = ? LIMIT 1 FOR UPDATE'
        );
        $statement->execute([$id]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    /** @return array<string,mixed>|null */
    public function find(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT o.*, u.username, u.email
             FROM orders o JOIN users u ON u.id = o.user_id
             WHERE o.id = ? LIMIT 1'
        );
        $statement->execute([$id]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    /** @return array<string,mixed>|null */
    public function findForUser(int $id, int $userId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM orders WHERE id = ? AND user_id = ? LIMIT 1'
        );
        $statement->execute([$id, $userId]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    public function paymentMethodForUserOrder(int $orderId, int $userId): ?string
    {
        $statement = $this->pdo->prepare(
            "SELECT CASE
                WHEN EXISTS (
                    SELECT 1 FROM wallet_transactions wt
                    WHERE wt.reference_type = 'order'
                      AND wt.reference_id = CAST(o.id AS CHAR) COLLATE utf8mb4_unicode_ci
                      AND wt.user_id = o.user_id
                      AND wt.transaction_type = 'purchase'
                ) THEN 'Cüzdan Bakiyesi'
                ELSE (
                    SELECT COALESCE(NULLIF(pg.display_name, ''), pt.gateway_key)
                    FROM payment_transactions pt
                    LEFT JOIN payment_gateways pg ON pg.gateway_key = pt.gateway_key
                    WHERE pt.order_id = o.id AND pt.user_id = o.user_id
                    ORDER BY pt.id DESC LIMIT 1
                )
            END AS payment_method
            FROM orders o
            WHERE o.id = ? AND o.user_id = ?
            LIMIT 1"
        );
        $statement->execute([$orderId, $userId]);
        $row = $statement->fetch();
        $method = is_array($row) ? ($row['payment_method'] ?? null) : null;

        return is_string($method) && trim($method) !== '' ? trim($method) : null;
    }

    /** @return list<array<string,mixed>> */
    public function items(int $orderId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC'
        );
        $statement->execute([$orderId]);

        return array_values(array_filter($statement->fetchAll(), 'is_array'));
    }

    /** @return list<array<string,mixed>> */
    public function history(int $orderId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT h.*, u.username AS actor_username
             FROM order_status_history h
             LEFT JOIN users u ON u.id = h.actor_user_id
             WHERE h.order_id = ? ORDER BY h.id ASC'
        );
        $statement->execute([$orderId]);

        return array_values(array_filter($statement->fetchAll(), 'is_array'));
    }

    public function countForUser(int $userId): int
    {
        $statement = $this->pdo->prepare('SELECT COUNT(*) FROM orders WHERE user_id = ?');
        $statement->execute([$userId]);
        return (int) $statement->fetchColumn();
    }

    /** @return list<array<string,mixed>> */
    public function forUser(int $userId, int $limit = 100): array
    {
        $limit = max(1, min(200, $limit));
        $statement = $this->pdo->prepare(
            'SELECT o.*,
                    (SELECT GROUP_CONCAT(CONCAT(oi.product_name_snapshot, \' x\', oi.quantity) ORDER BY oi.id ASC SEPARATOR \', \')
                     FROM order_items oi WHERE oi.order_id = o.id) AS product_summary,
                    (SELECT oi.product_name_snapshot FROM order_items oi WHERE oi.order_id = o.id ORDER BY oi.id ASC LIMIT 1) AS first_product_name,
                    (SELECT oi.category_name_snapshot FROM order_items oi WHERE oi.order_id = o.id ORDER BY oi.id ASC LIMIT 1) AS first_product_category
             FROM orders o
             WHERE o.user_id = ?
             ORDER BY o.id DESC LIMIT ' . $limit
        );
        $statement->execute([$userId]);

        return array_values(array_filter($statement->fetchAll(), 'is_array'));
    }

    /** @return list<array<string,mixed>> */
    public function all(int $limit = 100): array
    {
        $limit = max(1, min(200, $limit));
        $rows = $this->pdo->query(
            'SELECT o.*, u.username, u.email
             FROM orders o JOIN users u ON u.id = o.user_id
             ORDER BY o.id DESC LIMIT ' . $limit
        )->fetchAll();

        return array_values(array_filter($rows, 'is_array'));
    }

    public function updateStatus(int $id, string $status): void
    {
        $extra = match ($status) {
            'paid' => ', paid_at = COALESCE(paid_at, UTC_TIMESTAMP())',
            'cancelled' => ', cancelled_at = COALESCE(cancelled_at, UTC_TIMESTAMP())',
            'completed' => ', completed_at = COALESCE(completed_at, UTC_TIMESTAMP())',
            default => '',
        };

        $this->pdo->prepare(
            "UPDATE orders SET status = ?, updated_at = UTC_TIMESTAMP() {$extra}
             WHERE id = ?"
        )->execute([$status, $id]);
    }

    public function addRefundedAmount(int $orderId, int $amountMinor): string
    {
        if ($amountMinor <= 0) {
            throw new \InvalidArgumentException('Refund amount must be greater than zero.');
        }

        $statement = $this->pdo->prepare(
            "UPDATE orders
             SET refunded_minor = refunded_minor + ?,
                 refunded_at = UTC_TIMESTAMP(),
                 status = CASE
                    WHEN refunded_minor + ? >= total_minor THEN 'refunded'
                    ELSE 'partially_refunded'
                 END,
                 updated_at = UTC_TIMESTAMP()
             WHERE id = ?
               AND refunded_minor + ? <= total_minor"
        );
        $statement->execute([$amountMinor, $amountMinor, $orderId, $amountMinor]);

        if ($statement->rowCount() !== 1) {
            throw new \RuntimeException('Refund exceeds remaining order amount.');
        }

        $status = $this->pdo->prepare('SELECT status FROM orders WHERE id = ? LIMIT 1');
        $status->execute([$orderId]);

        return (string) $status->fetchColumn();
    }


    public function markDeliveryHandoff(int $id): void
    {
        $this->pdo->prepare(
            'UPDATE orders SET delivery_handoff_at = UTC_TIMESTAMP(),
             updated_at = UTC_TIMESTAMP() WHERE id = ?'
        )->execute([$id]);
    }

    public function addHandoff(
        int $orderId,
        int $orderItemId,
        int $serverId,
        string $commandText,
        string $idempotencyKey,
        int $queueJobId,
        int $deliveryUnit = 1
    ): void {
        $this->pdo->prepare(
            'INSERT INTO order_delivery_handoffs
                (order_id, order_item_id, delivery_unit, server_id, command_text,
                 idempotency_key, queue_job_id, status, handed_off_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, \'queued\', UTC_TIMESTAMP())
             ON DUPLICATE KEY UPDATE
                queue_job_id = VALUES(queue_job_id),
                status = \'queued\',
                handed_off_at = COALESCE(handed_off_at, UTC_TIMESTAMP())'
        )->execute([
            $orderId, $orderItemId, max(1, $deliveryUnit), $serverId, $commandText,
            $idempotencyKey, $queueJobId,
        ]);
    }

    /** @return list<array<string,mixed>> */
    public function handoffs(int $orderId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT h.*, s.name AS server_name,
                    j.status AS queue_status
             FROM order_delivery_handoffs h
             JOIN minecraft_servers s ON s.id = h.server_id
             LEFT JOIN minecraft_delivery_jobs j ON j.id = h.queue_job_id
             WHERE h.order_id = ? ORDER BY h.id ASC'
        );
        $statement->execute([$orderId]);

        return array_values(array_filter($statement->fetchAll(), 'is_array'));
    }
    /**
     * @return list<array<string,mixed>>
     */
    public function searchAdmin(string $query = '', string $status = '', int $limit = 200): array
    {
        $where = [];
        $params = [];
        $query = trim($query);
        $status = trim($status);

        if ($query !== '') {
            $where[] = '(o.order_number LIKE ? OR u.username LIKE ? OR u.email LIKE ?)';
            $like = '%' . $query . '%';
            array_push($params, $like, $like, $like);
        }
        if ($status !== '') {
            $where[] = 'o.status = ?';
            $params[] = $status;
        }

        $limit = max(1, min(300, $limit));
        $statement = $this->pdo->prepare(
            'SELECT o.*, u.username, u.email
             FROM orders o JOIN users u ON u.id = o.user_id'
            . ($where !== [] ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY o.id DESC LIMIT ' . $limit
        );
        $statement->execute($params);

        return array_values(array_filter($statement->fetchAll(), 'is_array'));
    }

}
