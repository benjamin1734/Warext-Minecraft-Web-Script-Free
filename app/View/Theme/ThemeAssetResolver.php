<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\View\Theme;

final class ThemeAssetResolver
{
    public function __construct(private readonly ThemeRegistry $registry)
    {
    }

    /** @return list<string> */
    public function urls(ThemeManifest $manifest, string $group): array
    {
        $urls = [];
        foreach ($manifest->assetGroup($group) as $asset) {
            $url = $this->url($manifest->key, $asset);
            if ($url !== null) {
                $urls[] = $url;
            }
        }
        return $urls;
    }

    public function url(string $themeKey, string $asset): ?string
    {
        $manifest = $this->registry->get($themeKey);
        if ($manifest === null) {
            return null;
        }

        $asset = str_replace('\\', '/', trim($asset));
        if (!str_starts_with($asset, 'assets/')) {
            return null;
        }
        foreach (explode('/', $asset) as $part) {
            if ($part === '' || $part === '.' || $part === '..') {
                return null;
            }
        }

        $file = $manifest->directory . '/' . $asset;
        if (!is_file($file) || is_link($file)) {
            return null;
        }

        $real = realpath($file);
        $assetRoot = realpath($manifest->directory . '/assets');
        if ($real === false || $assetRoot === false || !str_starts_with($real, $assetRoot . DIRECTORY_SEPARATOR)) {
            return null;
        }

        $fingerprint = substr((string) hash_file('sha256', $real), 0, 12);
        return '/theme-asset?theme=' . rawurlencode($themeKey)
            . '&asset=' . rawurlencode($asset)
            . '&v=' . rawurlencode($manifest->version . '-' . $fingerprint);
    }

    public function settingUrl(string $themeKey, string $value, string $fallback): string
    {
        if (!str_starts_with($value, 'theme://assets/')) {
            return $value;
        }

        return $this->url($themeKey, substr($value, strlen('theme://'))) ?? $fallback;
    }

    public function file(string $themeKey, string $asset): ?string
    {
        $manifest = $this->registry->get($themeKey);
        if ($manifest === null) {
            return null;
        }

        $asset = str_replace('\\', '/', trim($asset));
        if (!str_starts_with($asset, 'assets/')) {
            return null;
        }
        foreach (explode('/', $asset) as $part) {
            if ($part === '' || $part === '.' || $part === '..') {
                return null;
            }
        }

        $file = $manifest->directory . '/' . $asset;
        $real = is_file($file) && !is_link($file) ? realpath($file) : false;
        $assetRoot = realpath($manifest->directory . '/assets');

        if ($real === false || $assetRoot === false || !str_starts_with($real, $assetRoot . DIRECTORY_SEPARATOR)) {
            return null;
        }
        return $real;
    }
}
