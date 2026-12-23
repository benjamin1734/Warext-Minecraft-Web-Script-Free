<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\View\Media;

/**
 * Locally bundled raster artwork for Warext starter content.
 *
 * Artwork is illustrative only. It never substitutes a record or a live metric,
 * and an administrator's uploaded image always takes precedence.
 */
final class Artwork
{
    private const ROOT = '/assets/illustrations/';

    /**
     * Replace known oversized starter PNGs with their verified bundled
     * WebP/JPEG equivalents while preserving cache query strings.
     */
    public static function optimizedUrl(string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH);
        if (!is_string($path) || !str_starts_with($path, self::ROOT)) {
            return $url;
        }

        $replacements = [
            'hero-modern.jpg' => 'hero-modern.webp',
            'news-season.jpg' => 'news-season.webp',
            'announcement-community.jpg' => 'announcement-community.webp',
            'rank-mvp-v3.jpg' => 'rank-mvp-v3.webp',
            'rank-mvp-v3.png' => 'rank-mvp-v3.webp',
            'rank-mvp-v4.png' => 'rank-mvp-v4.webp',
            'rank-vip-v3.png' => 'rank-vip-v3.webp',
            'crate-legendary-v3.png' => 'crate-legendary-v3.webp',
            'key-legendary-v3.png' => 'key-legendary-v3.webp',
            'coin-stack-v3.png' => 'coin-stack-v3.webp',
        ];
        $replacement = $replacements[basename($path)] ?? null;
        if ($replacement === null) {
            return $url;
        }

        $candidate = substr($path, 0, -strlen(basename($path))) . $replacement;
        $publicRoot = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'public';
        if (!is_file($publicRoot . str_replace('/', DIRECTORY_SEPARATOR, $candidate))) {
            return $url;
        }

        return $candidate . substr($url, strlen($path));
    }

    /**
     * Build a WebP source only for bundled artwork with a verified local
     * fallback file. User uploaded URLs always remain untouched.
     */
    public static function webpSource(string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH);
        if (!is_string($path) || !str_starts_with($path, self::ROOT)) {
            return '';
        }

        $webpFiles = [
            'news-cherry-grove-v1.webp',
            'product-ranks-v1.webp',
            'product-crates-v1.webp',
            'product-coins-v1.webp',
            'rank-mvp-v4.webp',
            'rank-vip-v3.webp',
            'rank-mvip-v1.webp',
            'key-legendary-v3.webp',
            'coin-stack-v3.webp',
            'crate-legendary-v3.webp',
            'support-center-hero-v1.webp',
        ];
        $candidate = preg_replace('/\.png$/i', '.webp', $path);
        if (!is_string($candidate) || !in_array(basename($candidate), $webpFiles, true)) {
            return '';
        }

        $publicRoot = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'public';
        return is_file($publicRoot . str_replace('/', DIRECTORY_SEPARATOR, $candidate))
            ? $candidate
            : '';
    }

    /** @param array<string, string|int> $attributes */
    public static function responsiveImage(string $url, string $alt, array $attributes = []): string
    {
        if ($url === '') {
            return '';
        }

        $escape = static fn (string|int $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
        $url = self::optimizedUrl($url);
        $imageAttributes = ' src="' . $escape($url) . '" alt="' . $escape($alt) . '"';
        foreach ($attributes as $name => $value) {
            if (preg_match('/^(?:loading|fetchpriority|decoding|width|height|class|data-[a-z0-9-]+)$/', (string) $name) !== 1) {
                continue;
            }
            $imageAttributes .= ' ' . $name . '="' . $escape($value) . '"';
        }

        $source = self::webpSource($url);
        if ($source === '') {
            return '<img' . $imageAttributes . '>';
        }

        return '<picture class="responsive-artwork"><source type="image/webp" srcset="' . $escape($source) . '"><img' . $imageAttributes . '></picture>';
    }

    public static function hero(string $themeKey, string $configuredUrl): string
    {
        if (trim($configuredUrl) !== '') {
            return self::optimizedUrl($configuredUrl);
        }
        return $themeKey === 'default' ? self::ROOT . 'hero-modern.webp' : '';
    }

    /** @param array<string,mixed> $category */
    public static function category(array $category, string $themeKey): string
    {
        $url = trim((string) ($category['image_url'] ?? ''));
        $bundledSvg = str_starts_with($url, self::ROOT)
            && preg_match('/\.svg(?:\?.*)?$/i', $url) === 1;
        if ($url !== '' && !$bundledSvg) {
            return self::optimizedUrl($url);
        }
        $name = self::normalize((string) ($category['slug'] ?? '') . ' ' . (string) ($category['name'] ?? ''));
        $category = match (true) {
            str_contains($name, 'hesap'), str_contains($name, 'account') => 'account',
            str_contains($name, 'odeme'), str_contains($name, 'payment'), str_contains($name, 'coin') => 'coins',
            str_contains($name, 'oyun'), str_contains($name, 'kasa'), str_contains($name, 'game') => 'crates',
            str_contains($name, 'rutbe'), str_contains($name, 'rank'), str_contains($name, 'vip') => 'ranks',
            str_contains($name, 'macera'), str_contains($name, 'travel'), str_contains($name, 'genel'), str_contains($name, 'general') => 'general',
            default => self::categoryName($name),
        };
        $asset = match ($category) {
            'account' => 'support-center-hero-v1.webp',
            'coins' => 'product-coins-v1.webp',
            'crates' => 'product-crates-v1.webp',
            'ranks', 'pvp' => 'product-ranks-v1.webp',
            'cosmetics', 'travel', 'general' => 'news-cherry-grove-v1.webp',
            default => 'news-cherry-grove-v1.webp',
        };
        return self::ROOT . $asset;
    }

    /** @param array<string,mixed> $product */
    public static function product(array $product, string $themeKey): string
    {
        $url = trim((string) ($product['cover_image'] ?? ''));
        $usesBundledIllustration = str_starts_with($url, self::ROOT)
            && preg_match('/\.svg(?:\?.*)?$/i', $url) === 1;
        if ($url !== '' && !$usesBundledIllustration) {
            return self::optimizedUrl($url);
        }
        $name = self::normalize((string) ($product['name'] ?? ''));
        $productArtwork = match (true) {
            str_contains($name, 'mvip'), str_contains($name, 'mvp'), str_contains($name, 'vip'), str_contains($name, 'rutbe'), str_contains($name, 'rank') => 'product-ranks-v1.webp',
            str_contains($name, 'anahtar'), str_contains($name, 'key'), str_contains($name, 'kasa'), str_contains($name, 'sandik'), str_contains($name, 'crate'), str_contains($name, 'efsan'), str_contains($name, 'legend') => 'product-crates-v1.webp',
            str_contains($name, 'coin'), str_contains($name, 'kredi'), str_contains($name, 'bakiye'), str_contains($name, 'elmas'), str_contains($name, 'diamond') => 'product-coins-v1.webp',
            str_contains($name, 'kozmetik'), str_contains($name, 'cosmetic'), str_contains($name, 'pet') => 'news-cherry-grove-v1.webp',
            default => '',
        };
        if ($productArtwork !== '') {
            return self::ROOT . $productArtwork;
        }
        $categoryName = (string) ($product['category_name'] ?? '') . ' ' . (string) ($product['name'] ?? '');
        $categoryAsset = self::categoryName($categoryName);
        $asset = match ($categoryAsset) {
            'ranks' => 'product-ranks-v1.webp',
            'crates' => 'product-crates-v1.webp',
            'coins' => 'product-coins-v1.webp',
            'cosmetics', 'travel' => 'news-cherry-grove-v1.webp',
            default => 'news-cherry-grove-v1.webp',
        };
        return self::ROOT . $asset;
    }

    /** @param array<string,mixed> $product */
    public static function productThumbnail(array $product, string $themeKey): string
    {
        $url = self::product($product, $themeKey);
        if (preg_match('#^' . preg_quote(self::ROOT, '#') . 'rank-mvp-v4\.png$#i', $url) === 1) {
            return str_replace('-v4.png', '-thumb-v4.jpg', $url);
        }
        if (preg_match('#^' . preg_quote(self::ROOT, '#') . 'rank-vip-v3\.png$#i', $url) === 1) {
            return str_replace('-v3.png', '-thumb-v3.jpg', $url);
        }
        if (preg_match('#^' . preg_quote(self::ROOT, '#') . 'rank-mvip-v1\.png$#i', $url) === 1) {
            return str_replace('-v1.png', '-thumb-v1.jpg', $url);
        }
        return $url;
    }

    /** @param array<string,mixed> $post */
    public static function post(array $post, string $themeKey): string
    {
        $url = trim((string) ($post['cover_image_url'] ?? ''));
        $bundledIllustration = null;
        if (preg_match('#^' . preg_quote(self::ROOT, '#') . '(travel|cherry|redstone|trial)\.svg(?:\?.*)?$#i', $url, $matches) === 1) {
            $bundledIllustration = strtolower($matches[1]);
        }
        $bundledLocalSvg = str_starts_with($url, self::ROOT)
            && preg_match('/\.svg(?:\?.*)?$/i', $url) === 1;
        if ($url !== '' && $bundledIllustration === null && !$bundledLocalSvg) {
            return self::optimizedUrl($url);
        }

        // The starter Nether guide used the generic travel SVG, which mapped to
        // unrelated tropical support-center artwork. Give this editorial topic
        // its own bundled cover while preserving uploaded covers and other themes.
        if ((string) ($post['slug'] ?? '') === 'nether-antik-kalinti-rehberi') {
            return self::ROOT . 'news-nether-ancient-debris.webp';
        }

        $cover = match ($bundledIllustration) {
            'cherry' => 'news-cherry-grove-v1.webp',
            'redstone' => 'hero-modern.webp',
            'travel' => 'support-center-hero-v1.webp',
            'trial' => 'news-season.webp',
            default => 'news-cherry-grove-v1.webp',
        };

        return self::ROOT . $cover;
    }

    private static function categoryName(string $name): string
    {
        $name = self::normalize($name);
        foreach ([
            'ranks' => ['vip', 'premium', 'rank', 'rutbe', 'yetki', 'uyelik'],
            'coins' => ['coin', 'kredi', 'ekonomi', 'bakiye', 'para', 'odeme', 'payment'],
            'crates' => ['kasa', 'crate', 'anahtar', 'key', 'sandik', 'oyun-ici', 'game'],
            'pvp' => ['pvp', 'savas', 'kit', 'silah', 'kilic'],
            'cosmetics' => ['kozmetik', 'cosmetic', 'pet', 'efekt', 'kanat'],
            'travel' => ['macera', 'harita', 'travel', 'kesif', 'survival'],
        ] as $key => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains($name, $keyword)) {
                    return $key;
                }
            }
        }
        return 'general';
    }

    private static function normalize(string $value): string
    {
        return strtolower(strtr($value, [
            'Ç'=>'c', 'ç'=>'c', 'Ğ'=>'g', 'ğ'=>'g', 'İ'=>'i', 'ı'=>'i',
            'Ö'=>'o', 'ö'=>'o', 'Ş'=>'s', 'ş'=>'s', 'Ü'=>'u', 'ü'=>'u',
        ]));
    }
}
