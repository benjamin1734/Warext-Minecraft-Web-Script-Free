<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\View\Theme;

final class ThemeViewResolver
{
    public function __construct(
        private readonly ThemeRegistry $registry,
        private readonly string $coreViewsPath
    ) {
    }

    public function resolve(string $view, ?string $themeKey): string
    {
        $core = $this->coreFile($view);
        if ($themeKey === null || !$this->themeOverrideAllowed($view)) {
            return $core;
        }

        $manifest = $this->registry->get($themeKey);
        if ($manifest === null) {
            return $core;
        }

        $relative = $manifest->viewOverrides[$view]
            ?? 'views/' . str_replace('.', '/', $view) . '.php';

        $candidate = $this->safeThemeFile($manifest, $relative);
        return $candidate ?? $core;
    }

    private function coreFile(string $view): string
    {
        if (preg_match('/^[a-z][a-z0-9_.-]{0,159}$/', $view) !== 1) {
            throw new \RuntimeException('View name is invalid.');
        }

        $file = rtrim($this->coreViewsPath, '/\\') . '/' . str_replace('.', '/', $view) . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("View not found: {$view}");
        }
        return $file;
    }

    private function themeOverrideAllowed(string $view): bool
    {
        return $view !== 'layouts.admin' && !str_starts_with($view, 'admin.');
    }

    private function safeThemeFile(ThemeManifest $manifest, string $relative): ?string
    {
        $relative = str_replace('\\', '/', trim($relative));
        if (!str_starts_with($relative, 'views/') || !str_ends_with($relative, '.php')) {
            return null;
        }

        foreach (explode('/', $relative) as $part) {
            if ($part === '' || $part === '.' || $part === '..') {
                return null;
            }
        }

        $candidate = $manifest->directory . '/' . $relative;
        if (!is_file($candidate) || is_link($candidate)) {
            return null;
        }

        $real = realpath($candidate);
        $viewsRoot = realpath($manifest->directory . '/views');
        if ($real === false || $viewsRoot === false || !str_starts_with($real, $viewsRoot . DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $real;
    }
}
