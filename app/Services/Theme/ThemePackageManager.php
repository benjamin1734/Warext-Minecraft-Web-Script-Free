<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Theme;

use Warext\MinecraftWeb\Repositories\SettingsRepository;
use Warext\MinecraftWeb\Repositories\ThemeHistoryRepository;
use Warext\MinecraftWeb\View\Theme\ThemeManifest;
use Warext\MinecraftWeb\View\Theme\ThemeRegistry;
use Warext\MinecraftWeb\View\Theme\ThemeResolver;

final class ThemePackageManager
{
    public function __construct(
        private readonly \PDO $pdo,
        private readonly string $basePath,
        private readonly string $stagingDirectory,
        private readonly string $backupDirectory,
        private readonly SettingsRepository $settings,
        private readonly ThemeRegistry $registry,
        private readonly ThemeResolver $resolver,
        private readonly ThemePackageValidator $validator,
        private readonly ThemeHistoryRepository $history
    ) {
    }

    /**
     * @param array<string,mixed> $upload
     * @return array<string,mixed>
     */
    public function install(array $upload, int $actorUserId): array
    {
        return $this->withLock(function () use ($upload, $actorUserId): array {
            $stage = $this->validator->stage($upload);
            $manifest = $stage['manifest'];
            $key = $manifest->key;
            $target = $this->themeTarget($key);
            if ($this->themeRow($key) !== null || is_dir($target) || is_file($target)) {
                $this->validator->cleanup((string) $stage['stage_root']);
                throw new \InvalidArgumentException(
                    'Theme already exists. Use the explicit update action instead of overwriting it.'
                );
            }

            $publicId = $this->publicId();
            $historyId = $this->history->begin(
                $publicId,
                $key,
                'install',
                null,
                $manifest->version,
                (string) $stage['package_name'],
                (string) $stage['package_sha256'],
                $manifest->toArray(),
                $stage['checksums'],
                (bool) $stage['trusted_php'],
                $actorUserId
            );

            $installed = false;
            try {
                $this->validator->verifyChecksums(
                    (string) $stage['theme_path'],
                    $stage['checksums']
                );

                $this->ensureDirectory(dirname($target), 0775);
                if (!rename((string) $stage['theme_path'], $target)) {
                    throw new \RuntimeException('Theme could not be atomically installed.');
                }
                $installed = true;

                $installedManifest = ThemeManifest::load($target, $this->registry->coreVersion());
                if ($installedManifest->key !== $key) {
                    throw new \RuntimeException('Installed theme failed manifest revalidation.');
                }

                $this->pdo->beginTransaction();
                try {
                    $statement = $this->pdo->prepare(
                        'INSERT INTO themes (
                            theme_key, name, description, is_system,
                            engine_schema_version, package_version, package_path,
                            manifest_hash, available_update_json
                         ) VALUES (?, ?, ?, 0, 2, ?, ?, ?, NULL)'
                    );
                    $statement->execute([
                        $key,
                        $installedManifest->name,
                        mb_substr($installedManifest->description, 0, 255),
                        $installedManifest->version,
                        'themes/' . $key,
                        (string) hash_file('sha256', $target . '/theme.json'),
                    ]);
                    $this->pdo->commit();
                } catch (\Throwable $exception) {
                    if ($this->pdo->inTransaction()) {
                        $this->pdo->rollBack();
                    }
                    throw $exception;
                }

                $this->resolver->invalidate();
                $this->history->complete($historyId);

                return $this->result($historyId, $installedManifest, (bool) $stage['trusted_php']);
            } catch (\Throwable $exception) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                if ($installed && is_dir($target)) {
                    $this->removeTree($target);
                }
                $this->history->fail($historyId, $exception->getMessage());
                $this->resolver->invalidate();
                throw $exception;
            } finally {
                $this->validator->cleanup((string) $stage['stage_root']);
            }
        });
    }

    /**
     * @param array<string,mixed> $upload
     * @return array<string,mixed>
     */
    public function update(string $themeKey, array $upload, int $actorUserId): array
    {
        return $this->withLock(function () use ($themeKey, $upload, $actorUserId): array {
            $row = $this->requireTheme($themeKey);
            if ((int) $row['is_system'] === 1) {
                throw new \InvalidArgumentException('System themes are updated only with Warext core releases.');
            }

            $target = $this->themeTarget($themeKey);
            if (!is_dir($target)) {
                throw new \RuntimeException('Installed theme directory is missing.');
            }

            $currentManifest = ThemeManifest::load($target, $this->registry->coreVersion());
            $stage = $this->validator->stage($upload);
            $manifest = $stage['manifest'];

            if ($manifest->key !== $themeKey) {
                $this->validator->cleanup((string) $stage['stage_root']);
                throw new \InvalidArgumentException('Update package key does not match the installed theme.');
            }
            if (version_compare($manifest->version, $currentManifest->version, '<=')) {
                $this->validator->cleanup((string) $stage['stage_root']);
                throw new \InvalidArgumentException('Theme update version must be newer than the installed version.');
            }

            $publicId = $this->publicId();
            $historyId = $this->history->begin(
                $publicId,
                $themeKey,
                'update',
                $currentManifest->version,
                $manifest->version,
                (string) $stage['package_name'],
                (string) $stage['package_sha256'],
                $manifest->toArray(),
                $stage['checksums'],
                (bool) $stage['trusted_php'],
                $actorUserId
            );

            $backupPath = rtrim($this->backupDirectory, DIRECTORY_SEPARATOR)
                . DIRECTORY_SEPARATOR . $publicId
                . DIRECTORY_SEPARATOR . $themeKey;
            $oldTemporary = $target . '.warext-old-' . bin2hex(random_bytes(5));
            $swapped = false;

            try {
                $this->validator->verifyChecksums((string) $stage['theme_path'], $stage['checksums']);
                $this->copyTree($target, $backupPath);

                if (!rename($target, $oldTemporary)) {
                    throw new \RuntimeException('Installed theme could not enter atomic update state.');
                }
                if (!rename((string) $stage['theme_path'], $target)) {
                    @rename($oldTemporary, $target);
                    throw new \RuntimeException('Theme update could not be atomically installed.');
                }
                $swapped = true;

                $installedManifest = ThemeManifest::load($target, $this->registry->coreVersion());
                $this->pdo->beginTransaction();
                try {
                    $statement = $this->pdo->prepare(
                        'UPDATE themes
                         SET name = ?, description = ?, engine_schema_version = 2,
                             package_version = ?, package_path = ?, manifest_hash = ?,
                             available_update_json = NULL, updated_at = UTC_TIMESTAMP()
                         WHERE theme_key = ? AND is_system = 0'
                    );
                    $statement->execute([
                        $installedManifest->name,
                        mb_substr($installedManifest->description, 0, 255),
                        $installedManifest->version,
                        'themes/' . $themeKey,
                        (string) hash_file('sha256', $target . '/theme.json'),
                        $themeKey,
                    ]);
                    if ($statement->rowCount() !== 1) {
                        throw new \RuntimeException('Theme update metadata could not be persisted.');
                    }
                    $this->pdo->commit();
                } catch (\Throwable $exception) {
                    if ($this->pdo->inTransaction()) {
                        $this->pdo->rollBack();
                    }
                    throw $exception;
                }

                $this->removeTree($oldTemporary);
                $this->resolver->invalidate();
                $this->history->complete($historyId, $backupPath);

                return $this->result($historyId, $installedManifest, (bool) $stage['trusted_php'])
                    + ['from_version' => $currentManifest->version];
            } catch (\Throwable $exception) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }

                if ($swapped) {
                    $this->removeTree($target);
                    @rename($oldTemporary, $target);
                } elseif (is_dir($oldTemporary)) {
                    @rename($oldTemporary, $target);
                }

                $this->history->fail($historyId, $exception->getMessage());
                $this->resolver->invalidate();
                throw $exception;
            } finally {
                if (is_dir($oldTemporary)) {
                    $this->removeTree($oldTemporary);
                }
                $this->validator->cleanup((string) $stage['stage_root']);
            }
        });
    }

    /** @return array<string,mixed> */
    public function rollback(int $sourceHistoryId, int $actorUserId): array
    {
        return $this->withLock(function () use ($sourceHistoryId, $actorUserId): array {
            $source = $this->history->find($sourceHistoryId);
            if (
                $source === null
                || (string) $source['action'] !== 'update'
                || (string) $source['status'] !== 'completed'
            ) {
                throw new \InvalidArgumentException('Only a completed theme update can be rolled back once.');
            }

            $themeKey = (string) $source['theme_key'];
            $row = $this->requireTheme($themeKey);
            if ((int) $row['is_system'] === 1) {
                throw new \InvalidArgumentException('System themes cannot be rolled back through package history.');
            }

            $expectedCurrent = (string) ($source['to_version'] ?? '');
            if ((string) ($row['package_version'] ?? '') !== $expectedCurrent) {
                throw new \RuntimeException('Installed theme version no longer matches the rollback source.');
            }

            $backupPath = $this->validatedBackupPath((string) ($source['backup_path'] ?? ''));
            $backupManifest = ThemeManifest::load($backupPath, $this->registry->coreVersion());
            if ($backupManifest->key !== $themeKey) {
                throw new \RuntimeException('Theme rollback snapshot key does not match.');
            }

            $stageRoot = rtrim($this->stagingDirectory, DIRECTORY_SEPARATOR)
                . DIRECTORY_SEPARATOR . $this->publicId();
            $stageTheme = $stageRoot . DIRECTORY_SEPARATOR . $themeKey;
            $this->copyTree($backupPath, $stageTheme);
            $checksums = $this->checksumsForDirectory($stageTheme);

            $rollbackPublicId = $this->publicId();
            $historyId = $this->history->begin(
                $rollbackPublicId,
                $themeKey,
                'rollback',
                $expectedCurrent,
                $backupManifest->version,
                'history-' . $sourceHistoryId,
                null,
                $backupManifest->toArray(),
                $checksums,
                $this->containsPhpViews($stageTheme),
                $actorUserId
            );

            $target = $this->themeTarget($themeKey);
            $oldTemporary = $target . '.warext-rollback-' . bin2hex(random_bytes(5));
            $swapped = false;

            try {
                if (!rename($target, $oldTemporary)) {
                    throw new \RuntimeException('Theme could not enter rollback state.');
                }
                if (!rename($stageTheme, $target)) {
                    @rename($oldTemporary, $target);
                    throw new \RuntimeException('Theme rollback snapshot could not be activated.');
                }
                $swapped = true;

                $restoredManifest = ThemeManifest::load($target, $this->registry->coreVersion());
                $this->pdo->beginTransaction();
                try {
                    $statement = $this->pdo->prepare(
                        'UPDATE themes
                         SET name = ?, description = ?, package_version = ?,
                             package_path = ?, manifest_hash = ?,
                             available_update_json = NULL, updated_at = UTC_TIMESTAMP()
                         WHERE theme_key = ? AND is_system = 0'
                    );
                    $statement->execute([
                        $restoredManifest->name,
                        mb_substr($restoredManifest->description, 0, 255),
                        $restoredManifest->version,
                        'themes/' . $themeKey,
                        (string) hash_file('sha256', $target . '/theme.json'),
                        $themeKey,
                    ]);
                    if ($statement->rowCount() !== 1) {
                        throw new \RuntimeException('Theme rollback metadata could not be persisted.');
                    }
                    $this->pdo->commit();
                } catch (\Throwable $exception) {
                    if ($this->pdo->inTransaction()) {
                        $this->pdo->rollBack();
                    }
                    throw $exception;
                }

                $this->removeTree($oldTemporary);
                $this->history->markRolledBack($sourceHistoryId);
                $this->history->complete($historyId);
                $this->resolver->invalidate();

                return $this->result(
                    $historyId,
                    $restoredManifest,
                    $this->containsPhpViews($target)
                ) + ['rolled_back_history_id' => $sourceHistoryId];
            } catch (\Throwable $exception) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                if ($swapped) {
                    if (is_dir($target)) {
                        $this->removeTree($target);
                    }
                    @rename($oldTemporary, $target);
                } elseif (is_dir($oldTemporary) && !is_dir($target)) {
                    @rename($oldTemporary, $target);
                }
                $this->history->fail($historyId, $exception->getMessage());
                $this->resolver->invalidate();
                throw $exception;
            } finally {
                if (is_dir($oldTemporary)) {
                    $this->removeTree($oldTemporary);
                }
                $this->removeTree($stageRoot);
            }
        });
    }

    /** @return array<string,mixed> */
    public function delete(string $themeKey, int $actorUserId): array
    {
        return $this->withLock(function () use ($themeKey, $actorUserId): array {
            $row = $this->requireTheme($themeKey);
            if ((int) $row['is_system'] === 1) {
                throw new \InvalidArgumentException('System themes cannot be deleted.');
            }

            $active = $this->settings->get('appearance', 'theme', 'dark') ?? 'dark';
            if ($active === $themeKey) {
                throw new \InvalidArgumentException('Active theme cannot be deleted. Activate another theme first.');
            }

            $target = $this->themeTarget($themeKey);
            $manifest = null;
            if (is_dir($target)) {
                try {
                    $manifest = ThemeManifest::load($target, $this->registry->coreVersion());
                } catch (\InvalidArgumentException) {
                    // Broken third-party themes must still remain uninstallable.
                }
            }

            $publicId = $this->publicId();
            $historyId = $this->history->begin(
                $publicId,
                $themeKey,
                'delete',
                (string) ($row['package_version'] ?? ''),
                null,
                null,
                null,
                $manifest?->toArray() ?? [
                    'key' => $themeKey,
                    'name' => (string) $row['name'],
                    'version' => (string) ($row['package_version'] ?? ''),
                ],
                is_dir($target) ? $this->checksumsForDirectory($target) : [],
                is_dir($target) && $this->containsPhpViews($target),
                $actorUserId
            );

            $backupPath = rtrim($this->backupDirectory, DIRECTORY_SEPARATOR)
                . DIRECTORY_SEPARATOR . $publicId
                . DIRECTORY_SEPARATOR . 'deleted-' . $themeKey;
            $moved = false;

            try {
                if (is_dir($target)) {
                    $this->ensureDirectory(dirname($backupPath), 0770);
                    if (!rename($target, $backupPath)) {
                        throw new \RuntimeException('Theme could not be moved to uninstall history.');
                    }
                    $moved = true;
                }

                $this->pdo->beginTransaction();
                try {
                    $statement = $this->pdo->prepare(
                        'DELETE FROM themes WHERE theme_key = ? AND is_system = 0'
                    );
                    $statement->execute([$themeKey]);
                    if ($statement->rowCount() !== 1) {
                        throw new \RuntimeException('Theme database record could not be deleted.');
                    }
                    $this->pdo->commit();
                } catch (\Throwable $exception) {
                    if ($this->pdo->inTransaction()) {
                        $this->pdo->rollBack();
                    }
                    throw $exception;
                }

                $this->history->complete($historyId, $moved ? $backupPath : null);
                $this->resolver->invalidate();

                return [
                    'history_id' => $historyId,
                    'key' => $themeKey,
                    'from_version' => (string) ($row['package_version'] ?? ''),
                ];
            } catch (\Throwable $exception) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                if ($moved && is_dir($backupPath) && !is_dir($target)) {
                    @rename($backupPath, $target);
                }
                $this->history->fail($historyId, $exception->getMessage());
                $this->resolver->invalidate();
                throw $exception;
            }
        });
    }

    /** @return list<array<string,mixed>> */
    public function history(int $limit = 100): array
    {
        return $this->history->recent($limit);
    }

    /** @return array<string,mixed> */
    private function result(int $historyId, ThemeManifest $manifest, bool $trustedPhp): array
    {
        return [
            'history_id' => $historyId,
            'key' => $manifest->key,
            'name' => $manifest->name,
            'version' => $manifest->version,
            'trusted_php' => $trustedPhp,
        ];
    }

    /** @return array<string,mixed> */
    private function requireTheme(string $key): array
    {
        if (preg_match('/^[a-z][a-z0-9-]{1,63}$/', $key) !== 1) {
            throw new \InvalidArgumentException('Theme key is invalid.');
        }
        $row = $this->themeRow($key);
        if ($row === null) {
            throw new \InvalidArgumentException('Theme was not found.');
        }
        return $row;
    }

    /** @return array<string,mixed>|null */
    private function themeRow(string $key): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, theme_key, name, description, is_system,
                    package_version, package_path, manifest_hash,
                    available_update_json
             FROM themes WHERE theme_key = ? LIMIT 1'
        );
        $statement->execute([$key]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    private function themeTarget(string $key): string
    {
        return rtrim($this->basePath, DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR . 'themes'
            . DIRECTORY_SEPARATOR . $key;
    }

    private function validatedBackupPath(string $path): string
    {
        $root = realpath($this->backupDirectory);
        $real = realpath($path);
        if (
            $root === false
            || $real === false
            || !is_dir($real)
            || !str_starts_with($real, $root . DIRECTORY_SEPARATOR)
        ) {
            throw new \RuntimeException('Theme rollback snapshot is unavailable or unsafe.');
        }
        return $real;
    }

    /** @return array<string,string> */
    private function checksumsForDirectory(string $root): array
    {
        $realRoot = realpath($root);
        if ($realRoot === false || !is_dir($realRoot)) {
            return [];
        }

        $checksums = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($realRoot, \FilesystemIterator::SKIP_DOTS)
        );
        foreach ($iterator as $file) {
            if (!$file instanceof \SplFileInfo || !$file->isFile() || $file->isLink()) {
                continue;
            }
            $path = $file->getRealPath();
            if (!is_string($path)) {
                continue;
            }
            $relative = str_replace('\\', '/', substr($path, strlen($realRoot) + 1));
            $checksums[$relative] = (string) hash_file('sha256', $path);
        }
        ksort($checksums);

        return $checksums;
    }

    private function containsPhpViews(string $root): bool
    {
        $views = rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'views';
        if (!is_dir($views)) {
            return false;
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($views, \FilesystemIterator::SKIP_DOTS)
        );
        foreach ($iterator as $file) {
            if ($file instanceof \SplFileInfo
                && $file->isFile()
                && !$file->isLink()
                && strtolower($file->getExtension()) === 'php') {
                return true;
            }
        }

        return false;
    }

    private function copyTree(string $source, string $destination): void
    {
        $realSource = realpath($source);
        if ($realSource === false || !is_dir($realSource)) {
            throw new \RuntimeException('Theme snapshot source is unavailable.');
        }

        $this->ensureDirectory($destination, 0770);
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($realSource, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $item) {
            if (!$item instanceof \SplFileInfo) {
                continue;
            }
            if ($item->isLink()) {
                throw new \RuntimeException('Theme snapshots cannot contain symlinks.');
            }

            $path = $item->getPathname();
            $relative = substr($path, strlen($realSource) + 1);
            $target = $destination . DIRECTORY_SEPARATOR . $relative;

            if ($item->isDir()) {
                $this->ensureDirectory($target, 0770);
                continue;
            }

            $this->ensureDirectory(dirname($target), 0770);
            if (!copy($path, $target)) {
                throw new \RuntimeException('Theme snapshot file could not be copied.');
            }
            @chmod($target, 0640);
        }
    }

    private function withLock(callable $callback): mixed
    {
        $this->ensureDirectory($this->stagingDirectory, 0770);
        $lockPath = rtrim($this->stagingDirectory, DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR . 'theme-packages.lock';
        $handle = fopen($lockPath, 'c+');
        if (!is_resource($handle)) {
            throw new \RuntimeException('Theme package lock cannot be opened.');
        }

        try {
            if (!flock($handle, LOCK_EX | LOCK_NB)) {
                throw new \RuntimeException('Another theme package operation is already running.');
            }
            return $callback();
        } finally {
            @flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    private function ensureDirectory(string $path, int $mode): void
    {
        if (!is_dir($path) && !mkdir($path, $mode, true) && !is_dir($path)) {
            throw new \RuntimeException('Theme package directory could not be created.');
        }
    }

    private function removeTree(string $path): void
    {
        if (!is_dir($path) || is_link($path)) {
            @unlink($path);
            return;
        }

        foreach (scandir($path) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $target = $path . DIRECTORY_SEPARATOR . $entry;
            if (is_dir($target) && !is_link($target)) {
                $this->removeTree($target);
            } else {
                @unlink($target);
            }
        }
        @rmdir($path);
    }

    private function publicId(): string
    {
        return strtoupper(substr(bin2hex(random_bytes(16)), 0, 26));
    }
}
