<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Repositories;

final class WalletRepository
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    public function ensureForUser(int $userId, string $currency = 'TRY'): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO wallets (user_id, currency, balance_minor)
             VALUES (?, ?, 0)
             ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)'
        );
        $statement->execute([$userId, strtoupper($currency)]);

        return (int) $this->pdo->lastInsertId();
    }

    /** @return array<string,mixed>|null */
    public function findByUser(int $userId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT w.*, u.username, u.email
             FROM wallets w
             JOIN users u ON u.id = w.user_id
             WHERE w.user_id = ? LIMIT 1'
        );
        $statement->execute([$userId]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    /** @return array<string,mixed>|null */
    public function lockByUser(int $userId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM wallets WHERE user_id = ? LIMIT 1 FOR UPDATE'
        );
        $statement->execute([$userId]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    public function updateBalance(int $walletId, int $balanceMinor): void
    {
        if ($balanceMinor < 0) {
            throw new \InvalidArgumentException('Wallet balance cannot be negative.');
        }

        $statement = $this->pdo->prepare(
            'UPDATE wallets
             SET balance_minor = ?, updated_at = UTC_TIMESTAMP()
             WHERE id = ?'
        );
        $statement->execute([$balanceMinor, $walletId]);

        if ($statement->rowCount() !== 1) {
            throw new \RuntimeException('Wallet balance update failed.');
        }
    }

    /** @param array<string,mixed> $data */
    public function addTransaction(array $data): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO wallet_transactions (
                public_id, wallet_id, user_id, transaction_type,
                amount_minor, balance_before_minor, balance_after_minor,
                currency, reference_type, reference_id, actor_user_id,
                reason, idempotency_key, metadata
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $statement->execute([
            $data['public_id'],
            $data['wallet_id'],
            $data['user_id'],
            $data['transaction_type'],
            $data['amount_minor'],
            $data['balance_before_minor'],
            $data['balance_after_minor'],
            $data['currency'],
            $data['reference_type'],
            $data['reference_id'],
            $data['actor_user_id'],
            $data['reason'],
            $data['idempotency_key'],
            $data['metadata'],
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /** @return array<string,mixed>|null */
    public function findTransactionByIdempotencyKey(string $key): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM wallet_transactions WHERE idempotency_key = ? LIMIT 1'
        );
        $statement->execute([$key]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    /** @return array<string,mixed>|null */
    public function findTransaction(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM wallet_transactions WHERE id = ? LIMIT 1'
        );
        $statement->execute([$id]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    /** @return list<array<string,mixed>> */
    public function historyForUser(int $userId, int $limit = 100): array
    {
        $limit = max(1, min(200, $limit));
        $statement = $this->pdo->prepare(
            'SELECT wt.*, actor.username AS actor_username
             FROM wallet_transactions wt
             LEFT JOIN users actor ON actor.id = wt.actor_user_id
             WHERE wt.user_id = ?
             ORDER BY wt.id DESC LIMIT ' . $limit
        );
        $statement->execute([$userId]);

        return array_values(array_filter($statement->fetchAll(), 'is_array'));
    }

    /** @return list<array<string,mixed>> */
    public function recentTransactions(int $limit = 100): array
    {
        $limit = max(1, min(200, $limit));
        $rows = $this->pdo->query(
            'SELECT wt.*, u.username, actor.username AS actor_username
             FROM wallet_transactions wt
             JOIN users u ON u.id = wt.user_id
             LEFT JOIN users actor ON actor.id = wt.actor_user_id
             ORDER BY wt.id DESC LIMIT ' . $limit
        )->fetchAll();

        return array_values(array_filter($rows, 'is_array'));
    }

    /** @return list<array<string,mixed>> */
    public function allUsersWithWallets(int $limit = 200): array
    {
        $limit = max(1, min(500, $limit));
        $rows = $this->pdo->query(
            "SELECT u.id AS user_id, u.username, u.email,
                    COALESCE(w.currency, 'TRY') AS currency,
                    COALESCE(w.balance_minor, 0) AS balance_minor,
                    w.id AS wallet_id
             FROM users u
             LEFT JOIN wallets w ON w.user_id = u.id
             ORDER BY u.id DESC LIMIT " . $limit
        )->fetchAll();

        return array_values(array_filter($rows, 'is_array'));
    }
}
