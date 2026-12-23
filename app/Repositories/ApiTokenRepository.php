<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Repositories;

final class ApiTokenRepository
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    /** @param list<string> $scopes */
    public function create(
        int $userId,
        string $name,
        string $selector,
        string $tokenHash,
        array $scopes,
        ?string $expiresAt
    ): int {
        $statement = $this->pdo->prepare(
            'INSERT INTO api_tokens
                (user_id, name, selector, token_hash, scopes_json, expires_at)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $statement->execute([
            $userId,
            $name,
            $selector,
            $tokenHash,
            json_encode($scopes, JSON_THROW_ON_ERROR),
            $expiresAt,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /** @return array<string,mixed>|null */
    public function findBySelector(string $selector): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT *
             FROM api_tokens
             WHERE selector = ?
               AND revoked_at IS NULL
               AND (expires_at IS NULL OR expires_at > UTC_TIMESTAMP())
             LIMIT 1'
        );
        $statement->execute([$selector]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    /** @return list<array<string,mixed>> */
    public function forUser(int $userId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, name, selector, scopes_json, expires_at, revoked_at,
                    last_used_at, last_ip, created_at, updated_at
             FROM api_tokens
             WHERE user_id = ?
             ORDER BY id DESC'
        );
        $statement->execute([$userId]);

        return array_values(array_filter($statement->fetchAll(), 'is_array'));
    }

    public function activeCountForUser(int $userId): int
    {
        $statement = $this->pdo->prepare(
            'SELECT COUNT(*)
             FROM api_tokens
             WHERE user_id = ?
               AND revoked_at IS NULL
               AND (expires_at IS NULL OR expires_at > UTC_TIMESTAMP())'
        );
        $statement->execute([$userId]);

        return (int) $statement->fetchColumn();
    }

    public function revokeForUser(int $tokenId, int $userId): bool
    {
        $statement = $this->pdo->prepare(
            'UPDATE api_tokens
             SET revoked_at = UTC_TIMESTAMP(), updated_at = UTC_TIMESTAMP()
             WHERE id = ? AND user_id = ? AND revoked_at IS NULL'
        );
        $statement->execute([$tokenId, $userId]);

        return $statement->rowCount() === 1;
    }

    public function touchUsage(int $tokenId, string $ipAddress): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE api_tokens
             SET last_used_at = UTC_TIMESTAMP(), last_ip = ?, updated_at = UTC_TIMESTAMP()
             WHERE id = ?'
        );
        $statement->execute([$ipAddress, $tokenId]);
    }
}
