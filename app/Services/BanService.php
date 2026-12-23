<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services;

final class BanService
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    /** @return array<string,mixed>|null */
    public function activeBan(int $userId): ?array
    {
        $statement = $this->pdo->prepare(
            "SELECT *
             FROM bans
             WHERE user_id = ?
               AND revoked_at IS NULL
               AND starts_at <= UTC_TIMESTAMP()
               AND (expires_at IS NULL OR expires_at > UTC_TIMESTAMP())
             ORDER BY id DESC
             LIMIT 1"
        );
        $statement->execute([$userId]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    public function ban(
        int $userId,
        ?int $actorUserId,
        string $reason,
        ?int $hours = null
    ): int {
        $reason = trim($reason);

        if ($reason === '' || mb_strlen($reason) > 500) {
            throw new \InvalidArgumentException(
                'Ban reason must be between 1 and 500 characters.'
            );
        }

        $expiresAt = $hours !== null && $hours > 0
            ? gmdate('Y-m-d H:i:s', time() + ($hours * 3600))
            : null;

        $statement = $this->pdo->prepare(
            'INSERT INTO bans (
                user_id,
                actor_user_id,
                ban_type,
                reason,
                expires_at
             ) VALUES (?, ?, ?, ?, ?)'
        );

        $statement->execute([
            $userId,
            $actorUserId,
            'site',
            $reason,
            $expiresAt,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function revoke(
        int $userId,
        ?int $actorUserId,
        string $reason = 'Administrative revoke'
    ): void {
        $statement = $this->pdo->prepare(
            'UPDATE bans
             SET revoked_at = UTC_TIMESTAMP(),
                 revoked_by = ?,
                 revoke_reason = ?
             WHERE user_id = ?
               AND revoked_at IS NULL
               AND starts_at <= UTC_TIMESTAMP()
               AND (expires_at IS NULL OR expires_at > UTC_TIMESTAMP())'
        );

        $statement->execute([
            $actorUserId,
            mb_substr(trim($reason), 0, 500),
            $userId,
        ]);
    }
}
