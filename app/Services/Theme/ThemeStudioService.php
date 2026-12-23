<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Theme;

use Warext\MinecraftWeb\View\Theme\ThemeManifest;
use Warext\MinecraftWeb\View\Theme\ThemeRegistry;
use Warext\MinecraftWeb\View\Theme\ThemeSettingsSchema;

final class ThemeStudioService
{
    /** @var array<string,string> */
    private const LEGACY_TOKEN_MAP = [
        'colors.bg' => 'bg',
        'colors.surface' => 'surface',
        'colors.surface_alt' => 'surface_alt',
        'colors.text' => 'text',
        'colors.muted' => 'muted',
        'colors.primary' => 'primary',
        'colors.primary_contrast' => 'primary_contrast',
        'colors.border' => 'border',
        'colors.success' => 'success',
        'colors.danger' => 'danger',
        'colors.shadow' => 'shadow',
        'cards.radius' => 'radius',
    ];

    public function __construct(
        private readonly \PDO $pdo,
        private readonly ThemeRegistry $registry
    ) {
    }

    /** @return array<string,mixed> */
    public function state(string $themeKey): array
    {
        $manifest = $this->manifest($themeKey);
        $schema = ThemeSettingsSchema::load($manifest);
        $rows = $this->rows($themeKey);
        $defaults = $schema->defaults();
        $published = [];
        $draft = [];
        $hasDraft = false;

        foreach ($rows as $row) {
            $key = (string) $row['setting_key'];
            if (!isset($schema->definitions[$key])) {
                continue;
            }
            if ($row['published_value'] !== null) {
                try {
                    $validated = $schema->validate([$key => (string) $row['published_value']]);
                    $published[$key] = $validated[$key];
                } catch (\InvalidArgumentException) {
                    // Ignore stale/corrupt stored values after a package schema change.
                }
            }
            if ((int) $row['has_draft'] === 1) {
                try {
                    $validated = $schema->validate([$key => (string) ($row['draft_value'] ?? '')]);
                    $draft[$key] = $validated[$key];
                    $hasDraft = true;
                } catch (\InvalidArgumentException) {
                    // Invalid draft data must never reach public preview runtime.
                }
            }
        }

        $effectivePublished = array_replace($defaults, $published);
        $effectiveDraft = array_replace($effectivePublished, $draft);

        return [
            'theme_key' => $themeKey,
            'schema' => [
                'groups' => $schema->groups,
                'definitions' => $schema->definitions,
            ],
            'defaults' => $defaults,
            'published' => $published,
            'draft' => $draft,
            'effective_published' => $effectivePublished,
            'effective_draft' => $effectiveDraft,
            'has_draft' => $hasDraft,
        ];
    }

    /**
     * @param array<string,mixed> $input
     * @return array<string,string>
     */
    public function saveDraft(string $themeKey, array $input, int $actorId): array
    {
        $manifest = $this->manifest($themeKey);
        $schema = ThemeSettingsSchema::load($manifest);
        $values = $schema->validate($input);
        if ($values === []) {
            throw new \InvalidArgumentException('No theme settings were submitted.');
        }

        $themeId = $this->themeId($themeKey);
        $statement = $this->pdo->prepare(
            'INSERT INTO theme_studio_settings
                (theme_id, setting_key, draft_value, has_draft, updated_by)
             VALUES (?, ?, ?, 1, ?)
             ON DUPLICATE KEY UPDATE
                draft_value = VALUES(draft_value),
                has_draft = 1,
                updated_by = VALUES(updated_by),
                updated_at = UTC_TIMESTAMP()'
        );

        $this->pdo->beginTransaction();
        try {
            foreach ($values as $key => $value) {
                $statement->execute([$themeId, $key, $value, $actorId]);
            }
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }

        return $values;
    }

    public function publish(string $themeKey, int $actorId): int
    {
        $this->manifest($themeKey);
        $themeId = $this->themeId($themeKey);

        $draftRows = $this->pdo->prepare(
            'SELECT setting_key, draft_value
             FROM theme_studio_settings
             WHERE theme_id = ? AND has_draft = 1'
        );
        $draftRows->execute([$themeId]);
        $rows = array_values(array_filter($draftRows->fetchAll(), 'is_array'));
        if ($rows === []) {
            return 0;
        }

        $schema = ThemeSettingsSchema::load($this->manifest($themeKey));
        $payload = [];
        foreach ($rows as $row) {
            $payload[(string) $row['setting_key']] = (string) ($row['draft_value'] ?? '');
        }
        $validated = $schema->validate($payload);

        $publish = $this->pdo->prepare(
            'UPDATE theme_studio_settings
             SET published_value = ?, draft_value = NULL, has_draft = 0,
                 updated_by = ?, updated_at = UTC_TIMESTAMP()
             WHERE theme_id = ? AND setting_key = ?'
        );

        $this->pdo->beginTransaction();
        try {
            foreach ($validated as $key => $value) {
                $publish->execute([$value, $actorId, $themeId, $key]);
            }
            $this->syncLegacyTokens($themeId, $validated);
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }

        return count($validated);
    }

    public function revertDraft(string $themeKey, int $actorId): int
    {
        $this->manifest($themeKey);
        $themeId = $this->themeId($themeKey);
        $statement = $this->pdo->prepare(
            'UPDATE theme_studio_settings
             SET draft_value = NULL, has_draft = 0, updated_by = ?, updated_at = UTC_TIMESTAMP()
             WHERE theme_id = ? AND has_draft = 1'
        );
        $statement->execute([$actorId, $themeId]);
        return $statement->rowCount();
    }

    public function reset(string $themeKey, int $actorId): int
    {
        $manifest = $this->manifest($themeKey);
        $schema = ThemeSettingsSchema::load($manifest);
        $themeId = $this->themeId($themeKey);
        $defaults = $schema->defaults();

        $this->pdo->beginTransaction();
        try {
            $delete = $this->pdo->prepare(
                'DELETE FROM theme_studio_settings WHERE theme_id = ?'
            );
            $delete->execute([$themeId]);

            $insert = $this->pdo->prepare(
                'INSERT INTO theme_studio_settings
                    (theme_id, setting_key, published_value, draft_value, has_draft, updated_by)
                 VALUES (?, ?, ?, NULL, 0, ?)'
            );
            foreach ($defaults as $key => $value) {
                $insert->execute([$themeId, $key, $value, $actorId]);
            }

            $this->syncLegacyTokens($themeId, $defaults);
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }

        return count($defaults);
    }

    public function hasDraft(string $themeKey): bool
    {
        $themeId = $this->themeId($themeKey);
        $statement = $this->pdo->prepare(
            'SELECT COUNT(*) FROM theme_studio_settings WHERE theme_id = ? AND has_draft = 1'
        );
        $statement->execute([$themeId]);
        return (int) $statement->fetchColumn() > 0;
    }

    /** @return array<string,string> */
    public function runtimeSettings(string $themeKey, bool $includeDraft): array
    {
        $state = $this->state($themeKey);
        $published = (array) ($state['published'] ?? []);
        if (!$includeDraft) {
            return $published;
        }
        return array_replace($published, (array) ($state['draft'] ?? []));
    }

    /** @return array<string,string> */
    public function effective(string $themeKey, bool $includeDraft): array
    {
        $state = $this->state($themeKey);
        return $includeDraft
            ? (array) $state['effective_draft']
            : (array) $state['effective_published'];
    }

    /** @return array<string,string> */
    public function tokenOverrides(string $themeKey, bool $includeDraft): array
    {
        $effective = $this->runtimeSettings($themeKey, $includeDraft);
        $tokens = [];
        foreach (self::LEGACY_TOKEN_MAP as $studioKey => $tokenKey) {
            if (isset($effective[$studioKey])) {
                $tokens[$tokenKey] = $effective[$studioKey];
            }
        }
        return $tokens;
    }

    /**
     * @param array<string,mixed> $manifest
     * @param array<string,string> $settings
     * @return array<string,mixed>
     */
    public function applyManifestOverrides(array $manifest, array $settings): array
    {
        $set = static function (array &$target, string $path, mixed $value): void {
            $parts = explode('.', $path);
            $cursor =& $target;
            foreach ($parts as $index => $part) {
                if ($index === count($parts) - 1) {
                    $cursor[$part] = $value;
                    return;
                }
                if (!isset($cursor[$part]) || !is_array($cursor[$part])) {
                    $cursor[$part] = [];
                }
                $cursor =& $cursor[$part];
            }
        };
        $bool = static fn(string $value): bool => $value === '1';
        $int = static fn(string $value): int => (int) round((float) $value);
        $image = static function (string $key, string $fallback) use ($settings): string {
            $value = trim((string) ($settings[$key] ?? ''));
            return $value !== '' ? $value : $fallback;
        };

        $map = [
            'header.variant' => 'ui.header_variant',
            'header.density' => 'ui.header_density',
            'header.logo_variant' => 'ui.logo_variant',
            'header.mega_menu' => 'ui.mega_menu',
            'store.category_nav' => 'store.category_nav',
            'store.image_ratio' => 'store.artwork_ratio',
            'store.desktop_columns' => 'store.desktop_columns',
            'store.card_variant' => 'store.card_variant',
            'store.featured_category' => 'store.featured_category',
            'store.show_category' => 'store.show_category',
            'store.show_stock' => 'store.show_stock',
            'store.show_compare_price' => 'store.show_compare_price',
            'profile.hero_variant' => 'profile.hero_variant',
            'profile.stats_variant' => 'profile.stats_variant',
            'profile.avatar_shape' => 'profile.avatar_shape',
            'profile.minecraft_visual' => 'profile.minecraft_visual',
            'legal.layout' => 'legal.layout',
            'legal.max_width' => 'legal.max_width',
        ];

        foreach ($map as $studioKey => $manifestPath) {
            if (!array_key_exists($studioKey, $settings)) {
                continue;
            }
            $value = $settings[$studioKey];
            if (in_array($studioKey, [
                'header.mega_menu','store.featured_category','store.show_category',
                'store.show_stock','store.show_compare_price','profile.minecraft_visual',
            ], true)) {
                $value = $bool($value);
            } elseif ($studioKey === 'store.desktop_columns') {
                $value = $int($value);
            }
            $set($manifest, $manifestPath, $value);
        }

        if (isset($settings['homepage.section_order'])) {
            $preset = array_values(array_filter(
                array_map('trim', explode(',', $settings['homepage.section_order'])),
                static fn(string $value): bool => $value !== ''
            ));
            $set($manifest, 'homepage.preset', $preset);
        }

        if (isset($settings['hero.variant'])) {
            $set($manifest, 'homepage.variants.hero', $settings['hero.variant']);
        }
        foreach ([
            'hero.title' => 'title',
            'hero.subtitle' => 'subtitle',
            'hero.artwork' => 'background_image',
            'hero.overlay' => 'overlay',
            'hero.alignment' => 'alignment',
            'hero.focal_point' => 'focal_point',
            'hero.cta_label' => 'cta1_label',
            'hero.cta_url' => 'cta1_url',
        ] as $studioKey => $heroKey) {
            if (isset($settings[$studioKey])) {
                $set($manifest, 'homepage.defaults.hero.' . $heroKey, $settings[$studioKey]);
            }
        }
        if (isset($settings['hero.height'])) {
            $set($manifest, 'homepage.defaults.hero.min_height', $int($settings['hero.height']));
        }
        if (isset($settings['hero.show_server_status'])) {
            $set($manifest, 'homepage.defaults.hero.server_widget', $bool($settings['hero.show_server_status']));
        }

        $manifest['studio_settings'] = $settings;
        $manifest['branding'] = [
            'brand_short' => $settings['branding.brand_short'] ?? '',
            'brand_full' => $settings['branding.brand_full'] ?? '',
            'logo' => $settings['branding.logo'] ?? '',
            'logo_dark' => $settings['branding.logo_dark'] ?? '',
            'logo_light' => $settings['branding.logo_light'] ?? '',
            'favicon' => $settings['branding.favicon'] ?? '',
            'footer_logo' => $settings['branding.footer_logo'] ?? '',
        ];
        $manifest['site_images'] = [
            'server_hero' => $image('images.server_hero', '/assets/illustrations/hero-modern.webp'),
            'community_promo' => $image('images.community_promo', '/assets/illustrations/announcement-community.webp'),
            'auth_brand' => $image('images.auth_brand', '/assets/illustrations/news-season.webp'),
            'empty_store' => $image('images.empty_store', '/assets/illustrations/product-crates-v1.webp'),
            'wallet_topup' => $image('images.wallet_topup', '/assets/illustrations/wallet-coins.svg'),
            'avatar' => $image('images.avatar', '/assets/illustrations/minecraft-avatar-default.svg'),
        ];
        $manifest['typography'] = [
            'heading_family' => $settings['typography.heading_family'] ?? 'system',
            'body_family' => $settings['typography.body_family'] ?? 'system',
            'heading_weight' => isset($settings['typography.heading_weight'])
                ? $int($settings['typography.heading_weight']) : 800,
            'body_weight' => isset($settings['typography.body_weight'])
                ? $int($settings['typography.body_weight']) : 500,
            'base_size' => isset($settings['typography.base_size'])
                ? $int($settings['typography.base_size']) : 16,
            'heading_scale' => isset($settings['typography.heading_scale'])
                ? $int($settings['typography.heading_scale']) : 112,
        ];
        $manifest['palette'] = [
            'accent_secondary' => $settings['colors.accent_secondary'] ?? '',
            'raised' => $settings['colors.raised'] ?? '',
            'warning' => $settings['colors.warning'] ?? '',
        ];
        $manifest['header'] = [
            'sticky' => $bool($settings['header.sticky'] ?? '1'),
            'transparent_over_hero' => $bool($settings['header.transparent_over_hero'] ?? '0'),
            'show_ip' => $bool($settings['header.show_ip'] ?? '1'),
            'show_discord' => $bool($settings['header.show_discord'] ?? '1'),
            'show_cart' => $bool($settings['header.show_cart'] ?? '1'),
            'show_notifications' => $bool($settings['header.show_notifications'] ?? '1'),
        ];
        $manifest['cards'] = [
            'radius' => $settings['cards.radius'] ?? '7px',
            'border' => $settings['cards.border'] ?? 'subtle',
            'shadow' => $settings['cards.shadow'] ?? 'soft',
            'blur' => isset($settings['cards.blur']) ? $int($settings['cards.blur']) : 0,
            'hover' => $settings['cards.hover'] ?? 'lift',
            'media_ratio' => $settings['cards.media_ratio'] ?? '4:3',
        ];
        $manifest['homepage']['item_count'] = isset($settings['homepage.item_count'])
            ? $int($settings['homepage.item_count']) : 6;
        $manifest['homepage']['section_variant'] = $settings['homepage.section_variant'] ?? 'default';
        $manifest['homepage']['featured_selection'] = $settings['homepage.featured_selection'] ?? '';
        $manifest['motion'] = ['level' => $settings['motion.level'] ?? 'normal'];
        $manifest['texture'] = ['intensity' => $settings['texture.intensity'] ?? 'medium'];
        $manifest['mode'] = [
            'policy' => $settings['mode.policy'] ?? 'light',
            'default' => $settings['mode.default'] ?? 'light',
            'user_choice' => $bool($settings['mode.user_choice'] ?? '0'),
        ];
        $manifest['footer'] = [
            'columns' => isset($settings['footer.columns']) ? $int($settings['footer.columns']) : 4,
            'social_links' => $bool($settings['footer.social_links'] ?? '1'),
            'server_status' => $bool($settings['footer.server_status'] ?? '1'),
            'legal_links' => $bool($settings['footer.legal_links'] ?? '1'),
            'credit_visibility' => $bool($settings['footer.credit_visibility'] ?? '1'),
            'show_navigation' => $bool($settings['footer.show_navigation'] ?? '1'),
            'cta_enabled' => $bool($settings['footer.cta_enabled'] ?? '1'),
            'cta_title' => $settings['footer.cta_title'] ?? 'Sunucuda yerini al',
            'cta_text' => $settings['footer.cta_text'] ?? 'Sunucular, haberler ve hesabın tek merkezde.',
            'cta_label' => $settings['footer.cta_label'] ?? 'Hemen Katıl',
            'cta_url' => $settings['footer.cta_url'] ?? '/register',
        ];

        return $manifest;
    }

    /** @return array{path:string,mime:string}|null */
    public function previewAsset(string $themeKey): ?array
    {
        $manifest = $this->manifest($themeKey);
        $path = $manifest->directory . '/' . $manifest->preview;
        if (!is_file($path) || is_link($path)) {
            return null;
        }

        $extension = strtolower((string) pathinfo($path, PATHINFO_EXTENSION));
        $mime = match ($extension) {
            'png' => 'image/png',
            'jpg','jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'avif' => 'image/avif',
            'gif' => 'image/gif',
            'svg' => 'image/svg+xml',
            default => null,
        };
        return $mime === null ? null : ['path' => $path, 'mime' => $mime];
    }

    private function manifest(string $themeKey): ThemeManifest
    {
        $manifest = $this->registry->get($themeKey);
        if ($manifest === null) {
            throw new \InvalidArgumentException('Theme package is missing, invalid or incompatible.');
        }
        return $manifest;
    }

    private function themeId(string $themeKey): int
    {
        $statement = $this->pdo->prepare(
            'SELECT id FROM themes WHERE theme_key = ? LIMIT 1'
        );
        $statement->execute([$themeKey]);
        $id = (int) $statement->fetchColumn();
        if ($id <= 0) {
            throw new \InvalidArgumentException('Theme database record was not found.');
        }
        return $id;
    }

    /** @return list<array<string,mixed>> */
    private function rows(string $themeKey): array
    {
        $statement = $this->pdo->prepare(
            'SELECT s.setting_key, s.published_value, s.draft_value, s.has_draft,
                    s.updated_by, s.updated_at
             FROM theme_studio_settings s
             JOIN themes t ON t.id = s.theme_id
             WHERE t.theme_key = ?
             ORDER BY s.setting_key'
        );
        $statement->execute([$themeKey]);
        return array_values(array_filter($statement->fetchAll(), 'is_array'));
    }

    /** @param array<string,string> $values */
    private function syncLegacyTokens(int $themeId, array $values): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO theme_settings (theme_id, setting_key, setting_value)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = UTC_TIMESTAMP()'
        );
        foreach (self::LEGACY_TOKEN_MAP as $studioKey => $tokenKey) {
            if (isset($values[$studioKey])) {
                $statement->execute([$themeId, $tokenKey, $values[$studioKey]]);
            }
        }
    }
}
