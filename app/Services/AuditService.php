<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services;

final class AuditService
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    /**
     * @param array<string,mixed>|null $before
     * @param array<string,mixed>|null $after
     */
    public function record(
        ?int $actorUserId,
        string $action,
        ?string $targetType = null,
        ?string $targetId = null,
        ?string $ipAddress = null,
        ?string $userAgent = null,
        ?array $before = null,
        ?array $after = null
    ): void {
        $statement = $this->pdo->prepare(
            'INSERT INTO audit_logs (
                actor_user_id,
                ip_address,
                user_agent,
                action,
                target_type,
                target_id,
                before_data,
                after_data
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );

        $statement->execute([
            $actorUserId,
            $ipAddress,
            $userAgent !== null
                ? mb_substr($userAgent, 0, 255)
                : null,
            $action,
            $targetType,
            $targetId,
            $before !== null
                ? json_encode(
                    $before,
                    JSON_THROW_ON_ERROR
                    | JSON_UNESCAPED_SLASHES
                    | JSON_UNESCAPED_UNICODE
                )
                : null,
            $after !== null
                ? json_encode(
                    $after,
                    JSON_THROW_ON_ERROR
                    | JSON_UNESCAPED_SLASHES
                    | JSON_UNESCAPED_UNICODE
                )
                : null,
        ]);
    }
}
