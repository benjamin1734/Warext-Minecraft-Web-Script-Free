<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\View\Theme;

/**
 * Stable, un-obfuscated helper contract for custom and Free/Pro Warext themes.
 */
final class ThemeSdk
{
    private const DEFAULT_LOGO = '/assets/brand/warext-server-logo-v1.png';

    public static function setting(array $theme, string $key, string $default = ''): string
    {
        $source = isset($theme['theme']) && is_array($theme['theme']) ? $theme['theme'] : $theme;
        $settings = is_array($source['studio_settings'] ?? null) ? $source['studio_settings'] : [];
        $val = $settings[$key] ?? null;
        return is_scalar($val) && trim((string) $val) !== '' ? (string) $val : $default;
    }

    public static function enabled(array $theme, string $key, bool $default = true): bool
    {
        $source = isset($theme['theme']) && is_array($theme['theme']) ? $theme['theme'] : $theme;
        $settings = is_array($source['studio_settings'] ?? null) ? $source['studio_settings'] : [];
        if (!array_key_exists($key, $settings)) {
            return $default;
        }
        $val = $settings[$key];
        if (is_bool($val)) {
            return $val;
        }
        return in_array(strtolower(trim((string) $val)), ['1', 'true', 'yes', 'on'], true);
    }

    public static function logoUrl(array $contextOrTheme, string $variant = 'auto', string $fallback = self::DEFAULT_LOGO): string
    {
        $tokens = self::tokens($contextOrTheme);
        $picked = match ($variant) {
            'light' => $tokens['%logo_light%'] ?? '',
            'dark' => $tokens['%logo_dark%'] ?? '',
            default => $tokens['%logo%'] ?? '',
        };
        return $picked !== '' ? $picked : $fallback;
    }

    public static function logoLightUrl(array $contextOrTheme, string $fallback = self::DEFAULT_LOGO): string
    {
        return self::logoUrl($contextOrTheme, 'light', $fallback);
    }

    public static function logoDarkUrl(array $contextOrTheme, string $fallback = self::DEFAULT_LOGO): string
    {
        return self::logoUrl($contextOrTheme, 'dark', $fallback);
    }

    public static function faviconUrl(array $contextOrTheme, string $fallback = self::DEFAULT_LOGO): string
    {
        $tokens = self::tokens($contextOrTheme);
        $val = $tokens['%favicon%'] ?? '';
        return $val !== '' ? $val : $fallback;
    }

    public static function siteName(array $contextOrTheme, string $fallback = 'Warext Minecraft'): string
    {
        $tokens = self::tokens($contextOrTheme);
        $val = $tokens['%site_name%'] ?? '';
        return $val !== '' ? $val : $fallback;
    }

    public static function brandShort(array $contextOrTheme, string $fallback = 'WAREXT'): string
    {
        $tokens = self::tokens($contextOrTheme);
        $val = $tokens['%brand_short%'] ?? '';
        return $val !== '' ? $val : $fallback;
    }

    public static function tagline(array $contextOrTheme, string $fallback = 'Minecraft topluluğunun merkezi'): string
    {
        $tokens = self::tokens($contextOrTheme);
        $val = $tokens['%tagline%'] ?? '';
        return $val !== '' ? $val : $fallback;
    }

    /** @return array<string,string> */
    public static function tokens(array $contextOrTheme): array
    {
        if (isset($contextOrTheme['system_tokens']) && is_array($contextOrTheme['system_tokens'])) {
            return self::normalizeTokenMap($contextOrTheme['system_tokens']);
        }
        if (isset($contextOrTheme['theme']['system_tokens']) && is_array($contextOrTheme['theme']['system_tokens'])) {
            return self::normalizeTokenMap($contextOrTheme['theme']['system_tokens']);
        }

        $brand = is_array($contextOrTheme['siteBrand'] ?? null) ? $contextOrTheme['siteBrand'] : $contextOrTheme;
        $logoLight = self::firstNonEmpty([
            $brand['logo_light'] ?? null,
            $contextOrTheme['brandLogoLight'] ?? null,
            $brand['logo'] ?? null,
            $contextOrTheme['brandLogo'] ?? null,
        ], self::DEFAULT_LOGO);
        $logoDark = self::firstNonEmpty([
            $brand['logo_dark'] ?? null,
            $contextOrTheme['brandLogoDark'] ?? null,
            $brand['logo'] ?? null,
            $contextOrTheme['brandLogo'] ?? null,
        ], self::DEFAULT_LOGO);
        $logo = self::firstNonEmpty([
            $brand['logo'] ?? null,
            $contextOrTheme['brandLogo'] ?? null,
            $brand['logo_dark'] ?? null,
            $contextOrTheme['brandLogoDark'] ?? null,
            $brand['logo_light'] ?? null,
            $contextOrTheme['brandLogoLight'] ?? null,
        ], self::DEFAULT_LOGO);
        $favicon = self::firstNonEmpty([
            $brand['favicon'] ?? null,
            $contextOrTheme['siteFavicon'] ?? null,
            $logo,
        ], self::DEFAULT_LOGO);

        $server = is_array($contextOrTheme['serverStatus'] ?? null) ? $contextOrTheme['serverStatus'] : [];
        return [
            '%logo%' => $logo,
            '%logo_light%' => $logoLight,
            '%logo_dark%' => $logoDark,
            '%favicon%' => $favicon,
            '%site_name%' => self::firstNonEmpty([$brand['site_name'] ?? null, $contextOrTheme['siteName'] ?? null], 'Warext Minecraft'),
            '%brand_short%' => self::firstNonEmpty([$brand['brand_short'] ?? null, $contextOrTheme['brandShort'] ?? null], 'WAREXT'),
            '%tagline%' => self::firstNonEmpty([$brand['tagline'] ?? null, $contextOrTheme['siteTagline'] ?? null], 'Minecraft topluluğunun merkezi'),
            '%server_ip%' => self::firstNonEmpty([$brand['server_ip'] ?? null, $contextOrTheme['serverIp'] ?? null, $server['address'] ?? null], ''),
            '%server_version%' => self::firstNonEmpty([$brand['server_version'] ?? null, $contextOrTheme['serverVersion'] ?? null, $server['version'] ?? null], ''),
            '%server_name%' => self::firstNonEmpty([$server['name'] ?? null], 'Minecraft'),
        ];
    }

    /** Replace system tokens in HTML output safely (HTML-escaping token values and skipping textarea contents). */
    public static function replaceTokens(string $html, array $contextOrTheme): string
    {
        if ($html === '' || !str_contains($html, '%')) {
            return $html;
        }
        $tokens = self::tokens($contextOrTheme);
        $escaped = [];
        foreach ($tokens as $key => $value) {
            if (str_contains($html, $key)) {
                $escaped[$key] = htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
            }
        }
        if ($escaped === []) {
            return $html;
        }

        $parts = preg_split('/(<textarea\b[^>]*>.*?<\/textarea>)/is', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
        if (!is_array($parts) || count($parts) === 1) {
            return strtr($html, $escaped);
        }
        foreach ($parts as $idx => $part) {
            if ($idx % 2 === 0) {
                $parts[$idx] = strtr($part, $escaped);
            }
        }
        return implode('', $parts);
    }

    /** Replace system tokens in plain unescaped text (caller is responsible for escaping if output as HTML). */
    public static function replacePlainTokens(string $text, array $contextOrTheme): string
    {
        if ($text === '' || !str_contains($text, '%')) {
            return $text;
        }
        return strtr($text, self::tokens($contextOrTheme));
    }

    public static function escape(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    public static function assetUrl(array $theme, string $relative): string
    {
        $source = isset($theme['theme']) && is_array($theme['theme']) ? $theme['theme'] : $theme;
        $key = (string) ($source['key'] ?? 'default');
        $clean = ltrim(str_replace('\\', '/', $relative), '/');
        return '/theme-asset?theme=' . rawurlencode($key) . '&asset=' . rawurlencode($clean);
    }

    public static function avatarUrl(string $username, int $size = 64): string
    {
        $clean = preg_replace('/[^A-Za-z0-9_]/', '', $username) ?: 'Steve';
        $size = max(16, min(256, $size));
        return 'https://mc-heads.net/avatar/' . rawurlencode($clean) . '/' . $size;
    }

    public static function formatPrice(int $minor, string $currency = 'TRY'): string
    {
        $currency = strtoupper(trim($currency)) ?: 'TRY';
        return number_format(max(0, $minor) / 100, 2, ',', '.') . ' ' . $currency;
    }

    /** @param array<string,mixed> $raw @return array<string,string> */
    private static function normalizeTokenMap(array $raw): array
    {
        $out = [];
        foreach ($raw as $k => $v) {
            if (is_string($k) && is_scalar($v)) {
                $out[$k] = (string) $v;
            }
        }
        return $out;
    }

    /** @param list<mixed> $candidates */
    private static function firstNonEmpty(array $candidates, string $fallback): string
    {
        foreach ($candidates as $candidate) {
            if (is_scalar($candidate)) {
                $trimmed = trim((string) $candidate);
                if ($trimmed !== '') {
                    return $trimmed;
                }
            }
        }
        return $fallback;
    }
}
