<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\View\Theme;

final class ThemeRegistry
{
    /** @var array<string,ThemeManifest>|null */
    private ?array $cache = null;

    /** @var array<string,string> */
    private array $errors = [];

    public function __construct(
        private readonly string $themesPath,
        private readonly string $coreVersion
    ) {
    }

    /** @return array<string,ThemeManifest> */
    public function all(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }

        $themes = [];
        $this->errors = [];
        if (!is_dir($this->themesPath)) {
            return $this->cache = [];
        }

        $entries = scandir($this->themesPath) ?: [];
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $directory = rtrim($this->themesPath, '/\\') . '/' . $entry;
            if (!is_dir($directory)) {
                continue;
            }

            try {
                $manifest = ThemeManifest::load($directory, $this->coreVersion);
                $themes[$manifest->key] = $manifest;
            } catch (\InvalidArgumentException $exception) {
                $this->errors[$entry] = $exception->getMessage();
            }
        }

        ksort($themes);
        return $this->cache = $themes;
    }

    public function get(string $key): ?ThemeManifest
    {
        return $this->all()[$key] ?? null;
    }

    public function has(string $key): bool
    {
        return $this->get($key) !== null;
    }

    /** @return array<string,string> */
    public function diagnostics(): array
    {
        $this->all();
        return $this->errors;
    }

    public function invalidate(): void
    {
        $this->cache = null;
        $this->errors = [];
    }

    public function coreVersion(): string
    {
        return $this->coreVersion;
    }
}
