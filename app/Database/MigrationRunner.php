<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Database;

final class MigrationRunner
{
    public function __construct(
        private readonly \PDO $pdo,
        private readonly string $migrationPath,
    ) {
    }

    /** @return list<string> */
    public function migrate(): array
    {
        $this->ensureTable();
        $applied = [];

        $files = glob(rtrim($this->migrationPath, '/') . '/*.php') ?: [];
        sort($files, SORT_STRING);

        foreach ($files as $file) {
            $migration = require $file;
            if (!$migration instanceof MigrationInterface) {
                throw new \RuntimeException("Invalid migration: {$file}");
            }

            if ($this->isApplied($migration->id())) {
                continue;
            }

            // MySQL/MariaDB implicitly commit many DDL statements. Wrapping an entire
            // migration in a PDO transaction would therefore produce a false rollback
            // guarantee and can fail on commit(). Each migration is written so it is
            // safe to re-run, and it is recorded only after up() finishes successfully.
            try {
                $migration->up($this->pdo);
            } catch (\Throwable $exception) {
                throw new \RuntimeException(
                    'Migration failed (' . $migration->id() . '): '
                    . $exception->getMessage(),
                    0,
                    $exception
                );
            }
            $stmt = $this->pdo->prepare(
                'INSERT INTO schema_migrations (migration, applied_at) VALUES (?, UTC_TIMESTAMP())'
            );
            $stmt->execute([$migration->id()]);
            $applied[] = $migration->id();
        }

        return $applied;
    }

    private function ensureTable(): void
    {
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS schema_migrations (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                migration VARCHAR(190) NOT NULL UNIQUE,
                applied_at DATETIME NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    private function isApplied(string $id): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM schema_migrations WHERE migration = ? LIMIT 1');
        $stmt->execute([$id]);
        return (bool) $stmt->fetchColumn();
    }
}
