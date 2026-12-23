<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services;

final class LoginRateLimiter
{
    public function __construct(
        private readonly \PDO $pdo,
        private readonly int $maxAttempts = 5,
        private readonly int $windowSeconds = 900
    ) {
    }

    public function blocked(
        string $identity,
        string $ipAddress
    ): bool {
        $cutoff = gmdate(
            'Y-m-d H:i:s',
            time() - max(60, $this->windowSeconds)
        );
        $identityHash = $this->identityHash($identity);

        $statement = $this->pdo->prepare(
            'SELECT COUNT(*)
             FROM login_attempts
             WHERE success = 0
               AND created_at >= ?
               AND (identity_hash = ? OR ip_address = ?)'
        );
        $statement->execute([
            $cutoff,
            $identityHash,
            $ipAddress,
        ]);

        return (int) $statement->fetchColumn()
            >= max(1, $this->maxAttempts);
    }

    public function record(
        string $identity,
        string $ipAddress,
        bool $success,
        ?int $userId = null
    ): void {
        $statement = $this->pdo->prepare(
            'INSERT INTO login_attempts (
                user_id,
                identity_hash,
                ip_address,
                success
             ) VALUES (?, ?, ?, ?)'
        );

        $statement->execute([
            $userId,
            $this->identityHash($identity),
            $ipAddress,
            $success ? 1 : 0,
        ]);
    }

    private function identityHash(string $identity): string
    {
        return hash(
            'sha256',
            mb_strtolower(trim($identity))
        );
    }
}
