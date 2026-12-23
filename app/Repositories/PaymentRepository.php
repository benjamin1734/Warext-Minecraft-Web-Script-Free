<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Repositories;

final class PaymentRepository
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    /** @return list<array<string,mixed>> */
    public function gatewaySettings(): array
    {
        $rows = $this->pdo->query(
            'SELECT * FROM payment_gateways ORDER BY gateway_key'
        )->fetchAll();

        return array_values(array_filter($rows, 'is_array'));
    }

    /** @return array<string,mixed>|null */
    public function gatewaySetting(string $key): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM payment_gateways WHERE gateway_key = ? LIMIT 1'
        );
        $statement->execute([$key]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    public function saveGatewaySetting(
        string $key,
        string $displayName,
        bool $enabled,
        string $environment,
        string $publicConfig,
        ?string $encryptedSecrets,
        int $actorUserId
    ): void {
        $statement = $this->pdo->prepare(
            'INSERT INTO payment_gateways (
                gateway_key, display_name, enabled, environment,
                public_config, encrypted_secrets, updated_by
             ) VALUES (?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                display_name = VALUES(display_name),
                enabled = VALUES(enabled),
                environment = VALUES(environment),
                public_config = VALUES(public_config),
                encrypted_secrets = VALUES(encrypted_secrets),
                updated_by = VALUES(updated_by),
                updated_at = UTC_TIMESTAMP()'
        );
        $statement->execute([
            $key,
            $displayName,
            $enabled ? 1 : 0,
            $environment,
            $publicConfig,
            $encryptedSecrets,
            $actorUserId,
        ]);
    }

    /** @param array<string,mixed> $data */
    public function createTransaction(array $data): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO payment_transactions (
                public_id, order_id, user_id, gateway_key, status,
                amount_minor, currency, idempotency_key, metadata
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $statement->execute([
            $data['public_id'],
            $data['order_id'],
            $data['user_id'],
            $data['gateway_key'],
            $data['status'],
            $data['amount_minor'],
            $data['currency'],
            $data['idempotency_key'],
            $data['metadata'],
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /** @return array<string,mixed>|null */
    public function findByIdempotencyKey(string $key): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM payment_transactions WHERE idempotency_key = ? LIMIT 1'
        );
        $statement->execute([$key]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    /** @return array<string,mixed>|null */
    public function findTransaction(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT pt.*, o.order_number, o.status AS order_status,
                    pg.display_name AS gateway_name,
                    u.username, u.email
             FROM payment_transactions pt
             JOIN orders o ON o.id = pt.order_id
             LEFT JOIN payment_gateways pg ON pg.gateway_key = pt.gateway_key
             JOIN users u ON u.id = pt.user_id
             WHERE pt.id = ? LIMIT 1'
        );
        $statement->execute([$id]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    /** @return array<string,mixed>|null */
    public function findByPublicId(string $publicId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT pt.*, o.order_number, o.status AS order_status,
                    pg.display_name AS gateway_name,
                    u.username, u.email
             FROM payment_transactions pt
             JOIN orders o ON o.id = pt.order_id
             LEFT JOIN payment_gateways pg ON pg.gateway_key = pt.gateway_key
             JOIN users u ON u.id = pt.user_id
             WHERE pt.public_id = ? LIMIT 1'
        );
        $statement->execute([$publicId]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    /** @return array<string,mixed>|null */
    public function activeForOrderGateway(int $orderId, string $gatewayKey): ?array
    {
        $statement = $this->pdo->prepare(
            "SELECT * FROM payment_transactions
             WHERE order_id = ?
               AND gateway_key = ?
               AND status IN ('created', 'pending')
             ORDER BY id DESC LIMIT 1"
        );
        $statement->execute([$orderId, $gatewayKey]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    /** @return array<string,mixed>|null */
    public function lockTransaction(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM payment_transactions WHERE id = ? LIMIT 1 FOR UPDATE'
        );
        $statement->execute([$id]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    /** @return array<string,mixed>|null */
    public function findByLookup(string $gateway, string $field, string $value): ?array
    {
        if (!in_array($field, ['provider_order_id', 'provider_token'], true)) {
            throw new \InvalidArgumentException('Unsupported payment lookup field.');
        }

        $statement = $this->pdo->prepare(
            "SELECT * FROM payment_transactions
             WHERE gateway_key = ? AND {$field} = ?
             ORDER BY id DESC LIMIT 1"
        );
        $statement->execute([$gateway, $value]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    public function markInitiated(
        int $id,
        string $providerOrderId,
        ?string $providerPaymentId,
        ?string $providerToken,
        string $checkoutUrl,
        string $renderMode,
        string $metadata
    ): void {
        $this->pdo->prepare(
            "UPDATE payment_transactions
             SET status = 'pending',
                 provider_order_id = ?,
                 provider_payment_id = ?,
                 provider_token = ?,
                 checkout_url = ?,
                 render_mode = ?,
                 metadata = ?,
                 initiated_at = UTC_TIMESTAMP(),
                 updated_at = UTC_TIMESTAMP()
             WHERE id = ?"
        )->execute([
            $providerOrderId,
            $providerPaymentId,
            $providerToken,
            $checkoutUrl,
            $renderMode,
            $metadata,
            $id,
        ]);
    }

    public function markTransactionResult(
        int $id,
        string $status,
        ?string $providerPaymentId,
        ?string $failureCode,
        ?string $failureMessage
    ): void {
        $extra = match ($status) {
            'succeeded' => ', paid_at = COALESCE(paid_at, UTC_TIMESTAMP())',
            'failed' => ', failed_at = COALESCE(failed_at, UTC_TIMESTAMP())',
            default => '',
        };

        $this->pdo->prepare(
            "UPDATE payment_transactions
             SET status = ?,
                 provider_payment_id = COALESCE(?, provider_payment_id),
                 failure_code = ?,
                 failure_message = ?,
                 updated_at = UTC_TIMESTAMP()
                 {$extra}
             WHERE id = ?"
        )->execute([
            $status,
            $providerPaymentId,
            $failureCode,
            $failureMessage,
            $id,
        ]);
    }

    /** @return list<array<string,mixed>> */
    public function transactions(int $limit = 200): array
    {
        $limit = max(1, min(500, $limit));
        $rows = $this->pdo->query(
            'SELECT pt.*, o.order_number, u.username, u.email
             FROM payment_transactions pt
             JOIN orders o ON o.id = pt.order_id
             JOIN users u ON u.id = pt.user_id
             ORDER BY pt.id DESC LIMIT ' . $limit
        )->fetchAll();

        return array_values(array_filter($rows, 'is_array'));
    }

    /** @param array<string,mixed> $data */
    public function reserveCallback(array $data): ?int
    {
        $statement = $this->pdo->prepare(
            'INSERT IGNORE INTO payment_callbacks (
                payment_transaction_id, gateway_key, callback_key,
                payload, headers, result_status, source_ip, retain_until
             ) VALUES (?, ?, ?, ?, ?, \'processing\', ?, DATE_ADD(UTC_TIMESTAMP(), INTERVAL 90 DAY))'
        );
        $statement->execute([
            $data['payment_transaction_id'],
            $data['gateway_key'],
            $data['callback_key'],
            $data['payload'],
            $data['headers'],
            $data['source_ip'],
        ]);

        if ($statement->rowCount() === 1) {
            return (int) $this->pdo->lastInsertId();
        }

        $retry = $this->pdo->prepare(
            "UPDATE payment_callbacks
             SET result_status = 'processing', error = NULL
             WHERE callback_key = ?
               AND result_status IN ('provider_error', 'processing_error', 'pending')"
        );
        $retry->execute([$data['callback_key']]);
        if ($retry->rowCount() !== 1) {
            return null;
        }

        $find = $this->pdo->prepare(
            'SELECT id FROM payment_callbacks WHERE callback_key = ? LIMIT 1'
        );
        $find->execute([$data['callback_key']]);

        return (int) $find->fetchColumn();
    }

    public function finishCallback(
        int $id,
        ?string $providerEventId,
        bool $signatureValid,
        string $resultStatus,
        ?string $error
    ): void {
        $this->pdo->prepare(
            'UPDATE payment_callbacks
             SET provider_event_id = ?,
                 signature_valid = ?,
                 result_status = ?,
                 error = ?
             WHERE id = ?'
        )->execute([
            $providerEventId,
            $signatureValid ? 1 : 0,
            $resultStatus,
            $error,
            $id,
        ]);
    }

    /** @return list<array<string,mixed>> */
    public function callbacksForTransaction(int $transactionId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM payment_callbacks
             WHERE payment_transaction_id = ?
             ORDER BY id DESC'
        );
        $statement->execute([$transactionId]);

        return array_values(array_filter($statement->fetchAll(), 'is_array'));
    }

    public function purgeExpiredCallbacks(int $limit = 1000): int
    {
        $limit = max(1, min(10000, $limit));
        $statement = $this->pdo->prepare(
            'DELETE FROM payment_callbacks
             WHERE retain_until < UTC_TIMESTAMP()
             ORDER BY id ASC
             LIMIT ' . $limit
        );
        $statement->execute();

        return $statement->rowCount();
    }

    /** @return array<string,mixed>|null */
    public function findRefundByIdempotencyKey(string $key): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM payment_refunds WHERE idempotency_key = ? LIMIT 1'
        );
        $statement->execute([$key]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    public function reservedRefundTotal(int $paymentTransactionId): int
    {
        $statement = $this->pdo->prepare(
            "SELECT COALESCE(SUM(amount_minor), 0)
             FROM payment_refunds
             WHERE payment_transaction_id = ?
               AND status IN ('pending', 'succeeded')"
        );
        $statement->execute([$paymentTransactionId]);

        return (int) $statement->fetchColumn();
    }

    public function successfulRefundTotal(int $paymentTransactionId): int
    {
        $statement = $this->pdo->prepare(
            "SELECT COALESCE(SUM(amount_minor), 0)
             FROM payment_refunds
             WHERE payment_transaction_id = ?
               AND status = 'succeeded'"
        );
        $statement->execute([$paymentTransactionId]);

        return (int) $statement->fetchColumn();
    }

    public function createRefund(
        string $publicId,
        int $paymentTransactionId,
        int $amountMinor,
        string $currency,
        int $actorUserId,
        string $reason,
        string $idempotencyKey
    ): int {
        $statement = $this->pdo->prepare(
            'INSERT INTO payment_refunds (
                public_id, payment_transaction_id, amount_minor, currency,
                actor_user_id, reason, idempotency_key
             ) VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $statement->execute([
            $publicId,
            $paymentTransactionId,
            $amountMinor,
            $currency,
            $actorUserId,
            $reason,
            $idempotencyKey,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function finishRefund(
        int $id,
        string $status,
        ?string $providerRefundId,
        ?string $failureCode,
        ?string $failureMessage,
        string $metadata
    ): void {
        $this->pdo->prepare(
            "UPDATE payment_refunds
             SET status = ?,
                 provider_refund_id = ?,
                 failure_code = ?,
                 failure_message = ?,
                 metadata = ?,
                 completed_at = CASE WHEN ? = 'succeeded' THEN UTC_TIMESTAMP() ELSE completed_at END,
                 updated_at = UTC_TIMESTAMP()
             WHERE id = ?"
        )->execute([
            $status,
            $providerRefundId,
            $failureCode,
            $failureMessage,
            $metadata,
            $status,
            $id,
        ]);
    }

    /** @return list<array<string,mixed>> */
    public function refundsForTransaction(int $transactionId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT pr.*, u.username AS actor_username
             FROM payment_refunds pr
             JOIN users u ON u.id = pr.actor_user_id
             WHERE pr.payment_transaction_id = ?
             ORDER BY pr.id DESC'
        );
        $statement->execute([$transactionId]);

        return array_values(array_filter($statement->fetchAll(), 'is_array'));
    }

    public function addRefundedAmount(int $transactionId, int $amountMinor): void
    {
        $statement = $this->pdo->prepare(
            "UPDATE payment_transactions
             SET refunded_minor = refunded_minor + ?,
                 refunded_at = UTC_TIMESTAMP(),
                 status = CASE
                    WHEN refunded_minor + ? >= amount_minor THEN 'refunded'
                    ELSE 'partially_refunded'
                 END,
                 updated_at = UTC_TIMESTAMP()
             WHERE id = ?
               AND refunded_minor + ? <= amount_minor"
        );
        $statement->execute([$amountMinor, $amountMinor, $transactionId, $amountMinor]);

        if ($statement->rowCount() !== 1) {
            throw new \RuntimeException('Refund exceeds remaining payment amount.');
        }
    }
}
