<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Update;

use Warext\MinecraftWeb\Database\MigrationRunner;
use Warext\MinecraftWeb\Repositories\UpdateRepository;

final class UpdateManager
{
    private const MAX_PACKAGE_BYTES = 104857600;
    private const PRODUCT_ID = 'warext-minecraft-web-script-free';
    private const LEGACY_PRODUCT_ID = 'warext-minecraft-web-script';

    public function __construct(
        private readonly \PDO $pdo,
        private readonly string $basePath,
        private readonly string $stagingDirectory,
        private readonly BackupManager $backups,
        private readonly UpdateRepository $updates
    ) {
    }

    /**
     * @param array<string,mixed> $upload
     * @return array<string,mixed>
     */
    public function stageUpload(array $upload, int $actorUserId): array
    {
        $error = isset($upload['error']) && is_numeric($upload['error'])
            ? (int) $upload['error']
            : UPLOAD_ERR_NO_FILE;
        if ($error !== UPLOAD_ERR_OK) {
            throw new \InvalidArgumentException('Update ZIP upload failed.');
        }

        $temporaryPath = isset($upload['tmp_name']) && is_string($upload['tmp_name'])
            ? $upload['tmp_name']
            : '';
        $originalName = isset($upload['name']) && is_string($upload['name'])
            ? basename($upload['name'])
            : 'update.zip';
        $size = isset($upload['size']) && is_numeric($upload['size'])
            ? (int) $upload['size']
            : (is_file($temporaryPath) ? (int) filesize($temporaryPath) : 0);

        if (
            !is_file($temporaryPath)
            || $size < 1
            || $size > self::MAX_PACKAGE_BYTES
            || !str_ends_with(strtolower($originalName), '.zip')
        ) {
            throw new \InvalidArgumentException('Update package must be a valid ZIP up to 100 MB.');
        }

        $this->ensureStagingDirectory();

        $incoming = rtrim($this->stagingDirectory, DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR . 'incoming-' . bin2hex(random_bytes(8)) . '.zip';
        $moved = is_uploaded_file($temporaryPath)
            ? move_uploaded_file($temporaryPath, $incoming)
            : (PHP_SAPI === 'cli' ? copy($temporaryPath, $incoming) : false);

        if (!$moved || !is_file($incoming)) {
            throw new \RuntimeException('Update package could not be moved into staging.');
        }
        @chmod($incoming, 0640);

        $id = 0;
        $stagePath = null;

        try {
            $zip = new \ZipArchive();
            if ($zip->open($incoming) !== true) {
                throw new \InvalidArgumentException('Update ZIP cannot be opened.');
            }

            try {
                $rawManifest = $zip->getFromName('update-manifest.json');
                if (!is_string($rawManifest)) {
                    throw new \InvalidArgumentException('Update manifest is missing.');
                }
                $this->verifyManifestChecksum($zip, $rawManifest);
                $manifest = json_decode($rawManifest, true, 128, JSON_THROW_ON_ERROR);
                if (!is_array($manifest)) {
                    throw new \InvalidArgumentException('Update manifest is invalid.');
                }

                $currentVersion = $this->currentVersion();
                $validated = $this->validateManifest($manifest, $currentVersion);
                $this->validateArchiveEntries($zip, $validated['files']);
                $this->verifyZipChecksums($zip, $validated['checksums']);

                $publicId = strtoupper(substr(bin2hex(random_bytes(16)), 0, 26));
                $stagePath = rtrim($this->stagingDirectory, DIRECTORY_SEPARATOR)
                    . DIRECTORY_SEPARATOR . $publicId;
                $filesPath = $stagePath . DIRECTORY_SEPARATOR . 'files';
                if (!mkdir($filesPath, 0770, true) && !is_dir($filesPath)) {
                    throw new \RuntimeException('Update staging directory cannot be created.');
                }

                foreach ($validated['files'] as $relativePath) {
                    $payload = $zip->getFromName($relativePath);
                    if (!is_string($payload)) {
                        throw new \RuntimeException('Update payload is missing: ' . $relativePath);
                    }
                    $target = $this->stagingFilePath($filesPath, $relativePath);
                    $this->atomicWrite($target, $payload, '.warext-stage-');
                }

                if (!copy($incoming, $stagePath . DIRECTORY_SEPARATOR . 'package.zip')) {
                    throw new \RuntimeException('Unable to retain staged update package.');
                }
                if (file_put_contents(
                    $stagePath . DIRECTORY_SEPARATOR . 'manifest.json',
                    json_encode(
                        $validated,
                        JSON_PRETTY_PRINT
                        | JSON_THROW_ON_ERROR
                        | JSON_UNESCAPED_SLASHES
                        | JSON_UNESCAPED_UNICODE
                    ),
                    LOCK_EX
                ) === false) {
                    throw new \RuntimeException('Unable to retain staged update manifest.');
                }

                $id = $this->updates->createStaged(
                    $publicId,
                    $validated['from'],
                    $validated['to'],
                    $originalName,
                    (string) hash_file('sha256', $incoming),
                    $validated,
                    $stagePath,
                    $actorUserId
                );
            } finally {
                $zip->close();
            }
        } catch (\Throwable $exception) {
            @unlink($incoming);
            throw $exception;
        }

        @unlink($incoming);
        $row = $this->updates->find($id);
        if ($row === null) {
            throw new \RuntimeException('Staged update history could not be loaded.');
        }

        return $row;
    }

    /** @return array<string,mixed> */
    public function apply(int $updateId): array
    {
        return $this->withUpdateLock(function () use ($updateId): array {
            $row = $this->updates->find($updateId);
            if ($row === null || (string) $row['status'] !== 'staged') {
                throw new \InvalidArgumentException('Only a staged update can be applied.');
            }

            $manifest = $this->manifestFromRow($row);
            if ($this->currentVersion() !== $manifest['from']) {
                throw new \RuntimeException('Installed version no longer matches update source version.');
            }

            $stagePath = $this->validatedStagePath((string) $row['staging_path']);
            $filesPath = $stagePath . DIRECTORY_SEPARATOR . 'files';
            $this->verifyStagedChecksums($filesPath, $manifest['checksums']);

            $snapshotPaths = array_values(array_unique([
                ...$manifest['files'],
                ...$manifest['delete'],
                'VERSION',
            ]));
            $backup = $this->backups->createUpdateSnapshot(
                (string) $row['public_id'],
                $snapshotPaths,
                $manifest['from'],
                $manifest['to']
            );

            $this->updates->markApplying($updateId, $backup['path']);

            try {
                foreach ($manifest['files'] as $relativePath) {
                    $source = $this->stagingFilePath($filesPath, $relativePath);
                    $payload = file_get_contents($source);
                    if (!is_string($payload)) {
                        throw new \RuntimeException('Staged update file is unreadable: ' . $relativePath);
                    }
                    $target = $this->applicationTargetPath($relativePath);
                    $this->atomicWrite($target, $payload, '.warext-update-');
                }

                $runner = new MigrationRunner(
                    $this->pdo,
                    $this->basePath . '/database/migrations'
                );
                $runner->migrate();

                foreach ($manifest['delete'] as $relativePath) {
                    $target = $this->applicationTargetPath($relativePath);
                    if (is_dir($target)) {
                        throw new \RuntimeException('Update manifest cannot delete directories.');
                    }
                    if (is_file($target) && !@unlink($target)) {
                        throw new \RuntimeException('Unable to delete obsolete file: ' . $relativePath);
                    }
                }

                if ($this->currentVersion() !== $manifest['to']) {
                    throw new \RuntimeException('VERSION did not advance to update target.');
                }

                $this->updates->markCompleted($updateId);
                $this->removeTree($stagePath);
            } catch (\Throwable $exception) {
                $this->updates->markFailed($updateId, $exception->getMessage());

                try {
                    $this->backups->restore($backup['path']);
                    $this->updates->markRolledBack(
                        $updateId,
                        'Automatic rollback after update failure: ' . $exception->getMessage()
                    );
                } catch (\Throwable $rollbackException) {
                    $this->updates->markFailed(
                        $updateId,
                        'Update failed: ' . $exception->getMessage()
                        . ' | Rollback failed: ' . $rollbackException->getMessage()
                    );
                }

                throw new \RuntimeException('Update failed and rollback was attempted.', 0, $exception);
            }

            $updated = $this->updates->find($updateId);
            if ($updated === null) {
                throw new \RuntimeException('Completed update history could not be loaded.');
            }

            return $updated;
        });
    }

    public function rollback(int $updateId): void
    {
        $this->withUpdateLock(function () use ($updateId): void {
            $row = $this->updates->find($updateId);
            if ($row === null || (string) $row['status'] !== 'completed') {
                throw new \InvalidArgumentException('Only a completed update can be rolled back.');
            }
            if ($this->updates->hasCompletedAfter($updateId)) {
                throw new \RuntimeException('A newer completed update exists; rollback is not safe.');
            }

            $manifest = $this->manifestFromRow($row);
            if ($this->currentVersion() !== $manifest['to']) {
                throw new \RuntimeException('Installed version no longer matches this update target.');
            }

            $backupPath = isset($row['backup_path']) && is_string($row['backup_path'])
                ? $row['backup_path']
                : '';
            if ($backupPath === '') {
                throw new \RuntimeException('Rollback snapshot is unavailable.');
            }

            $this->backups->restore($backupPath);
            if ($this->currentVersion() !== $manifest['from']) {
                throw new \RuntimeException('Rollback restored files but VERSION is inconsistent.');
            }
            $this->updates->markRolledBack($updateId, 'Manual rollback completed.');
        });
    }

    /**
     * @param array<string,mixed> $manifest
     * @return array{
     *   product:string,manifest_version:int,package_type:string,from:string,to:string,
     *   requires_php:string,migrations:list<string>,delete:list<string>,
     *   files:list<string>,checksums:array<string,string>,generated_at:?string
     * }
     */
    private function validateManifest(array $manifest, string $currentVersion): array
    {
        if (!in_array(
            $manifest['product'] ?? null,
            [self::PRODUCT_ID, self::LEGACY_PRODUCT_ID],
            true
        )) {
            throw new \InvalidArgumentException('Update product identifier is invalid.');
        }
        if ((int) ($manifest['manifest_version'] ?? 0) !== 1) {
            throw new \InvalidArgumentException('Unsupported update manifest version.');
        }
        if (($manifest['package_type'] ?? null) !== 'update') {
            throw new \InvalidArgumentException('Update package type is invalid.');
        }

        $from = is_string($manifest['from'] ?? null) ? trim($manifest['from']) : '';
        $to = is_string($manifest['to'] ?? null) ? trim($manifest['to']) : '';
        if (
            preg_match('/^\d+\.\d+\.\d+$/', $from) !== 1
            || preg_match('/^\d+\.\d+\.\d+$/', $to) !== 1
            || $from !== $currentVersion
            || version_compare($to, $from, '<=')
        ) {
            throw new \InvalidArgumentException('Update version transition is invalid.');
        }

        $requiresPhp = is_string($manifest['requires_php'] ?? null)
            ? trim($manifest['requires_php'])
            : '';
        if (!$this->phpRequirementSatisfied($requiresPhp, PHP_VERSION)) {
            throw new \InvalidArgumentException('Update PHP requirement is not satisfied.');
        }

        $files = $this->pathList($manifest['files'] ?? null);
        $delete = $this->pathList($manifest['delete'] ?? []);
        $migrations = $this->pathList($manifest['migrations'] ?? []);
        if ($files === []) {
            throw new \InvalidArgumentException('Update contains no files.');
        }

        foreach ($migrations as $migration) {
            if (!str_starts_with($migration, 'database/migrations/') || !in_array($migration, $files, true)) {
                throw new \InvalidArgumentException('Update migration list is inconsistent.');
            }
        }

        $rawChecksums = $manifest['checksums'] ?? null;
        if (!is_array($rawChecksums) || count($rawChecksums) !== count($files)) {
            throw new \InvalidArgumentException('Update checksum manifest is incomplete.');
        }
        $checksums = [];
        foreach ($rawChecksums as $path => $hash) {
            if (!is_string($path) || !is_string($hash)) {
                throw new \InvalidArgumentException('Update checksum entry is invalid.');
            }
            $safePath = $this->validateUpdatePath($path);
            if (!in_array($safePath, $files, true) || preg_match('/^[a-f0-9]{64}$/', $hash) !== 1) {
                throw new \InvalidArgumentException('Update checksum entry is inconsistent.');
            }
            $checksums[$safePath] = $hash;
        }

        foreach ($files as $path) {
            if (!isset($checksums[$path])) {
                throw new \InvalidArgumentException('Update checksum is missing: ' . $path);
            }
        }

        return [
            'product' => self::PRODUCT_ID,
            'manifest_version' => 1,
            'package_type' => 'update',
            'from' => $from,
            'to' => $to,
            'requires_php' => $requiresPhp,
            'migrations' => $migrations,
            'delete' => $delete,
            'files' => $files,
            'checksums' => $checksums,
            'generated_at' => isset($manifest['generated_at']) && is_string($manifest['generated_at'])
                ? $manifest['generated_at']
                : null,
        ];
    }

    private function phpRequirementSatisfied(string $constraint, string $version): bool
    {
        $alternatives = preg_split('/\s*\|\|\s*/', trim($constraint));
        if (!is_array($alternatives) || $alternatives === []) {
            return false;
        }

        $validAlternative = false;
        foreach ($alternatives as $alternative) {
            $normalized = preg_replace('/\s+/', '', trim($alternative));
            if (!is_string($normalized) || $normalized === '') {
                return false;
            }
            preg_match_all('/(>=|<=|>|<|=)?(\d+\.\d+(?:\.\d+)?)/', $normalized, $conditions, PREG_SET_ORDER);
            if ($conditions === [] || implode('', array_map(static fn (array $condition): string => $condition[0], $conditions)) !== $normalized) {
                return false;
            }

            $matchesAlternative = true;
            foreach ($conditions as $condition) {
                $operator = $condition[1] !== '' ? $condition[1] : '=';
                $comparison = version_compare($version, $condition[2]);
                $matchesAlternative = $matchesAlternative && match ($operator) {
                    '>=' => $comparison >= 0,
                    '<=' => $comparison <= 0,
                    '>' => $comparison > 0,
                    '<' => $comparison < 0,
                    '=' => $comparison === 0,
                    default => false,
                };
            }
            $validAlternative = $matchesAlternative || $validAlternative;
        }

        return $validAlternative;
    }

    /** @return list<string> */
    private function pathList(mixed $value): array
    {
        if (!is_array($value)) {
            throw new \InvalidArgumentException('Update path list is invalid.');
        }

        $result = [];
        foreach ($value as $path) {
            if (!is_string($path)) {
                throw new \InvalidArgumentException('Update path entry is invalid.');
            }
            $result[] = $this->validateUpdatePath($path);
        }

        return array_values(array_unique($result));
    }

    private function validateUpdatePath(string $path): string
    {
        $path = str_replace('\\', '/', trim($path));
        if (
            $path === ''
            || str_starts_with($path, '/')
            || str_contains($path, "\0")
            || preg_match('/[\x00-\x1F\x7F]/', $path) === 1
        ) {
            throw new \InvalidArgumentException('Update path is unsafe.');
        }
        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                throw new \InvalidArgumentException('Update path traversal is not allowed.');
            }
        }

        $exact = [
            '.htaccess',
            '.env.example',
            'VERSION',
            'release-manifest.json',
            'update-manifest.json',
            'composer.json',
            'composer.lock',
            'README.md',
        ];
        $prefixes = [
            'app/',
            'bin/',
            'bootstrap/',
            'config/',
            'database/',
            'docs/',
            'install/',
            'public/',
            'resources/',
            'routes/',
            'themes/',
            'tests/',
            'tools/',
            '.github/',
            'vendor/',
        ];
        $allowed = in_array($path, $exact, true);
        foreach ($prefixes as $prefix) {
            if (str_starts_with($path, $prefix)) {
                $allowed = true;
                break;
            }
        }
        if (!$allowed) {
            throw new \InvalidArgumentException('Update path is outside allowed application roots: ' . $path);
        }

        return $path;
    }

    /** @param list<string> $files */
    private function validateArchiveEntries(\ZipArchive $zip, array $files): void
    {
        $allowed = array_fill_keys($files, true);
        $allowed['update-manifest.json'] = true;
        $allowed['update-manifest-sha256.txt'] = true;

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $entry = $zip->getNameIndex($index);
            if (!is_string($entry) || $entry === '') {
                throw new \InvalidArgumentException('Update ZIP has an invalid entry.');
            }
            if (str_ends_with($entry, '/')) {
                continue;
            }
            $safe = str_replace('\\', '/', $entry);
            if (!isset($allowed[$safe])) {
                throw new \InvalidArgumentException('Update ZIP contains an unexpected file: ' . $safe);
            }
        }
    }

    /** @param array<string,string> $checksums */
    private function verifyZipChecksums(\ZipArchive $zip, array $checksums): void
    {
        foreach ($checksums as $path => $expected) {
            if ($path === 'update-manifest.json') {
                continue; // A manifest cannot contain its own SHA-256 checksum.
            }
            $payload = $zip->getFromName($path);
            if (!is_string($payload) || !hash_equals($expected, hash('sha256', $payload))) {
                throw new \InvalidArgumentException('Update checksum mismatch: ' . $path);
            }
        }
    }

    private function verifyManifestChecksum(\ZipArchive $zip, string $manifest): void
    {
        $checksumFile = $zip->getFromName('update-manifest-sha256.txt');
        if (!is_string($checksumFile)) {
            return;
        }

        if (
            preg_match('/^([a-f0-9]{64})\\s+update-manifest\\.json\\s*$/i', trim($checksumFile), $matches) !== 1
            || !hash_equals(strtolower($matches[1]), hash('sha256', $manifest))
        ) {
            throw new \InvalidArgumentException('Update manifest checksum is invalid.');
        }
    }

    /** @param array<string,string> $checksums */
    private function verifyStagedChecksums(string $filesPath, array $checksums): void
    {
        foreach ($checksums as $path => $expected) {
            if ($path === 'update-manifest.json') {
                continue; // A manifest cannot contain its own SHA-256 checksum.
            }
            $file = $this->stagingFilePath($filesPath, $path);
            $actual = is_file($file) ? hash_file('sha256', $file) : false;
            if (!is_string($actual) || !hash_equals($expected, $actual)) {
                throw new \RuntimeException('Staged update checksum mismatch: ' . $path);
            }
        }
    }

    /** @param array<string,mixed> $row
     * @return array{
     *   product:string,manifest_version:int,package_type:string,from:string,to:string,
     *   requires_php:string,migrations:list<string>,delete:list<string>,
     *   files:list<string>,checksums:array<string,string>,generated_at:?string
     * }
     */
    private function manifestFromRow(array $row): array
    {
        $raw = $row['manifest_json'] ?? null;
        if (!is_string($raw)) {
            throw new \RuntimeException('Stored update manifest is unavailable.');
        }
        $manifest = json_decode($raw, true, 128, JSON_THROW_ON_ERROR);
        if (!is_array($manifest)) {
            throw new \RuntimeException('Stored update manifest is invalid.');
        }

        return $this->validateManifest($manifest, (string) ($row['from_version'] ?? ''));
    }

    private function validatedStagePath(string $path): string
    {
        $root = realpath($this->stagingDirectory);
        $real = realpath($path);
        if (
            $root === false
            || $real === false
            || !str_starts_with($real, $root . DIRECTORY_SEPARATOR)
            || !is_dir($real)
        ) {
            throw new \RuntimeException('Staged update path is invalid.');
        }

        return $real;
    }

    private function stagingFilePath(string $filesPath, string $relativePath): string
    {
        $safe = $this->validateUpdatePath($relativePath);
        $root = rtrim($filesPath, DIRECTORY_SEPARATOR);
        $target = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $safe);
        $this->rejectSymlinkParents($root, $safe);

        return $target;
    }

    private function applicationTargetPath(string $relativePath): string
    {
        $safe = $this->validateUpdatePath($relativePath);
        $base = realpath($this->basePath);
        if ($base === false) {
            throw new \RuntimeException('Application base path is unavailable.');
        }
        $this->rejectSymlinkParents($base, $safe);

        $target = $base . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $safe);
        if (is_link($target)) {
            throw new \RuntimeException('Update cannot replace a symlink target.');
        }

        return $target;
    }

    private function rejectSymlinkParents(string $root, string $relativePath): void
    {
        $cursor = rtrim($root, DIRECTORY_SEPARATOR);
        foreach (array_slice(explode('/', $relativePath), 0, -1) as $segment) {
            $cursor .= DIRECTORY_SEPARATOR . $segment;
            if (is_link($cursor)) {
                throw new \RuntimeException('Symlink path is not allowed during update.');
            }
        }
    }

    private function atomicWrite(string $target, string $payload, string $suffixPrefix): void
    {
        $directory = dirname($target);
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException('Update target directory cannot be created.');
        }

        $temporary = $target . $suffixPrefix . bin2hex(random_bytes(5));
        if (file_put_contents($temporary, $payload, LOCK_EX) === false) {
            throw new \RuntimeException('Update target file cannot be written.');
        }

        if (!rename($temporary, $target)) {
            @unlink($temporary);
            throw new \RuntimeException('Update target file cannot be finalized.');
        }
    }

    private function ensureStagingDirectory(): void
    {
        if (
            !is_dir($this->stagingDirectory)
            && !mkdir($this->stagingDirectory, 0770, true)
            && !is_dir($this->stagingDirectory)
        ) {
            throw new \RuntimeException('Update staging directory cannot be created.');
        }
    }

    private function currentVersion(): string
    {
        $version = trim((string) @file_get_contents($this->basePath . '/VERSION'));
        if (preg_match('/^\d+\.\d+\.\d+$/', $version) !== 1) {
            throw new \RuntimeException('Installed VERSION is invalid.');
        }

        return $version;
    }

    /**
     * @template T
     * @param callable(): T $callback
     * @return T
     */
    private function withUpdateLock(callable $callback): mixed
    {
        $this->ensureStagingDirectory();
        $lockPath = rtrim($this->stagingDirectory, DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR . 'update.lock';
        $handle = fopen($lockPath, 'c+');
        if (!is_resource($handle)) {
            throw new \RuntimeException('Update lock cannot be opened.');
        }

        try {
            if (!flock($handle, LOCK_EX | LOCK_NB)) {
                throw new \RuntimeException('Another update operation is already running.');
            }
            return $callback();
        } finally {
            @flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    private function removeTree(string $path): void
    {
        if (!is_dir($path)) {
            @unlink($path);
            return;
        }

        foreach (scandir($path) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $target = $path . DIRECTORY_SEPARATOR . $entry;
            is_dir($target) && !is_link($target)
                ? $this->removeTree($target)
                : @unlink($target);
        }
        @rmdir($path);
    }
}
