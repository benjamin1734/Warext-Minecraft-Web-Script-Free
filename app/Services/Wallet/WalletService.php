<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Wallet;

use Warext\MinecraftWeb\Repositories\WalletRepository;

final class WalletService
{
    /** @var list<string> */
    private const TYPES = [
        'deposit',
        'purchase',
        'refund',
        'admin_adjustment',
    ];

    public function __construct(
        private readonly \PDO $pdo,
        private readonly WalletRepository $wallets
    ) {
    }

    /** @return array<string,mixed> */
    public function summary(int $userId): array
    {
        $this->wallets->ensureForUser($userId);
        $wallet = $this->wallets->findByUser($userId);
        if ($wallet === null) {
            throw new \RuntimeException('Wallet could not be loaded.');
        }

        return $wallet;
    }

    /** @return list<array<string,mixed>> */
    public function history(int $userId, int $limit = 100): array
    {
        $this->wallets->ensureForUser($userId);

        return $this->wallets->historyForUser($userId, $limit);
    }

    /** @return array<string,mixed> */
    public function adminAdjust(
        int $userId,
        int $deltaMinor,
        int $actorUserId,
        string $reason,
        string $idempotencyKey
    ): array {
        $reason = trim($reason);
        if ($reason === '') {
            throw new \InvalidArgumentException('Adjustment reason is required.');
        }
        if ($deltaMinor === 0) {
            throw new \InvalidArgumentException('Adjustment amount cannot be zero.');
        }

        return $this->mutate(
            $userId,
            $deltaMinor,
            'admin_adjustment',
            $actorUserId,
            $reason,
            null,
            null,
            $idempotencyKey,
            null
        );
    }

    /**
     * @param array<string,mixed>|null $metadata
     * @return array<string,mixed>
     */
    public function credit(
        int $userId,
        int $amountMinor,
        string $type,
        ?int $actorUserId,
        ?string $reason,
        ?string $referenceType,
        ?string $referenceId,
        string $idempotencyKey,
        ?array $metadata = null
    ): array {
        if ($amountMinor <= 0) {
            throw new \InvalidArgumentException('Credit amount must be greater than zero.');
        }

        return $this->mutate(
            $userId,
            $amountMinor,
            $type,
            $actorUserId,
            $reason,
            $referenceType,
            $referenceId,
            $idempotencyKey,
            $metadata
        );
    }

    /**
     * @param array<string,mixed>|null $metadata
     * @return array<string,mixed>
     */
    public function debit(
        int $userId,
        int $amountMinor,
        string $type,
        ?int $actorUserId,
        ?string $reason,
        ?string $referenceType,
        ?string $referenceId,
        string $idempotencyKey,
        ?array $metadata = null
    ): array {
        if ($amountMinor <= 0) {
            throw new \InvalidArgumentException('Debit amount must be greater than zero.');
        }

        return $this->mutate(
            $userId,
            -$amountMinor,
            $type,
            $actorUserId,
            $reason,
            $referenceType,
            $referenceId,
            $idempotencyKey,
            $metadata
        );
    }

    /**
     * @param array<string,mixed>|null $metadata
     * @return array<string,mixed>
     */
    private function mutate(
        int $userId,
        int $deltaMinor,
        string $type,
        ?int $actorUserId,
        ?string $reason,
        ?string $referenceType,
        ?string $referenceId,
        string $idempotencyKey,
        ?array $metadata
    ): array {
        if (!in_array($type, self::TYPES, true)) {
            throw new \InvalidArgumentException('Unknown wallet transaction type.');
        }

        $idempotencyKey = trim($idempotencyKey);
        if ($idempotencyKey === '' || strlen($idempotencyKey) > 190) {
            throw new \InvalidArgumentException('Wallet idempotency key is invalid.');
        }

        $ownsTransaction = !$this->pdo->inTransaction();
        if ($ownsTransaction) {
            $this->pdo->beginTransaction();
        }

        try {
            $this->wallets->ensureForUser($userId);
            $wallet = $this->wallets->lockByUser($userId);
            if ($wallet === null) {
                throw new \RuntimeException('Wallet could not be locked.');
            }

            $existing = $this->wallets->findTransactionByIdempotencyKey($idempotencyKey);
            if ($existing !== null) {
                $this->assertSameIdempotentMutation($existing, $userId, $type, $deltaMinor);
                if ($ownsTransaction) {
                    $this->pdo->commit();
                }

                return $existing;
            }

            $before = (int) $wallet['balance_minor'];
            $after = $before + $deltaMinor;
            if ($after < 0) {
                throw new \RuntimeException('Insufficient wallet balance.');
            }

            $this->wallets->updateBalance((int) $wallet['id'], $after);
            $transactionId = $this->wallets->addTransaction([
                'public_id' => $this->publicId(),
                'wallet_id' => (int) $wallet['id'],
                'user_id' => $userId,
                'transaction_type' => $type,
                'amount_minor' => $deltaMinor,
                'balance_before_minor' => $before,
                'balance_after_minor' => $after,
                'currency' => (string) $wallet['currency'],
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'actor_user_id' => $actorUserId,
                'reason' => $reason,
                'idempotency_key' => $idempotencyKey,
                'metadata' => $metadata !== null
                    ? json_encode($metadata, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES)
                    : null,
            ]);

            if ($ownsTransaction) {
                $this->pdo->commit();
            }
            $transaction = $this->wallets->findTransaction($transactionId);
            if ($transaction === null) {
                throw new \RuntimeException('Wallet transaction could not be loaded.');
            }

            return $transaction;
        } catch (\Throwable $exception) {
            if ($ownsTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    /** @param array<string,mixed> $existing */
    private function assertSameIdempotentMutation(
        array $existing,
        int $userId,
        string $type,
        int $deltaMinor
    ): void {
        if (
            (int) $existing['user_id'] !== $userId
            || (string) $existing['transaction_type'] !== $type
            || (int) $existing['amount_minor'] !== $deltaMinor
        ) {
            throw new \RuntimeException('Wallet idempotency key was reused with different data.');
        }
    }

    private function publicId(): string
    {
        return strtoupper(substr(bin2hex(random_bytes(16)), 0, 26));
    }
}

