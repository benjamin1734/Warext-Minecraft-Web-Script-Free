<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\View;

use Warext\MinecraftWeb\Repositories\SettingsRepository;
use Warext\MinecraftWeb\Services\Theme\ThemeStudioService;
use Warext\MinecraftWeb\View\Theme\ResolvedTheme;
use Warext\MinecraftWeb\View\Theme\ThemeContext;
use Warext\MinecraftWeb\View\Theme\ThemeAssetResolver;
use Warext\MinecraftWeb\View\Theme\ThemeRegistry;
use Warext\MinecraftWeb\View\Theme\ThemeResolver;

final class ThemeManager
{
    /** @var array<string,string> */
    private const FALLBACK_TOKENS = [
        'bg' => '#0b0f14',
        'surface' => '#111821',
        'surface_alt' => '#17212c',
        'text' => '#f4f7fb',
        'muted' => '#9aa7b5',
        'primary' => '#35d39a',
        'primary_contrast' => '#06120d',
        'border' => '#273442',
        'success' => '#4ade80',
        'danger' => '#fb7185',
        'shadow' => '#02050a',
        'radius' => '18px',
    ];

    /** @var list<string> */
    private const DEPRECATED_FIRST_PARTY_THEMES = [
        'dark',
        'nexus',
        'void',
        'kingdom',
        'horizon',
    ];

    public function __construct(
        private readonly \PDO $pdo,
        private readonly SettingsRepository $settings,
        private readonly ?ThemeRegistry $registry = null,
        private readonly ?ThemeResolver $resolver = null,
        private readonly ?ThemeAssetResolver $assets = null,
        private readonly ?ThemeStudioService $studio = null
    ) {
    }

    /** @return array<string,mixed> */
    public function current(): array
    {
        $resolved = $this->resolver?->resolve();
        $requested = $resolved?->manifest->key
            ?? ($this->settings->get('appearance', 'theme', 'nameless-revamp') ?? 'nameless-revamp');

        $theme = $this->findTheme($requested)
            ?? $this->findTheme('nameless-revamp')
            ?? $this->findTheme('default')
            ?? $this->findTheme('dark');

        if ($theme === null) {
            return $this->fallbackContext();
        }

        $tokens = $this->tokensFor((int) $theme['id']);
        $manifest = $resolved instanceof ResolvedTheme && $resolved->manifest->key === (string) $theme['theme_key']
            ? $resolved->manifest
            : $this->registry?->get((string) $theme['theme_key']);

        $manifestName = $manifest !== null ? $manifest->name : (string) $theme['name'];
        $manifestDescription = $manifest !== null
            ? $manifest->description
            : (string) ($theme['description'] ?? '');
        $manifestVersion = $manifest !== null
            ? $manifest->version
            : (string) ($theme['package_version'] ?? 'legacy');
        $manifestAuthor = $manifest !== null ? $manifest->author : 'Warext Studios';
        $manifestLicense = $manifest !== null ? $manifest->license : 'proprietary';
        $studioDraftPreview = $resolved?->preview === true;
        $studioSettings = [];
        $manifestArray = $manifest?->toArray();
        if ($manifest !== null && $this->studio !== null) {
            try {
                $studioSettings = $this->studio->runtimeSettings(
                    (string) $theme['theme_key'],
                    $studioDraftPreview
                );
                $effectiveStudioSettings = $this->studio->effective(
                    (string) $theme['theme_key'],
                    $studioDraftPreview
                );
                // Published/draft values are authoritative. Only non-destructive
                // presentation defaults are inherited from the package schema; empty
                // branding/hero copy defaults must not erase site settings or manifest
                // content before an administrator explicitly publishes them.
                $manifestStudioSettings = $studioSettings;
                foreach ([
                    'colors.accent_secondary', 'colors.raised', 'colors.warning',
                    'typography.heading_family', 'typography.body_family',
                    'typography.heading_weight', 'typography.body_weight',
                    'typography.base_size', 'typography.heading_scale',
                    'header.variant', 'header.density', 'header.logo_variant',
                    'header.mega_menu', 'header.sticky', 'header.transparent_over_hero',
                    'header.show_ip', 'header.show_discord', 'header.show_cart',
                    'header.show_notifications',
                    'hero.variant', 'hero.overlay', 'hero.focal_point', 'hero.height',
                    'hero.alignment', 'hero.show_server_status',
                    'homepage.item_count', 'homepage.section_variant',
                    'store.category_nav', 'store.image_ratio', 'store.desktop_columns',
                    'store.card_variant', 'store.featured_category',
                    'store.show_category', 'store.show_stock', 'store.show_compare_price',
                    'profile.hero_variant', 'profile.stats_variant',
                    'profile.avatar_shape', 'profile.minecraft_visual',
                    'footer.columns', 'footer.social_links', 'footer.server_status',
                    'footer.legal_links', 'footer.credit_visibility', 'footer.show_navigation',
                    'footer.cta_enabled', 'footer.cta_title', 'footer.cta_text',
                    'footer.cta_label', 'footer.cta_url',
                    'cards.radius', 'cards.border', 'cards.shadow', 'cards.blur',
                    'cards.hover', 'cards.media_ratio',
                    'motion.level', 'texture.intensity',
                    'mode.policy', 'mode.default', 'mode.user_choice',
                ] as $presentationDefault) {
                    if (
                        !array_key_exists($presentationDefault, $manifestStudioSettings)
                        && array_key_exists($presentationDefault, $effectiveStudioSettings)
                    ) {
                        $manifestStudioSettings[$presentationDefault] =
                            $effectiveStudioSettings[$presentationDefault];
                    }
                }
                $tokens = array_replace(
                    $tokens,
                    $this->studio->tokenOverrides(
                        (string) $theme['theme_key'],
                        $studioDraftPreview
                    )
                );
                if ($manifestArray !== null) {
                    $manifestArray = $this->studio->applyManifestOverrides(
                        $manifestArray,
                        $manifestStudioSettings
                    );
                    // Image settings may reference a packaged asset. Convert the
                    // studio URI to the guarded, fingerprinted public asset route
                    // before the manifest reaches page templates.
                    $siteImages = $manifestArray['site_images'] ?? null;
                    if (is_array($siteImages)) {
                        // Replace only Warext's bundled code-drawn SVG artwork.
                        // Explicit uploaded/raster images remain untouched.
                        $rasterFallbacks = [
                            'empty_store' => '/assets/illustrations/product-crates-v1.webp',
                        ];
                        foreach ($siteImages as $imageKey => $imageValue) {
                            if (!is_string($imageValue)) {
                                continue;
                            }
                            if (str_starts_with($imageValue, 'theme://assets/')) {
                                $siteImages[$imageKey] = $this->assets?->settingUrl(
                                    (string) $theme['theme_key'],
                                    $imageValue,
                                    '/assets/illustrations/news-cherry-grove-v1.webp'
                                ) ?? '/assets/illustrations/news-cherry-grove-v1.webp';
                                continue;
                            }
                            if (
                                str_starts_with($imageValue, '/assets/illustrations/')
                                && preg_match('/\.svg(?:\?.*)?$/i', $imageValue) === 1
                                && isset($rasterFallbacks[$imageKey])
                            ) {
                                $siteImages[$imageKey] = $rasterFallbacks[$imageKey];
                            }
                        }
                        $manifestArray['site_images'] = $siteImages;
                    }
                }
            } catch (\InvalidArgumentException) {
                $studioSettings = [];
            }
        }

        return (new ThemeContext(
            (string) $theme['theme_key'],
            $manifestName,
            $manifestDescription,
            $manifestVersion,
            $manifestAuthor,
            $manifestLicense,
            $resolved?->preview === true,
            (bool) ($theme['is_system'] ?? false),
            $tokens,
            $this->cssVariables($tokens),
            $manifest !== null && $this->assets !== null
                ? $this->assets->urls($manifest, 'css')
                : [],
            $manifest !== null && $this->assets !== null
                ? $this->assets->urls($manifest, 'js')
                : [],
            $manifestArray,
            $studioSettings,
            $studioDraftPreview && $this->studio !== null
                && $this->studio->hasDraft((string) $theme['theme_key']),
        ))->toArray();
    }

    /** @return list<array<string,mixed>> */
    public function all(): array
    {
        $rows = $this->pdo->query(
            'SELECT id, theme_key, name, description, is_system,
                    package_version, package_path, manifest_hash,
                    available_update_json
             FROM themes ORDER BY is_system DESC, name, theme_key'
        )->fetchAll();

        $result = [];
        $resolved = $this->resolver?->resolve();
        $recommendedKey = $this->settings->get('appearance', 'recommended_theme', 'nameless-revamp') ?? 'nameless-revamp';
        if (in_array($recommendedKey, self::DEPRECATED_FIRST_PARTY_THEMES, true)) {
            $recommendedKey = 'default';
        }
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $key = (string) $row['theme_key'];
            if ((bool) ($row['is_system'] ?? false) && in_array($key, self::DEPRECATED_FIRST_PARTY_THEMES, true)) {
                continue;
            }
            $manifest = $this->registry?->get($key);
            $tokens = $this->tokensFor((int) $row['id']);

            $studioState = null;
            $studioError = null;
            if ($manifest !== null && $this->studio !== null) {
                try {
                    $studioState = $this->studio->state($key);
                } catch (\InvalidArgumentException $exception) {
                    $studioError = $exception->getMessage();
                }
            }

            $result[] = [
                'key' => $key,
                'name' => $manifest !== null ? $manifest->name : (string) $row['name'],
                'description' => $manifest !== null ? $manifest->description : $row['description'],
                'is_system' => (bool) $row['is_system'],
                'version' => $manifest !== null ? $manifest->version : ($row['package_version'] ?: 'legacy'),
                'author' => $manifest !== null ? $manifest->author : 'Warext Studios',
                'compatible' => $manifest !== null,
                'package_path' => $row['package_path'],
                'manifest_hash' => $row['manifest_hash'],
                'available_update' => $this->decodeUpdateMetadata($row['available_update_json'] ?? null),
                'trusted_php' => $manifest !== null && $this->hasPhpViews($manifest->directory),
                'tokens' => $tokens,
                'current' => ($this->settings->get('appearance', 'theme', 'nameless-revamp') ?? 'nameless-revamp') === $key,
                'preview' => $resolved !== null
                    && $resolved->preview
                    && $resolved->manifest->key === $key,
                'recommended' => $recommendedKey === $key,
                'preview_url' => $manifest !== null ? '/admin/themes/preview-image/' . rawurlencode($key) : null,
                'studio' => $studioState,
                'studio_error' => $studioError,
            ];
        }

        if ($this->registry !== null) {
            $known = array_column($result, 'key');
            foreach ($this->registry->all() as $key => $manifest) {
                if (in_array($key, self::DEPRECATED_FIRST_PARTY_THEMES, true)) {
                    continue;
                }
                if (in_array($key, $known, true)) {
                    continue;
                }
                $studioState = null;
                $studioError = null;
                if ($this->studio !== null) {
                    try {
                        $studioState = $this->studio->state($key);
                    } catch (\InvalidArgumentException $exception) {
                        $studioError = $exception->getMessage();
                    }
                }
                $result[] = [
                    'key' => $key,
                    'name' => $manifest->name,
                    'description' => $manifest->description,
                    'is_system' => false,
                    'version' => $manifest->version,
                    'author' => $manifest->author,
                    'compatible' => true,
                    'package_path' => 'themes/' . $key,
                    'manifest_hash' => hash_file('sha256', $manifest->directory . '/theme.json'),
                    'available_update' => null,
                    'trusted_php' => $this->hasPhpViews($manifest->directory),
                    'tokens' => self::FALLBACK_TOKENS,
                    'current' => false,
                    'preview' => false,
                    'recommended' => $recommendedKey === $key,
                    'preview_url' => '/admin/themes/preview-image/' . rawurlencode($key),
                    'studio' => $studioState,
                    'studio_error' => $studioError,
                ];
            }
        }

        return $result;
    }

    /** @param array<string,string> $tokens */
    public function updateTokens(string $themeKey, array $tokens): void
    {
        $theme = $this->findTheme($themeKey);
        if ($theme === null) {
            throw new \InvalidArgumentException('Theme was not found.');
        }

        $statement = $this->pdo->prepare(
            'INSERT INTO theme_settings (theme_id, setting_key, setting_value)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE
                setting_value = VALUES(setting_value),
                updated_at = UTC_TIMESTAMP()'
        );

        foreach ($tokens as $key => $value) {
            if (!$this->validToken($key, $value)) {
                throw new \InvalidArgumentException('Invalid theme token: ' . $key);
            }
            $statement->execute([(int) $theme['id'], $key, $value]);
        }
    }

    public function activeKey(): string
    {
        return $this->settings->get('appearance', 'theme', 'nameless-revamp') ?? 'nameless-revamp';
    }

    public function setCurrent(string $themeKey): void
    {
        if ($this->findTheme($themeKey) === null) {
            throw new \InvalidArgumentException('Theme was not found.');
        }
        if ($this->registry !== null && $this->registry->get($themeKey) === null) {
            throw new \InvalidArgumentException('Theme package is missing, invalid or incompatible.');
        }

        $this->settings->set('appearance', 'theme', $themeKey);
        $this->resolver?->invalidate();
    }

    public function startPreview(string $themeKey): void
    {
        $this->resolver?->startPreview($themeKey);
    }

    public function clearPreview(): void
    {
        $this->resolver?->clearPreview();
    }

    /** @return array<string,string> */
    public function registryDiagnostics(): array
    {
        return $this->registry?->diagnostics() ?? [];
    }

    /** @return array<string,mixed>|null */
    private function findTheme(string $key): ?array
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

    /** @return array<string,string> */
    private function tokensFor(int $themeId): array
    {
        $tokens = self::FALLBACK_TOKENS;
        $statement = $this->pdo->prepare(
            'SELECT setting_key, setting_value FROM theme_settings WHERE theme_id = ?'
        );
        $statement->execute([$themeId]);

        foreach ($statement->fetchAll() as $row) {
            if (!is_array($row)) {
                continue;
            }
            $key = (string) ($row['setting_key'] ?? '');
            $value = (string) ($row['setting_value'] ?? '');
            if ($this->validToken($key, $value)) {
                $tokens[$key] = $value;
            }
        }

        return $tokens;
    }

    private function validToken(string $key, string $value): bool
    {
        if (!array_key_exists($key, self::FALLBACK_TOKENS)) {
            return false;
        }

        if ($key === 'radius') {
            return preg_match('/^\d{1,2}px$/', $value) === 1;
        }

        return preg_match('/^#[0-9a-fA-F]{6}$/', $value) === 1;
    }

    /** @param array<string,string> $tokens */
    private function cssVariables(array $tokens): string
    {
        $parts = [];
        foreach ($tokens as $key => $value) {
            $parts[] = '--w-' . str_replace('_', '-', $key) . ':' . $value;
        }

        return implode(';', $parts);
    }

    /** @return array<string,mixed>|null */
    private function decodeUpdateMetadata(mixed $value): ?array
    {
        if (!is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            $decoded = json_decode($value, true, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }

        return is_array($decoded) ? $decoded : null;
    }

    private function hasPhpViews(string $themeDirectory): bool
    {
        $views = rtrim($themeDirectory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'views';
        if (!is_dir($views)) {
            return false;
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($views, \FilesystemIterator::SKIP_DOTS)
        );
        foreach ($iterator as $file) {
            if (
                $file instanceof \SplFileInfo
                && $file->isFile()
                && !$file->isLink()
                && strtolower($file->getExtension()) === 'php'
            ) {
                return true;
            }
        }

        return false;
    }

    /** @return array<string,mixed> */
    private function fallbackContext(): array
    {
        return (new ThemeContext(
            'default',
            'Warext Default',
            'Safe production fallback theme.',
            'legacy',
            'Warext Studios',
            'proprietary',
            false,
            true,
            self::FALLBACK_TOKENS,
            $this->cssVariables(self::FALLBACK_TOKENS),
            [],
            [],
            null,
        ))->toArray();
    }
}
