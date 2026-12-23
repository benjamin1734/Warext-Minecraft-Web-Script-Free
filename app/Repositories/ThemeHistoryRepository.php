<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Repositories;

final class ThemeHistoryRepository
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    /** @param array<string,mixed> $manifest
     *  @param array<string,string> $checksums
     */
    public function begin(
        string $publicId,
        string $themeKey,
        string $action,
        ?string $fromVersion,
        ?string $toVersion,
        ?string $packageName,
        ?string $packageSha256,
        array $manifest,
        array $checksums,
        bool $trustedPhp,
        int $actorUserId
    ): int {
        $statement = $this->pdo->prepare(
            'INSERT INTO theme_history (
                public_id, theme_key, action, from_version, to_version,
                package_name, package_sha256, manifest_json, checksums_json,
                trusted_php, status, actor_user_id
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $statement->execute([
            $publicId,
            $themeKey,
            $action,
            $fromVersion,
            $toVersion,
            $packageName,
            $packageSha256,
            json_encode($manifest, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            json_encode($checksums, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
            $trustedPhp ? 1 : 0,
            'pending',
            $actorUserId,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function complete(int $id, ?string $backupPath = null): void
    {
        $statement = $this->pdo->prepare(
            "UPDATE theme_history
             SET status = 'completed',
                 backup_path = ?,
                 completed_at = UTC_TIMESTAMP(),
                 error_message = NULL
             WHERE id = ?"
        );
        $statement->execute([$backupPath, $id]);
    }

    public function fail(int $id, string $message): void
    {
        $statement = $this->pdo->prepare(
            "UPDATE theme_history
             SET status = 'failed',
                 error_message = ?,
                 completed_at = UTC_TIMESTAMP()
             WHERE id = ?"
        );
        $statement->execute([mb_substr($message, 0, 500), $id]);
    }

    public function markRolledBack(int $id): void
    {
        $statement = $this->pdo->prepare(
            "UPDATE theme_history
             SET status = 'rolled_back',
                 rolled_back_at = UTC_TIMESTAMP()
             WHERE id = ?"
        );
        $statement->execute([$id]);
    }

    /** @return array<string,mixed>|null */
    public function find(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT h.*, u.username AS actor_username
             FROM theme_history h
             LEFT JOIN users u ON u.id = h.actor_user_id
             WHERE h.id = ? LIMIT 1'
        );
        $statement->execute([$id]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    /** @return list<array<string,mixed>> */
    public function recent(int $limit = 100): array
    {
        $limit = max(1, min(500, $limit));
        $rows = $this->pdo->query(
            'SELECT h.*, u.username AS actor_username
             FROM theme_history h
             LEFT JOIN users u ON u.id = h.actor_user_id
             ORDER BY h.id DESC
             LIMIT ' . $limit
        )->fetchAll();

        return array_values(array_filter($rows, 'is_array'));
    }
}
