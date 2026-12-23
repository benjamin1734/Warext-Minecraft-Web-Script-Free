<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Update;

final class BackupManager
{
    private const PRODUCT_ID = 'warext-minecraft-web-script-free';
    private const LEGACY_PRODUCT_ID = 'warext-minecraft-web-script';
    /** @var list<string> */
    private const MANUAL_ROOTS = [
        '.env',
        '.htaccess',
        '.env.example',
        'VERSION',
        'composer.json',
        'composer.lock',
        'app',
        'bin',
        'bootstrap',
        'config',
        'database',
        'install',
        'public',
        'resources',
        'routes',
        'storage/installed.lock',
        'vendor',
    ];

    public function __construct(
        private readonly \PDO $pdo,
        private readonly string $basePath,
        private readonly string $backupDirectory
    ) {
    }

    /** @return array{name:string,path:string,sha256:string,size:int,metadata:array<string,mixed>} */
    public function createManualBackup(): array
    {
        return $this->createArchive(
            'manual',
            $this->manualFiles(),
            ['version' => $this->currentVersion()]
        );
    }

    /**
     * @param list<string> $paths
     * @return array{name:string,path:string,sha256:string,size:int,metadata:array<string,mixed>}
     */
    public function createUpdateSnapshot(
        string $updatePublicId,
        array $paths,
        string $fromVersion,
        string $toVersion
    ): array {
        $paths[] = 'VERSION';
        $safe = [];
        foreach ($paths as $path) {
            $safe[] = $this->validateRelativePath($path);
        }
        $paths = array_values(array_unique($safe));

        return $this->createArchive(
            'update',
            $paths,
            [
                'update_public_id' => $updatePublicId,
                'from_version' => $fromVersion,
                'to_version' => $toVersion,
            ]
        );
    }

    /** @return list<array{name:string,path:string,size:int,sha256:string,kind:string,created_at:string,version:?string}> */
    public function listBackups(int $limit = 50): array
    {
        $this->ensureBackupDirectory();
        $files = glob(rtrim($this->backupDirectory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . '*.zip') ?: [];
        rsort($files, SORT_STRING);
        $result = [];

        foreach (array_slice($files, 0, max(1, min(200, $limit))) as $file) {
            if (!is_file($file)) {
                continue;
            }
            $zip = new \ZipArchive();
            if ($zip->open($file) !== true) {
                continue;
            }
            $raw = $zip->getFromName('metadata.json');
            $zip->close();
            if (!is_string($raw)) {
                continue;
            }
            $metadata = json_decode($raw, true);
            if (!is_array($metadata)) {
                continue;
            }
            $result[] = [
                'name' => basename($file),
                'path' => $file,
                'size' => (int) filesize($file),
                'sha256' => (string) hash_file('sha256', $file),
                'kind' => (string) ($metadata['kind'] ?? 'unknown'),
                'created_at' => (string) ($metadata['created_at'] ?? ''),
                'version' => isset($metadata['version']) && is_scalar($metadata['version'])
                    ? (string) $metadata['version']
                    : null,
            ];
        }

        return $result;
    }

    public function restore(string $backupPath): void
    {
        $realBackupDir = realpath($this->backupDirectory);
        $realBackup = realpath($backupPath);
        if (
            $realBackupDir === false
            || $realBackup === false
            || !str_starts_with($realBackup, $realBackupDir . DIRECTORY_SEPARATOR)
            || !is_file($realBackup)
        ) {
            throw new \InvalidArgumentException('Backup path is invalid.');
        }

        $zip = new \ZipArchive();
        if ($zip->open($realBackup) !== true) {
            throw new \RuntimeException('Backup archive cannot be opened.');
        }

        try {
            $metadataRaw = $zip->getFromName('metadata.json');
            $databaseRaw = $zip->getFromName('database.json');
            if (!is_string($metadataRaw) || !is_string($databaseRaw)) {
                throw new \RuntimeException('Backup archive is incomplete.');
            }

            $metadata = json_decode($metadataRaw, true, 128, JSON_THROW_ON_ERROR);
            $database = json_decode($databaseRaw, true, 512, JSON_THROW_ON_ERROR);
            if (
                !is_array($metadata)
                || !is_array($database)
                || !in_array(
                    $metadata['product'] ?? null,
                    [self::PRODUCT_ID, self::LEGACY_PRODUCT_ID],
                    true
                )
                || (int) ($metadata['format_version'] ?? 0) !== 1
            ) {
                throw new \RuntimeException('Backup metadata is invalid.');
            }

            $files = $metadata['files'] ?? null;
            if (!is_array($files)) {
                throw new \RuntimeException('Backup file manifest is invalid.');
            }

            $this->restoreDatabase($database);

            foreach ($files as $path => $fileMeta) {
                if (!is_string($path) || !is_array($fileMeta)) {
                    throw new \RuntimeException('Backup file manifest contains an invalid entry.');
                }
                $safePath = $this->validateRelativePath($path);
                $target = $this->safeTargetPath($safePath);
                $existed = (bool) ($fileMeta['exists'] ?? false);

                if (!$existed) {
                    if (is_file($target) && !is_link($target)) {
                        @unlink($target);
                    }
                    continue;
                }

                $payload = $zip->getFromName('files/' . $safePath);
                if (!is_string($payload)) {
                    throw new \RuntimeException('Backup payload is missing: ' . $safePath);
                }

                $expected = (string) ($fileMeta['sha256'] ?? '');
                if ($expected === '' || !hash_equals($expected, hash('sha256', $payload))) {
                    throw new \RuntimeException('Backup checksum mismatch: ' . $safePath);
                }

                $this->atomicWrite($target, $payload);
            }
        } finally {
            $zip->close();
        }
    }

    /**
     * @param list<string> $paths
     * @param array<string,mixed> $extra
     * @return array{name:string,path:string,sha256:string,size:int,metadata:array<string,mixed>}
     */
    private function createArchive(string $kind, array $paths, array $extra): array
    {
        $this->ensureBackupDirectory();

        $timestamp = gmdate('Ymd-His');
        $suffix = bin2hex(random_bytes(5));
        $name = sprintf('backup-%s-%s-%s.zip', $timestamp, $kind, $suffix);
        $path = rtrim($this->backupDirectory, DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR . $name;

        $zip = new \ZipArchive();
        if ($zip->open($path, \ZipArchive::CREATE | \ZipArchive::EXCL) !== true) {
            throw new \RuntimeException('Backup archive cannot be created.');
        }

        $fileManifest = [];
        try {
            foreach ($paths as $relativePath) {
                $relativePath = $this->validateRelativePath($relativePath);
                $source = $this->safeTargetPath($relativePath);
                if (!is_file($source) || is_link($source)) {
                    $fileManifest[$relativePath] = ['exists' => false, 'sha256' => null];
                    continue;
                }

                $payload = file_get_contents($source);
                if (!is_string($payload)) {
                    throw new \RuntimeException('Unable to read backup source: ' . $relativePath);
                }

                $hash = hash('sha256', $payload);
                if (!$zip->addFromString('files/' . $relativePath, $payload)) {
                    throw new \RuntimeException('Unable to add file to backup: ' . $relativePath);
                }
                $fileManifest[$relativePath] = ['exists' => true, 'sha256' => $hash];
            }

            $database = $this->databaseSnapshot();
            if (!$zip->addFromString(
                'database.json',
                json_encode(
                    $database,
                    JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
                )
            )) {
                throw new \RuntimeException('Unable to write database backup.');
            }

            $metadata = [
                'product' => self::PRODUCT_ID,
                'format_version' => 1,
                'kind' => $kind,
                'created_at' => gmdate('c'),
                'version' => $this->currentVersion(),
                'files' => $fileManifest,
                ...$extra,
            ];
            if (!$zip->addFromString(
                'metadata.json',
                json_encode(
                    $metadata,
                    JSON_PRETTY_PRINT
                    | JSON_THROW_ON_ERROR
                    | JSON_UNESCAPED_SLASHES
                    | JSON_UNESCAPED_UNICODE
                )
            )) {
                throw new \RuntimeException('Unable to write backup metadata.');
            }
        } catch (\Throwable $exception) {
            $zip->close();
            @unlink($path);
            throw $exception;
        }

        $zip->close();
        @chmod($path, 0640);

        return [
            'name' => $name,
            'path' => $path,
            'sha256' => (string) hash_file('sha256', $path),
            'size' => (int) filesize($path),
            'metadata' => $metadata,
        ];
    }

    /** @return array{tables:list<array<string,mixed>>} */
    private function databaseSnapshot(): array
    {
        $tables = [];
        $rows = $this->pdo->query(
            "SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'"
        )->fetchAll(\PDO::FETCH_NUM);

        foreach ($rows as $row) {
            if (!is_array($row) || !isset($row[0]) || !is_string($row[0])) {
                continue;
            }
            $table = $row[0];
            $quoted = $this->quoteIdentifier($table);
            $createRow = $this->pdo->query('SHOW CREATE TABLE ' . $quoted)->fetch(\PDO::FETCH_NUM);
            if (!is_array($createRow) || !isset($createRow[1]) || !is_string($createRow[1])) {
                throw new \RuntimeException('Unable to read table schema: ' . $table);
            }

            $encodedRows = [];
            foreach ($this->pdo->query('SELECT * FROM ' . $quoted)->fetchAll(\PDO::FETCH_ASSOC) as $dataRow) {
                if (!is_array($dataRow)) {
                    continue;
                }
                $encoded = [];
                foreach ($dataRow as $column => $value) {
                    if (!is_string($column)) {
                        continue;
                    }
                    $encoded[$column] = $value === null
                        ? ['null' => true, 'data' => null]
                        : ['null' => false, 'data' => base64_encode((string) $value)];
                }
                $encodedRows[] = $encoded;
            }

            $tables[] = [
                'name' => $table,
                'create_sql' => $createRow[1],
                'rows' => $encodedRows,
            ];
        }

        return ['tables' => $tables];
    }

    /** @param array<string,mixed> $snapshot */
    private function restoreDatabase(array $snapshot): void
    {
        $tables = $snapshot['tables'] ?? null;
        if (!is_array($tables)) {
            throw new \RuntimeException('Database backup has no table list.');
        }

        $this->pdo->exec('SET FOREIGN_KEY_CHECKS=0');
        try {
            $current = $this->pdo->query(
                "SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'"
            )->fetchAll(\PDO::FETCH_NUM);
            foreach ($current as $row) {
                if (is_array($row) && isset($row[0]) && is_string($row[0])) {
                    $this->pdo->exec('DROP TABLE IF EXISTS ' . $this->quoteIdentifier($row[0]));
                }
            }

            foreach ($tables as $table) {
                if (
                    !is_array($table)
                    || !isset($table['name'], $table['create_sql'], $table['rows'])
                    || !is_string($table['name'])
                    || !is_string($table['create_sql'])
                    || !is_array($table['rows'])
                ) {
                    throw new \RuntimeException('Database backup table entry is invalid.');
                }
                $this->pdo->exec($table['create_sql']);
            }

            foreach ($tables as $table) {
                foreach ($table['rows'] as $encodedRow) {
                    if (!is_array($encodedRow) || $encodedRow === []) {
                        continue;
                    }
                    $columns = array_keys($encodedRow);
                    foreach ($columns as $column) {
                        if (!is_string($column)) {
                            throw new \RuntimeException('Database backup column is invalid.');
                        }
                    }
                    $quotedColumns = [];
                    foreach ($columns as $column) {
                        $quotedColumns[] = $this->quoteIdentifier($column);
                    }
                    $sql = 'INSERT INTO ' . $this->quoteIdentifier($table['name'])
                        . ' (' . implode(', ', $quotedColumns) . ')'
                        . ' VALUES (' . implode(', ', array_fill(0, count($columns), '?')) . ')';
                    $values = [];
                    foreach ($columns as $column) {
                        $cell = $encodedRow[$column] ?? null;
                        if (!is_array($cell) || !array_key_exists('null', $cell)) {
                            throw new \RuntimeException('Database backup cell is invalid.');
                        }
                        if ((bool) $cell['null']) {
                            $values[] = null;
                            continue;
                        }
                        $data = $cell['data'] ?? null;
                        if (!is_string($data)) {
                            throw new \RuntimeException('Database backup cell data is invalid.');
                        }
                        $decoded = base64_decode($data, true);
                        if ($decoded === false) {
                            throw new \RuntimeException('Database backup cell encoding is invalid.');
                        }
                        $values[] = $decoded;
                    }
                    $statement = $this->pdo->prepare($sql);
                    $statement->execute($values);
                }
            }
        } finally {
            $this->pdo->exec('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    /** @return list<string> */
    private function manualFiles(): array
    {
        $files = [];
        foreach (self::MANUAL_ROOTS as $root) {
            $source = $this->basePath . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $root);
            if (is_file($source) && !is_link($source)) {
                $files[] = $root;
                continue;
            }
            if (!is_dir($source) || is_link($source)) {
                continue;
            }

            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($source, \FilesystemIterator::SKIP_DOTS)
            );
            foreach ($iterator as $file) {
                if (!$file instanceof \SplFileInfo || !$file->isFile() || $file->isLink()) {
                    continue;
                }
                $relative = str_replace(
                    '\\',
                    '/',
                    substr($file->getPathname(), strlen($this->basePath) + 1)
                );
                if ($this->isVolatilePath($relative)) {
                    continue;
                }
                $files[] = $this->validateRelativePath($relative);
            }
        }

        sort($files, SORT_STRING);
        return array_values(array_unique($files));
    }

    private function isVolatilePath(string $path): bool
    {
        foreach ([
            'storage/backups/',
            'storage/updates/',
            'storage/logs/',
            'storage/sessions/',
            'storage/cache/',
        ] as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return true;
            }
        }

        return false;
    }

    private function validateRelativePath(string $path): string
    {
        $path = str_replace('\\', '/', trim($path));
        if (
            $path === ''
            || str_starts_with($path, '/')
            || str_contains($path, "\0")
            || preg_match('/[\x00-\x1F\x7F]/', $path) === 1
        ) {
            throw new \InvalidArgumentException('Backup path is unsafe.');
        }

        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                throw new \InvalidArgumentException('Backup path traversal is not allowed.');
            }
        }

        return $path;
    }

    private function safeTargetPath(string $relativePath): string
    {
        $relativePath = $this->validateRelativePath($relativePath);
        $base = realpath($this->basePath);
        if ($base === false) {
            throw new \RuntimeException('Application base path is unavailable.');
        }

        $parts = explode('/', $relativePath);
        $cursor = $base;
        foreach (array_slice($parts, 0, -1) as $segment) {
            $cursor .= DIRECTORY_SEPARATOR . $segment;
            if (is_link($cursor)) {
                throw new \RuntimeException('Symlink path is not allowed in backup restore.');
            }
        }

        $target = $base . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
        if (is_link($target)) {
            throw new \RuntimeException('Symlink target is not allowed in backup restore.');
        }

        return $target;
    }

    private function atomicWrite(string $target, string $payload): void
    {
        $directory = dirname($target);
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException('Unable to create restore directory.');
        }

        $temporary = $target . '.warext-restore-' . bin2hex(random_bytes(5));
        if (file_put_contents($temporary, $payload, LOCK_EX) === false) {
            throw new \RuntimeException('Unable to write restored file.');
        }

        if (!rename($temporary, $target)) {
            @unlink($temporary);
            throw new \RuntimeException('Unable to finalize restored file.');
        }
    }

    private function ensureBackupDirectory(): void
    {
        if (
            !is_dir($this->backupDirectory)
            && !mkdir($this->backupDirectory, 0770, true)
            && !is_dir($this->backupDirectory)
        ) {
            throw new \RuntimeException('Backup directory cannot be created.');
        }
    }

    private function currentVersion(): string
    {
        $version = trim((string) @file_get_contents($this->basePath . '/VERSION'));
        if ($version === '') {
            throw new \RuntimeException('VERSION file is unavailable.');
        }

        return $version;
    }

    private function quoteIdentifier(string $identifier): string
    {
        if ($identifier === '' || preg_match('/^[A-Za-z0-9_$]+$/', $identifier) !== 1) {
            throw new \RuntimeException('Unsafe database identifier.');
        }

        $tick = chr(96);
        return $tick . str_replace($tick, $tick . $tick, $identifier) . $tick;
    }
}
