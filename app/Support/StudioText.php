<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Support;

use Warext\MinecraftWeb\View\Theme\ThemeSdk;

final class StudioText
{
    public static function text(array $theme, string $key, string $fallback = ''): string
    {
        $value = $theme['studio_settings'][$key] ?? null;
        $resolved = is_string($value) && trim($value) !== '' ? trim($value) : $fallback;
        if ($resolved !== '' && str_contains($resolved, '%')) {
            return ThemeSdk::replacePlainTokens($resolved, $theme);
        }
        return $resolved;
    }

    public static function enabled(array $theme, string $key, bool $fallback = true): bool
    {
        $value = $theme['studio_settings'][$key] ?? null;
        if ($value === null || $value === '') {
            return $fallback;
        }
        return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $fallback;
    }
}
