<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Theme;

use Warext\MinecraftWeb\View\Theme\ThemeManifest;
use Warext\MinecraftWeb\View\Theme\ThemeRegistry;
use Warext\MinecraftWeb\View\Theme\ThemeSettingsSchema;

final class ThemePackageValidator
{
    private const MAX_PACKAGE_BYTES = 26214400;
    private const MAX_ENTRIES = 750;
    private const MAX_TOTAL_UNCOMPRESSED = 104857600;
    private const MAX_ENTRY_UNCOMPRESSED = 10485760;
    private const MAX_ENTRY_RATIO = 100.0;
    private const MAX_TOTAL_RATIO = 60.0;

    /** @var list<string> */
    private const ZIP_MIME = [
        'application/zip',
        'application/x-zip',
        'application/x-zip-compressed',
        'application/octet-stream',
    ];

    /** @var list<string> */
    private const ASSET_EXTENSIONS = [
        'css', 'js', 'png', 'jpg', 'jpeg', 'webp', 'svg', 'avif', 'gif',
        'woff2', 'woff', 'ttf', 'otf',
    ];

    /** @var list<string> */
    private const ROOT_DOCS = [
        'README.md', 'LICENSE', 'LICENSE.md',
    ];

    public function __construct(
        private readonly string $stagingDirectory,
        private readonly ThemeRegistry $registry
    ) {
    }

    /**
     * @param array<string,mixed> $upload
     * @return array{
     *   stage_root:string,theme_path:string,package_path:string,package_name:string,
     *   package_sha256:string,manifest:ThemeManifest,checksums:array<string,string>,
     *   trusted_php:bool
     * }
     */
    public function stage(array $upload): array
    {
        $error = isset($upload['error']) && is_numeric($upload['error'])
            ? (int) $upload['error']
            : UPLOAD_ERR_NO_FILE;
        if ($error !== UPLOAD_ERR_OK) {
            throw new \InvalidArgumentException('Theme ZIP upload failed.');
        }

        $temporaryPath = isset($upload['tmp_name']) && is_string($upload['tmp_name'])
            ? $upload['tmp_name']
            : '';
        $originalName = isset($upload['name']) && is_string($upload['name'])
            ? basename($upload['name'])
            : 'theme.zip';
        $size = isset($upload['size']) && is_numeric($upload['size'])
            ? (int) $upload['size']
            : (is_file($temporaryPath) ? (int) filesize($temporaryPath) : 0);

        if (
            !is_file($temporaryPath)
            || $size < 1
            || $size > self::MAX_PACKAGE_BYTES
            || !str_ends_with(strtolower($originalName), '.zip')
        ) {
            throw new \InvalidArgumentException('Theme package must be a ZIP up to 25 MB.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($temporaryPath);
        if (
            !is_string($mime)
            || !in_array(strtolower($mime), self::ZIP_MIME, true)
            || !$this->hasZipSignature($temporaryPath)
        ) {
            throw new \InvalidArgumentException('Theme package MIME/signature is not an accepted ZIP type.');
        }

        $this->ensureDirectory($this->stagingDirectory, 0770);
        $stageRoot = rtrim($this->stagingDirectory, DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR . strtoupper(substr(bin2hex(random_bytes(16)), 0, 26));
        $this->ensureDirectory($stageRoot, 0770);
        $packagePath = $stageRoot . DIRECTORY_SEPARATOR . 'package.zip';

        $moved = is_uploaded_file($temporaryPath)
            ? move_uploaded_file($temporaryPath, $packagePath)
            : (PHP_SAPI === 'cli' ? copy($temporaryPath, $packagePath) : false);

        if (!$moved || !is_file($packagePath)) {
            $this->removeTree($stageRoot);
            throw new \RuntimeException('Theme package could not be moved into staging.');
        }
        @chmod($packagePath, 0640);

        try {
            $zip = new \ZipArchive();
            if ($zip->open($packagePath) !== true) {
                throw new \InvalidArgumentException('Theme ZIP cannot be opened.');
            }

            try {
                if ($zip->numFiles < 1 || $zip->numFiles > self::MAX_ENTRIES) {
                    throw new \InvalidArgumentException('Theme ZIP entry count exceeds the safe limit.');
                }

                $rawManifest = $zip->getFromName('theme.json');
                if (!is_string($rawManifest)) {
                    throw new \InvalidArgumentException('Theme manifest theme.json must exist at ZIP root.');
                }

                try {
                    $manifestInput = json_decode($rawManifest, true, 64, JSON_THROW_ON_ERROR);
                } catch (\JsonException) {
                    throw new \InvalidArgumentException('Theme manifest JSON is invalid.');
                }
                if (!is_array($manifestInput)) {
                    throw new \InvalidArgumentException('Theme manifest must be an object.');
                }

                $key = trim((string) ($manifestInput['key'] ?? ''));
                if (preg_match('/^[a-z][a-z0-9-]{1,63}$/', $key) !== 1) {
                    throw new \InvalidArgumentException('Theme key is invalid.');
                }

                $settingsPath = $this->safeRelativePath(
                    is_string($manifestInput['settings_schema'] ?? null)
                        ? (string) $manifestInput['settings_schema']
                        : ''
                );
                $previewPath = $this->safeRelativePath(
                    is_string($manifestInput['preview'] ?? null)
                        ? (string) $manifestInput['preview']
                        : ''
                );

                if (strtolower(pathinfo($settingsPath, PATHINFO_EXTENSION)) !== 'json') {
                    throw new \InvalidArgumentException('Theme settings schema must be a JSON file.');
                }
                if (!in_array(
                    strtolower(pathinfo($previewPath, PATHINFO_EXTENSION)),
                    ['png', 'jpg', 'jpeg', 'webp', 'svg', 'avif', 'gif'],
                    true
                )) {
                    throw new \InvalidArgumentException('Theme preview must use a safe image format.');
                }

                $entries = [];
                $seenPaths = [];
                $totalUncompressed = 0;
                $totalCompressed = 0;
                $trustedPhp = false;

                for ($index = 0; $index < $zip->numFiles; $index++) {
                    $stat = $zip->statIndex($index);
                    if ($stat === false) {
                        throw new \InvalidArgumentException('Theme ZIP contains an unreadable entry.');
                    }

                    $rawName = $stat['name'];
                    $isDirectory = str_ends_with(str_replace('\\', '/', $rawName), '/');
                    $normalized = $this->safeRelativePath($rawName, $isDirectory);
                    $collisionKey = strtolower($normalized);
                    if (isset($seenPaths[$collisionKey])) {
                        throw new \InvalidArgumentException('Theme ZIP contains duplicate or case-colliding paths.');
                    }
                    $seenPaths[$collisionKey] = true;
                    $this->rejectSymlink($zip, $index);

                    $uncompressed = $stat['size'];
                    $compressed = $stat['comp_size'];
                    if ($uncompressed < 0 || $compressed < 0) {
                        throw new \InvalidArgumentException('Theme ZIP entry size is invalid.');
                    }
                    if (!$isDirectory && $uncompressed > self::MAX_ENTRY_UNCOMPRESSED) {
                        throw new \InvalidArgumentException('Theme ZIP contains an oversized entry.');
                    }
                    if (
                        !$isDirectory
                        && $uncompressed > 1048576
                        && ($uncompressed / max(1, $compressed)) > self::MAX_ENTRY_RATIO
                    ) {
                        throw new \InvalidArgumentException('Theme ZIP contains a suspicious compression ratio.');
                    }

                    $totalUncompressed += $uncompressed;
                    $totalCompressed += $compressed;
                    if ($totalUncompressed > self::MAX_TOTAL_UNCOMPRESSED) {
                        throw new \InvalidArgumentException('Theme ZIP uncompressed size exceeds the safe limit.');
                    }

                    if (!$isDirectory) {
                        $this->validatePackagePath($normalized, $settingsPath, $previewPath);
                        if (str_starts_with($normalized, 'views/')) {
                            $trustedPhp = true;
                        }
                    }

                    $entries[] = [
                        'index' => $index,
                        'path' => $normalized,
                        'directory' => $isDirectory,
                    ];
                }

                if (
                    $totalUncompressed > 1048576
                    && ($totalUncompressed / max(1, $totalCompressed)) > self::MAX_TOTAL_RATIO
                ) {
                    throw new \InvalidArgumentException('Theme ZIP looks like a compression bomb.');
                }

                $filePaths = array_column(
                    array_values(array_filter($entries, static fn(array $entry): bool => !$entry['directory'])),
                    'path'
                );
                if (!in_array($settingsPath, $filePaths, true)) {
                    throw new \InvalidArgumentException('Theme settings schema declared by the manifest is missing.');
                }
                if (!in_array($previewPath, $filePaths, true)) {
                    throw new \InvalidArgumentException('Theme preview asset declared by the manifest is missing.');
                }

                $themePath = $stageRoot . DIRECTORY_SEPARATOR . $key;
                $this->ensureDirectory($themePath, 0770);
                $checksums = [];

                foreach ($entries as $entry) {
                    $relative = (string) $entry['path'];
                    $target = $themePath . DIRECTORY_SEPARATOR
                        . str_replace('/', DIRECTORY_SEPARATOR, $relative);

                    if ((bool) $entry['directory']) {
                        $this->ensureDirectory($target, 0770);
                        continue;
                    }

                    $payload = $zip->getFromIndex((int) $entry['index']);
                    if (!is_string($payload)) {
                        throw new \InvalidArgumentException('Theme ZIP payload is unreadable: ' . $relative);
                    }

                    if (strtolower(pathinfo($relative, PATHINFO_EXTENSION)) === 'svg') {
                        ThemeSvgPolicy::assertSafe($payload);
                    }

                    $this->ensureDirectory(dirname($target), 0770);
                    $this->atomicWrite($target, $payload);
                    $checksums[$relative] = hash('sha256', $payload);
                }

                $manifest = ThemeManifest::load($themePath, $this->registry->coreVersion());
                if ($manifest->key !== $key) {
                    throw new \InvalidArgumentException('Theme manifest key changed during staging.');
                }
                ThemeSettingsSchema::load($manifest)->defaults();

                $this->verifyChecksums($themePath, $checksums);

                $checksumPath = $stageRoot . DIRECTORY_SEPARATOR . 'checksums.json';
                $checksumJson = json_encode(
                    $checksums,
                    JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES
                );
                if (file_put_contents($checksumPath, $checksumJson . PHP_EOL, LOCK_EX) === false) {
                    throw new \RuntimeException('Theme staging checksum file could not be written.');
                }

                return [
                    'stage_root' => $stageRoot,
                    'theme_path' => $themePath,
                    'package_path' => $packagePath,
                    'package_name' => $originalName,
                    'package_sha256' => (string) hash_file('sha256', $packagePath),
                    'manifest' => $manifest,
                    'checksums' => $checksums,
                    'trusted_php' => $trustedPhp,
                ];
            } finally {
                $zip->close();
            }
        } catch (\Throwable $exception) {
            $this->removeTree($stageRoot);
            throw $exception;
        }
    }

    /** @param array<string,string> $checksums */
    public function verifyChecksums(string $themePath, array $checksums): void
    {
        $root = realpath($themePath);
        if ($root === false || !is_dir($root)) {
            throw new \RuntimeException('Theme staging directory is unavailable.');
        }

        foreach ($checksums as $relative => $expected) {
            $safe = $this->safeRelativePath($relative);
            $candidate = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $safe);
            $real = is_file($candidate) && !is_link($candidate) ? realpath($candidate) : false;
            if ($real === false || !str_starts_with($real, $root . DIRECTORY_SEPARATOR)) {
                throw new \RuntimeException('Theme staged file escaped its root.');
            }
            $actual = hash_file('sha256', $real);
            if (!is_string($actual) || !hash_equals($expected, $actual)) {
                throw new \RuntimeException('Theme staging checksum mismatch: ' . $relative);
            }
        }
    }

    public function cleanup(string $stageRoot): void
    {
        $root = realpath($this->stagingDirectory);
        $candidate = realpath($stageRoot);
        if (
            $root !== false
            && $candidate !== false
            && str_starts_with($candidate, $root . DIRECTORY_SEPARATOR)
        ) {
            $this->removeTree($candidate);
        }
    }

    private function validatePackagePath(
        string $path,
        string $settingsPath,
        string $previewPath
    ): void {
        if ($path === 'theme.json') {
            return;
        }
        if ($path === $settingsPath) {
            if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'json') {
                throw new \InvalidArgumentException('Theme settings schema must be JSON.');
            }
            return;
        }
        if ($path === $previewPath) {
            if (!in_array(
                strtolower(pathinfo($path, PATHINFO_EXTENSION)),
                ['png', 'jpg', 'jpeg', 'webp', 'svg', 'avif', 'gif'],
                true
            )) {
                throw new \InvalidArgumentException('Theme preview file type is not allowed.');
            }
            return;
        }
        if (in_array($path, self::ROOT_DOCS, true)) {
            return;
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (str_starts_with($path, 'assets/')) {
            if (!in_array($extension, self::ASSET_EXTENSIONS, true)) {
                throw new \InvalidArgumentException('Theme public asset type is not allowed: ' . $path);
            }
            return;
        }

        if (str_starts_with($path, 'views/')) {
            if ($extension !== 'php') {
                throw new \InvalidArgumentException('Theme view directory may contain PHP view files only.');
            }
            return;
        }

        throw new \InvalidArgumentException(
            'Theme ZIP contains an unexpected root/path. Packages must not use a nested wrapper directory.'
        );
    }

    private function safeRelativePath(string $path, bool $directory = false): string
    {
        $path = str_replace('\\', '/', trim($path));
        if ($directory) {
            $path = rtrim($path, '/');
        }

        if (
            $path === ''
            || str_contains($path, "\0")
            || str_starts_with($path, '/')
            || preg_match('/^[A-Za-z]:\//', $path) === 1
        ) {
            throw new \InvalidArgumentException('Theme ZIP path is unsafe.');
        }

        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                throw new \InvalidArgumentException('Theme ZIP traversal path is not allowed.');
            }
        }

        return $path;
    }

    private function hasZipSignature(string $path): bool
    {
        $handle = @fopen($path, 'rb');
        if (!is_resource($handle)) {
            return false;
        }
        try {
            $signature = fread($handle, 4);
        } finally {
            fclose($handle);
        }

        return is_string($signature) && in_array(
            $signature,
            ["PK\x03\x04", "PK\x05\x06", "PK\x07\x08"],
            true
        );
    }

    private function rejectSymlink(\ZipArchive $zip, int $index): void
    {
        $opsys = 0;
        $attributes = 0;
        if ($zip->getExternalAttributesIndex($index, $opsys, $attributes)) {
            $type = ($attributes >> 16) & 0170000;
            if ($type === 0120000) {
                throw new \InvalidArgumentException('Theme ZIP symlink entries are forbidden.');
            }
        }
    }

    private function atomicWrite(string $target, string $payload): void
    {
        $temporary = $target . '.warext-theme-stage-' . bin2hex(random_bytes(5));
        if (file_put_contents($temporary, $payload, LOCK_EX) === false) {
            throw new \RuntimeException('Theme staged file could not be written.');
        }
        @chmod($temporary, 0640);
        if (!rename($temporary, $target)) {
            @unlink($temporary);
            throw new \RuntimeException('Theme staged file could not be finalized.');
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
}
