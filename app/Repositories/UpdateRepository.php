<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Repositories;

final class UpdateRepository
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    /** @param array<string,mixed> $manifest */
    public function createStaged(
        string $publicId,
        string $fromVersion,
        string $toVersion,
        string $packageName,
        string $packageSha256,
        array $manifest,
        string $stagingPath,
        int $actorUserId
    ): int {
        $statement = $this->pdo->prepare(
            'INSERT INTO update_history (
                public_id, from_version, to_version, status,
                package_name, package_sha256, manifest_json,
                staging_path, started_by
             ) VALUES (?, ?, ?, \'staged\', ?, ?, ?, ?, ?)'
        );
        $statement->execute([
            $publicId,
            $fromVersion,
            $toVersion,
            $packageName,
            $packageSha256,
            json_encode(
                $manifest,
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
            ),
            $stagingPath,
            $actorUserId,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /** @return array<string,mixed>|null */
    public function find(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT h.*, u.username AS actor_username
             FROM update_history h
             LEFT JOIN users u ON u.id = h.started_by
             WHERE h.id = ? LIMIT 1'
        );
        $statement->execute([$id]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    /** @return list<array<string,mixed>> */
    public function recent(int $limit = 50): array
    {
        $limit = max(1, min(200, $limit));

        return array_values(array_filter(
            $this->pdo->query(
                'SELECT h.*, u.username AS actor_username
                 FROM update_history h
                 LEFT JOIN users u ON u.id = h.started_by
                 ORDER BY h.id DESC LIMIT ' . $limit
            )->fetchAll(),
            'is_array'
        ));
    }

    public function markApplying(int $id, string $backupPath): void
    {
        $statement = $this->pdo->prepare(
            "UPDATE update_history
             SET status = 'applying', backup_path = ?, started_at = UTC_TIMESTAMP(),
                 error_message = NULL, updated_at = UTC_TIMESTAMP()
             WHERE id = ? AND status = 'staged'"
        );
        $statement->execute([$backupPath, $id]);
        if ($statement->rowCount() !== 1) {
            throw new \RuntimeException('Update is no longer in staged state.');
        }
    }

    public function markCompleted(int $id): void
    {
        $this->pdo->prepare(
            "UPDATE update_history
             SET status = 'completed', completed_at = UTC_TIMESTAMP(),
                 error_message = NULL, updated_at = UTC_TIMESTAMP()
             WHERE id = ?"
        )->execute([$id]);
    }

    public function markFailed(int $id, string $message): void
    {
        $this->pdo->prepare(
            "UPDATE update_history
             SET status = 'failed', error_message = ?, updated_at = UTC_TIMESTAMP()
             WHERE id = ?"
        )->execute([mb_substr($message, 0, 500), $id]);
    }

    public function markRolledBack(int $id, ?string $message = null): void
    {
        $this->pdo->prepare(
            "UPDATE update_history
             SET status = 'rolled_back', rolled_back_at = UTC_TIMESTAMP(),
                 error_message = ?, updated_at = UTC_TIMESTAMP()
             WHERE id = ?"
        )->execute([$message !== null ? mb_substr($message, 0, 500) : null, $id]);
    }

    public function hasCompletedAfter(int $id): bool
    {
        $statement = $this->pdo->prepare(
            "SELECT 1 FROM update_history
             WHERE id > ? AND status = 'completed'
             LIMIT 1"
        );
        $statement->execute([$id]);

        return $statement->fetchColumn() !== false;
    }
}
