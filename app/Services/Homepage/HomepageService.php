<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Homepage;

use Warext\MinecraftWeb\Repositories\SettingsRepository;
use Warext\MinecraftWeb\Services\AuditService;
use Warext\MinecraftWeb\Services\Content\ContentSanitizer;
use Warext\MinecraftWeb\View\Homepage\HomepageSectionRegistry;
use Warext\MinecraftWeb\View\ThemeManager;

final class HomepageService
{
    /** @var array<string,array<string,mixed>|null> */
    private array $rowCache = [];

    /** @var array<string,list<array<string,mixed>>> */
    private array $rowsCache = [];

    public function __construct(
        private readonly \PDO $pdo,
        private readonly SettingsRepository $settings,
        private readonly ThemeManager $themes,
        private readonly ContentSanitizer $sanitizer,
        private readonly AuditService $audit
    ) {
    }

    /** @return list<array<string,mixed>> */
    public function publicSections(): array
    {
        $result = [];
        foreach ($this->effectiveSections() as $section) {
            if (empty($section['enabled'])) {
                continue;
            }

            $section['data'] = $this->sectionData(
                (string) $section['key'],
                is_array($section['config'] ?? null) ? $section['config'] : []
            );
            $result[] = $section;
        }

        return $result;
    }

    /** @return array<string,mixed> */
    public function adminState(): array
    {
        $override = trim((string) ($this->settings->get('homepage', 'builder_json', '') ?? ''));

        return [
            'definitions' => HomepageSectionRegistry::definitions(),
            'sections' => $this->effectiveSections(),
            'has_override' => $override !== '',
            'theme_key' => (string) ($this->themes->current()['key'] ?? 'default'),
        ];
    }

    /** @param array<string,mixed> $input */
    public function save(
        array $input,
        int $actorId,
        string $ip,
        string $userAgent
    ): void {
        $definitions = HomepageSectionRegistry::definitions();
        $orderInput = is_array($input['order'] ?? null) ? $input['order'] : [];
        $sectionsInput = is_array($input['sections'] ?? null) ? $input['sections'] : [];

        $order = [];
        foreach ($orderInput as $key) {
            if (!is_string($key) || !isset($definitions[$key]) || in_array($key, $order, true)) {
                continue;
            }
            $order[] = $key;
        }
        foreach (array_keys($definitions) as $key) {
            if (!in_array($key, $order, true)) {
                $order[] = $key;
            }
        }

        $normalized = [];
        foreach ($order as $key) {
            $definition = $definitions[$key];
            $raw = is_array($sectionsInput[$key] ?? null) ? $sectionsInput[$key] : [];
            $variant = is_string($raw['variant'] ?? null)
                ? trim((string) $raw['variant'])
                : (string) $definition['default_variant'];
            if (!in_array($variant, $definition['variants'], true)) {
                throw new \InvalidArgumentException('Geçersiz homepage section varyantı: ' . $key);
            }

            $configInput = is_array($raw['config'] ?? null) ? $raw['config'] : [];
            $normalized[] = [
                'key' => $key,
                'enabled' => (string) ($raw['enabled'] ?? '0') === '1',
                'variant' => $variant,
                'config' => $this->normalizeConfig($key, $configInput, true),
            ];
        }

        $before = $this->settings->get('homepage', 'builder_json');
        $json = json_encode(
            $normalized,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
        $this->settings->set('homepage', 'builder_json', $json);

        $this->audit->record(
            $actorId,
            'homepage.builder.update',
            'homepage',
            'public',
            $ip,
            $userAgent,
            ['sha256' => is_string($before) ? hash('sha256', $before) : null],
            [
                'sha256' => hash('sha256', $json),
                'order' => array_column($normalized, 'key'),
                'enabled' => array_values(array_map(
                    static fn(array $section): string => (string) $section['key'],
                    array_filter($normalized, static fn(array $section): bool => $section['enabled'] === true)
                )),
            ]
        );
    }

    public function reset(
        int $actorId,
        string $ip,
        string $userAgent
    ): void {
        $before = $this->settings->get('homepage', 'builder_json');
        $this->settings->set('homepage', 'builder_json', null);

        $this->audit->record(
            $actorId,
            'homepage.builder.reset',
            'homepage',
            'public',
            $ip,
            $userAgent,
            ['sha256' => is_string($before) ? hash('sha256', $before) : null],
            ['theme_defaults' => true]
        );
    }

    /** @return list<array<string,mixed>> */
    private function effectiveSections(): array
    {
        $stored = trim((string) ($this->settings->get('homepage', 'builder_json', '') ?? ''));
        if ($stored !== '') {
            try {
                $decoded = json_decode($stored, true, 64, JSON_THROW_ON_ERROR);
                if (is_array($decoded)) {
                    return $this->normalizeStored($decoded);
                }
            } catch (\JsonException) {
                // Corrupt manual DB edits fall back to the theme preset.
            }
        }

        return $this->themeSections();
    }

    /** @param array<int|string,mixed> $decoded
     *  @return list<array<string,mixed>>
     */
    private function normalizeStored(array $decoded): array
    {
        $definitions = HomepageSectionRegistry::definitions();
        $result = [];
        $seen = [];

        foreach ($decoded as $raw) {
            if (!is_array($raw)) {
                continue;
            }
            $key = is_string($raw['key'] ?? null) ? (string) $raw['key'] : '';
            if (!isset($definitions[$key]) || isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $definition = $definitions[$key];
            $variant = is_string($raw['variant'] ?? null) ? (string) $raw['variant'] : '';
            if (!in_array($variant, $definition['variants'], true)) {
                $variant = (string) $definition['default_variant'];
            }
            $config = is_array($raw['config'] ?? null) ? $raw['config'] : [];
            $result[] = [
                'key' => $key,
                'label' => (string) $definition['label'],
                'enabled' => ($raw['enabled'] ?? false) === true || (string) ($raw['enabled'] ?? '0') === '1',
                'variant' => $variant,
                'config' => $this->normalizeConfig($key, $config, false),
            ];
        }

        foreach ($definitions as $key => $definition) {
            if (isset($seen[$key])) {
                continue;
            }
            $result[] = [
                'key' => $key,
                'label' => (string) $definition['label'],
                'enabled' => false,
                'variant' => (string) $definition['default_variant'],
                'config' => $this->normalizeConfig($key, [], false),
            ];
        }

        return $result;
    }

    /** @return list<array<string,mixed>> */
    private function themeSections(): array
    {
        $definitions = HomepageSectionRegistry::definitions();
        $theme = $this->themes->current();
        $manifest = is_array($theme['manifest'] ?? null) ? $theme['manifest'] : [];
        $homepage = is_array($manifest['homepage'] ?? null) ? $manifest['homepage'] : [];

        $preset = is_array($homepage['preset'] ?? null)
            ? array_values(array_filter($homepage['preset'], 'is_string'))
            : [];
        if ($preset === []) {
            $preset = HomepageSectionRegistry::defaultPreset();
        }

        $variants = is_array($homepage['variants'] ?? null) ? $homepage['variants'] : [];
        $defaults = is_array($homepage['defaults'] ?? null) ? $homepage['defaults'] : [];

        $order = [];
        foreach ($preset as $key) {
            if (isset($definitions[$key]) && !in_array($key, $order, true)) {
                $order[] = $key;
            }
        }
        foreach (array_keys($definitions) as $key) {
            if (!in_array($key, $order, true)) {
                $order[] = $key;
            }
        }

        $result = [];
        foreach ($order as $key) {
            $definition = $definitions[$key];
            $variant = is_string($variants[$key] ?? null) ? (string) $variants[$key] : '';
            if (!in_array($variant, $definition['variants'], true)) {
                $variant = (string) $definition['default_variant'];
            }

            $themeConfig = is_array($defaults[$key] ?? null) ? $defaults[$key] : [];
            if ($key === 'hero') {
                // Theme presets are reusable product templates, not a second
                // merchant identity. Honor the installed customer site name
                // unless they explicitly saved a homepage-builder override.
                $siteName = trim((string) ($this->settings->get('site', 'name', '') ?? ''));
                if ($siteName !== '') {
                    $themeConfig['eyebrow'] = $siteName;
                }
                $legacyTitle = trim((string) ($this->settings->get('appearance', 'hero_title', '') ?? ''));
                $legacyText = trim((string) ($this->settings->get('appearance', 'hero_text', '') ?? ''));
                if ($legacyTitle !== '') {
                    $themeConfig['title'] = $legacyTitle;
                }
                if ($legacyText !== '') {
                    $themeConfig['subtitle'] = $legacyText;
                }
            }

            $result[] = [
                'key' => $key,
                'label' => (string) $definition['label'],
                'enabled' => in_array($key, $preset, true),
                'variant' => $variant,
                'config' => $this->normalizeConfig($key, $themeConfig, false),
            ];
        }

        return $result;
    }

    /** @param array<string,mixed> $input
     *  @return array<string,mixed>
     */
    private function normalizeConfig(string $sectionKey, array $input, bool $strict): array
    {
        $definition = HomepageSectionRegistry::definition($sectionKey);
        if ($definition === null || !is_array($definition['config'] ?? null)) {
            return [];
        }

        $result = [];
        foreach ($definition['config'] as $key => $schema) {
            if (!is_string($key) || !is_array($schema)) {
                continue;
            }
            $value = array_key_exists($key, $input)
                ? $input[$key]
                : (($strict && (string) ($schema['type'] ?? '') === 'toggle') ? false : ($schema['default'] ?? ''));
            try {
                $result[$key] = $this->normalizeField($value, $schema);
            } catch (\InvalidArgumentException $exception) {
                if ($strict) {
                    throw new \InvalidArgumentException(
                        $sectionKey . '.' . $key . ': ' . $exception->getMessage()
                    );
                }
                $result[$key] = $schema['default'] ?? '';
            }
        }

        return $result;
    }

    /** @param array<string,mixed> $schema */
    private function normalizeField(mixed $value, array $schema): mixed
    {
        $type = (string) ($schema['type'] ?? 'text');

        if ($type === 'toggle') {
            return $value === true || (string) $value === '1';
        }

        if ($type === 'number') {
            $number = is_numeric($value) ? (int) $value : (int) ($schema['default'] ?? 0);
            return max((int) ($schema['min'] ?? PHP_INT_MIN), min((int) ($schema['max'] ?? PHP_INT_MAX), $number));
        }

        $string = is_scalar($value) ? trim((string) $value) : '';
        $max = max(1, (int) ($schema['max'] ?? 2000));
        if (mb_strlen($string) > $max) {
            $string = mb_substr($string, 0, $max);
        }

        if ($type === 'enum') {
            $options = is_array($schema['options'] ?? null) ? $schema['options'] : [];
            if (!in_array($string, $options, true)) {
                throw new \InvalidArgumentException('Geçersiz seçenek.');
            }
            return $string;
        }

        if ($type === 'url') {
            if ($string === '') {
                return '';
            }
            if (
                (str_starts_with($string, '/') && !str_starts_with($string, '//'))
                || (
                    filter_var($string, FILTER_VALIDATE_URL) !== false
                    && in_array(strtolower((string) parse_url($string, PHP_URL_SCHEME)), ['http', 'https'], true)
                )
            ) {
                return $string;
            }
            throw new \InvalidArgumentException('URL yalnız relative, HTTP veya HTTPS olabilir.');
        }

        if ($type === 'rich_html') {
            return $this->sanitizer->sanitize($string);
        }

        return $string;
    }

    /** @param array<string,mixed> $config
     *  @return array<string,mixed>
     */
    private function sectionData(string $key, array $config): array
    {
        return match ($key) {
            'announcement' => ['announcement' => $this->activeAnnouncement()],
            'hero' => ['server' => $this->primaryServer()],
            'server_status' => [],
            'server_ip' => ['server' => $this->primaryServer()],
            'discord' => ['guild_id' => trim((string) ($this->settings->get('social', 'discord_guild_id', '') ?? ''))],
            'featured_news' => ['posts' => $this->news((int) ($config['limit'] ?? 3))],
            'latest_news' => ['posts' => $this->news((int) ($config['limit'] ?? 6))],
            'featured_products' => ['products' => $this->products((int) ($config['limit'] ?? 4))],
            'store_categories' => ['categories' => $this->categories((int) ($config['limit'] ?? 8))],
            'campaigns' => ['campaigns' => $this->campaigns((int) ($config['limit'] ?? 3))],
            'staff' => ['members' => $this->staff((int) ($config['limit'] ?? 6), (string) ($config['role_keys'] ?? 'administrator'))],
            'statistics' => ['stats' => $this->statistics(), 'discord' => [
                'url' => trim((string) ($this->settings->get('social', 'discord_url', '') ?? '')),
                'guild_id' => trim((string) ($this->settings->get('social', 'discord_guild_id', '') ?? '')),
            ]],
            'social', 'custom', 'footer_cta' => [],
            default => [],
        };
    }

    /** @return array<string,mixed>|null */
    private function activeAnnouncement(): ?array
    {
        $row = $this->row(
            "SELECT slug, title, body_html, level
             FROM content_announcements
             WHERE status = 'published'
               AND (published_at IS NULL OR published_at <= UTC_TIMESTAMP())
               AND (starts_at IS NULL OR starts_at <= UTC_TIMESTAMP())
               AND (ends_at IS NULL OR ends_at >= UTC_TIMESTAMP())
             ORDER BY COALESCE(published_at, created_at) DESC, id DESC
             LIMIT 1"
        );
        if ($row !== null) {
            $row['plain_text'] = $this->sanitizer->plainText((string) ($row['body_html'] ?? ''));
        }
        return $row;
    }

    /** @return array<string,mixed>|null */
    private function primaryServer(): ?array
    {
        $row = $this->row(
            "SELECT name, slug, host, port, health_status, last_latency_ms,
                    online_players, max_players, last_checked_at
             FROM minecraft_servers
             WHERE enabled = 1 AND is_public = 1
             ORDER BY is_primary DESC, id ASC
             LIMIT 1"
        );
        if ($row === null) {
            return null;
        }
        $host = trim((string) ($row['host'] ?? ''));
        $port = (int) ($row['port'] ?? 25565);
        $row['address'] = $host === '' ? '' : $host . ($port !== 25565 ? ':' . $port : '');
        return $row;
    }

    /** @return list<array<string,mixed>> */
    private function news(int $limit): array
    {
        $limit = max(1, min(12, $limit));
        $rows = $this->rows(
            "SELECT p.slug, p.title, p.excerpt, p.cover_image_url, p.published_at,
                    c.name AS category_name, c.slug AS category_slug
             FROM content_posts p
             LEFT JOIN content_news_categories c ON c.id = p.category_id
             WHERE p.status = 'published'
               AND p.published_at IS NOT NULL
               AND p.published_at <= UTC_TIMESTAMP()
             ORDER BY p.published_at DESC, p.id DESC
             LIMIT " . $limit
        );
        return $rows;
    }

    /** @return list<array<string,mixed>> */
    private function products(int $limit): array
    {
        $limit = max(1, min(12, $limit));
        $rows = $this->rows(
            "SELECT p.slug, p.name, p.short_description, p.base_price_minor,
                    p.compare_at_minor, p.currency, p.stock_mode, p.stock_quantity,
                    c.name AS category_name,
                    (SELECT image_url FROM store_product_images i
                     WHERE i.product_id = p.id
                     ORDER BY i.sort_order ASC, i.id ASC LIMIT 1) AS cover_image
             FROM store_products p
             JOIN store_categories c ON c.id = p.category_id
             WHERE p.status = 'active'
               AND c.is_active = 1
               AND (p.published_at IS NULL OR p.published_at <= UTC_TIMESTAMP())
             ORDER BY p.is_featured DESC, p.id DESC
             LIMIT " . $limit
        );
        foreach ($rows as &$row) {
            $currency = strtoupper((string) ($row['currency'] ?? 'TRY'));
            $row['formatted_price'] = number_format(((int) ($row['base_price_minor'] ?? 0)) / 100, 2, ',', '.') . ' ' . $currency;
        }
        unset($row);
        return $rows;
    }

    /** @return list<array<string,mixed>> */
    private function categories(int $limit): array
    {
        $limit = max(1, min(16, $limit));
        return $this->rows(
            "SELECT name, slug, description, image_url
             FROM store_categories
             WHERE is_active = 1
             ORDER BY sort_order ASC, name ASC, id ASC
             LIMIT " . $limit
        );
    }

    /** @return list<array<string,mixed>> */
    private function campaigns(int $limit): array
    {
        $limit = max(1, min(8, $limit));
        return $this->rows(
            "SELECT name, discount_type, discount_value, starts_at, ends_at
             FROM store_campaigns
             WHERE enabled = 1
               AND (starts_at IS NULL OR starts_at <= UTC_TIMESTAMP())
               AND (ends_at IS NULL OR ends_at >= UTC_TIMESTAMP())
             ORDER BY priority DESC, id DESC
             LIMIT " . $limit
        );
    }

    /** @return list<array<string,mixed>> */
    private function staff(int $limit, string $roleKeys): array
    {
        $limit = max(1, min(16, $limit));
        $requested = [];
        foreach (preg_split('/\s*,\s*/', strtolower($roleKeys)) ?: [] as $key) {
            if (preg_match('/^[a-z0-9_.-]{2,80}$/', $key) === 1) {
                $requested[] = $key;
            }
        }
        $requested = array_values(array_unique($requested));
        if ($requested === []) {
            $requested = ['administrator'];
        }

        $placeholders = implode(',', array_fill(0, count($requested), '?'));
        $statement = $this->pdo->prepare(
            "SELECT DISTINCT u.username, p.avatar_url, p.minecraft_username,
                    r.name AS role_name, r.role_key
             FROM users u
             JOIN user_roles ur ON ur.user_id = u.id
             JOIN roles r ON r.id = ur.role_id
             LEFT JOIN user_profiles p ON p.user_id = u.id
             WHERE u.status = 'active'
               AND (p.profile_public IS NULL OR p.profile_public = 1)
               AND r.role_key IN (" . $placeholders . ")
             ORDER BY r.name ASC, u.username ASC
             LIMIT " . $limit
        );
        $statement->execute($requested);
        return array_values(array_filter($statement->fetchAll(), 'is_array'));
    }

    /** @return array<string,int> */
    private function statistics(): array
    {
        return [
            'members_total' => (int) $this->pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
            'members' => (int) $this->pdo->query("SELECT COUNT(*) FROM users WHERE status = 'active'")->fetchColumn(),
            'products' => (int) $this->pdo->query("SELECT COUNT(*) FROM store_products WHERE status = 'active'")->fetchColumn(),
            'servers' => (int) $this->pdo->query("SELECT COUNT(*) FROM minecraft_servers WHERE is_public = 1 AND enabled = 1")->fetchColumn(),
        ];
    }

    /** @return array<string,mixed>|null */
    private function row(string $sql): ?array
    {
        if (array_key_exists($sql, $this->rowCache)) {
            return $this->rowCache[$sql];
        }

        $row = $this->pdo->query($sql)->fetch();
        $normalized = is_array($row) ? $row : null;
        $this->rowCache[$sql] = $normalized;
        return $normalized;
    }

    /** @return list<array<string,mixed>> */
    private function rows(string $sql): array
    {
        if (isset($this->rowsCache[$sql])) {
            return $this->rowsCache[$sql];
        }

        $normalized = array_values(array_filter($this->pdo->query($sql)->fetchAll(), 'is_array'));
        $this->rowsCache[$sql] = $normalized;
        return $normalized;
    }
}
