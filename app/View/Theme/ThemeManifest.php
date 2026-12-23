<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\View\Theme;

final readonly class ThemeManifest
{
    private const KEY_PATTERN = '/^[a-z][a-z0-9-]{1,63}$/';
    private const CAPABILITY_PATTERN = '/^[a-z][a-z0-9_.-]{1,80}$/';
    private const VIEW_PATTERN = '/^[a-z][a-z0-9_.-]{0,159}$/';

    /** @param array<string,list<string>> $assets
     *  @param list<string> $capabilities
     *  @param array<string,string> $viewOverrides
     *  @param array{header_variant:string,header_density:string,logo_variant:string,mega_menu:bool} $ui
     *  @param array{preset:list<string>,variants:array<string,string>,defaults:array<string,array<string,mixed>>} $homepage
     *  @param array{category_nav:string,artwork_ratio:string,desktop_columns:int,card_variant:string,featured_category:bool} $store
     *  @param array{listing_variant:string,card_variant:string,featured_article:bool,announcement_variant:string} $content
     *  @param array{layout:string,visual:string,show_brand_panel:bool} $auth
     *  @param array{hero_variant:string,stats_variant:string,avatar_shape:string,minecraft_visual:bool} $profile
     *  @param array{layout:string,group_by_date:bool} $notifications
     *  @param array{layout:string,thread_variant:string} $applications
     *  @param array{layout:string,max_width:string} $legal
     */
    private function __construct(
        public string $directory,
        public int $schemaVersion,
        public string $key,
        public string $name,
        public string $version,
        public string $author,
        public string $description,
        public string $license,
        public string $minCoreVersion,
        public ?string $maxCoreVersion,
        public ?string $compatibleCore,
        public array $assets,
        public string $preview,
        public string $settingsSchema,
        public array $capabilities,
        public array $viewOverrides,
        public array $ui,
        public array $homepage,
        public array $store,
        public array $content,
        public array $auth,
        public array $profile,
        public array $notifications,
        public array $applications,
        public array $legal,
    ) {
    }

    public static function load(string $directory, string $coreVersion): self
    {
        $realDirectory = realpath($directory);
        if ($realDirectory === false || !is_dir($realDirectory)) {
            throw new \InvalidArgumentException('Theme directory is missing.');
        }

        $manifestPath = $realDirectory . '/theme.json';
        if (!is_file($manifestPath)) {
            throw new \InvalidArgumentException('Theme manifest is missing.');
        }

        try {
            $decoded = json_decode(
                (string) file_get_contents($manifestPath),
                true,
                64,
                JSON_THROW_ON_ERROR
            );
        } catch (\JsonException) {
            throw new \InvalidArgumentException('Theme manifest JSON is invalid.');
        }

        if (!is_array($decoded)) {
            throw new \InvalidArgumentException('Theme manifest must be an object.');
        }

        $required = [
            'schema_version','key','name','version','author','description','license',
            'min_core_version','assets','preview','settings_schema','capabilities','view_overrides',
        ];
        foreach ($required as $field) {
            if (!array_key_exists($field, $decoded)) {
                throw new \InvalidArgumentException('Theme manifest field is missing: ' . $field);
            }
        }

        $schemaVersion = filter_var($decoded['schema_version'], FILTER_VALIDATE_INT);
        if ($schemaVersion !== 1) {
            throw new \InvalidArgumentException('Unsupported theme manifest schema.');
        }

        $key = self::string($decoded, 'key');
        if (preg_match(self::KEY_PATTERN, $key) !== 1) {
            throw new \InvalidArgumentException('Theme key is invalid.');
        }

        if (basename($realDirectory) !== $key) {
            throw new \InvalidArgumentException('Theme directory must match manifest key.');
        }

        $version = self::semver(self::string($decoded, 'version'), 'theme version');
        $minCore = self::semver(self::string($decoded, 'min_core_version'), 'minimum core version');
        $maxCore = isset($decoded['max_core_version']) && $decoded['max_core_version'] !== ''
            ? self::semver((string) $decoded['max_core_version'], 'maximum core version')
            : null;
        $compatibleCore = isset($decoded['compatible_core']) && is_string($decoded['compatible_core'])
            ? trim($decoded['compatible_core'])
            : null;

        if ($maxCore === null && ($compatibleCore === null || $compatibleCore === '')) {
            throw new \InvalidArgumentException('Theme must define max_core_version or compatible_core.');
        }

        if (version_compare($coreVersion, $minCore, '<')) {
            throw new \InvalidArgumentException('Theme requires a newer core version.');
        }
        if ($maxCore !== null && version_compare($coreVersion, $maxCore, '>')) {
            throw new \InvalidArgumentException('Theme is not compatible with this core version.');
        }
        if ($maxCore === null && !self::compatibleCoreMatches($coreVersion, (string) $compatibleCore)) {
            throw new \InvalidArgumentException('Theme compatible_core does not include this core version.');
        }

        $preview = self::safeRelativePath(self::string($decoded, 'preview'));
        $settingsSchema = self::safeRelativePath(self::string($decoded, 'settings_schema'));
        if (!is_file($realDirectory . '/' . $preview) || is_link($realDirectory . '/' . $preview)) {
            throw new \InvalidArgumentException('Theme preview is missing.');
        }
        if (!is_file($realDirectory . '/' . $settingsSchema) || is_link($realDirectory . '/' . $settingsSchema)) {
            throw new \InvalidArgumentException('Theme settings schema is missing.');
        }

        try {
            $settingsDecoded = json_decode(
                (string) file_get_contents($realDirectory . '/' . $settingsSchema),
                true,
                64,
                JSON_THROW_ON_ERROR
            );
        } catch (\JsonException) {
            throw new \InvalidArgumentException('Theme settings schema JSON is invalid.');
        }
        if (!is_array($settingsDecoded) || ($settingsDecoded['schema_version'] ?? null) !== 1) {
            throw new \InvalidArgumentException('Unsupported theme settings schema.');
        }

        $assets = self::assets($decoded['assets']);
        foreach ($assets as $paths) {
            foreach ($paths as $asset) {
                if (!is_file($realDirectory . '/' . $asset) || is_link($realDirectory . '/' . $asset)) {
                    throw new \InvalidArgumentException('Declared theme asset is missing.');
                }
            }
        }

        $capabilities = self::capabilities($decoded['capabilities']);
        $viewOverrides = self::viewOverrides($decoded['view_overrides']);
        $ui = self::ui($decoded['ui'] ?? []);
        $homepage = self::homepage($decoded['homepage'] ?? []);
        $store = self::store($decoded['store'] ?? []);
        $content = self::content($decoded['content'] ?? []);
        $auth = self::auth($decoded['auth'] ?? []);
        $profile = self::profile($decoded['profile'] ?? []);
        $notifications = self::notifications($decoded['notifications'] ?? []);
        $applications = self::applications($decoded['applications'] ?? []);
        $legal = self::legal($decoded['legal'] ?? []);
        foreach ($viewOverrides as $override) {
            if (!is_file($realDirectory . '/' . $override) || is_link($realDirectory . '/' . $override)) {
                throw new \InvalidArgumentException('Declared theme view override is missing.');
            }
        }

        return new self(
            $realDirectory,
            $schemaVersion,
            $key,
            self::string($decoded, 'name'),
            $version,
            self::string($decoded, 'author'),
            self::string($decoded, 'description'),
            self::string($decoded, 'license'),
            $minCore,
            $maxCore,
            $compatibleCore,
            $assets,
            $preview,
            $settingsSchema,
            $capabilities,
            $viewOverrides,
            $ui,
            $homepage,
            $store,
            $content,
            $auth,
            $profile,
            $notifications,
            $applications,
            $legal,
        );
    }

    public function supports(string $capability): bool
    {
        return in_array($capability, $this->capabilities, true);
    }

    /** @return list<string> */
    public function assetGroup(string $group): array
    {
        return $this->assets[$group] ?? [];
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'schema_version' => $this->schemaVersion,
            'key' => $this->key,
            'name' => $this->name,
            'version' => $this->version,
            'author' => $this->author,
            'description' => $this->description,
            'license' => $this->license,
            'min_core_version' => $this->minCoreVersion,
            'max_core_version' => $this->maxCoreVersion,
            'compatible_core' => $this->compatibleCore,
            'assets' => $this->assets,
            'preview' => $this->preview,
            'settings_schema' => $this->settingsSchema,
            'capabilities' => $this->capabilities,
            'view_overrides' => $this->viewOverrides,
            'ui' => $this->ui,
            'homepage' => $this->homepage,
            'store' => $this->store,
            'content' => $this->content,
            'auth' => $this->auth,
            'profile' => $this->profile,
            'notifications' => $this->notifications,
            'applications' => $this->applications,
            'legal' => $this->legal,
        ];
    }

    /** @param array<string,mixed> $source */
    private static function string(array $source, string $field): string
    {
        $value = $source[$field] ?? null;
        if (!is_string($value) || trim($value) === '') {
            throw new \InvalidArgumentException('Theme manifest field must be a non-empty string: ' . $field);
        }
        return trim($value);
    }

    private static function semver(string $value, string $label): string
    {
        $value = trim($value);
        if (preg_match('/^\d+\.\d+\.\d+(?:-[0-9A-Za-z.-]+)?$/', $value) !== 1) {
            throw new \InvalidArgumentException('Invalid ' . $label . '.');
        }
        return $value;
    }

    private static function compatibleCoreMatches(string $core, string $constraint): bool
    {
        $constraint = trim($constraint);
        if ($constraint === '') {
            return false;
        }

        foreach (preg_split('/\s*,\s*/', $constraint) ?: [] as $part) {
            if ($part === '') {
                continue;
            }
            if (preg_match('/^(\d+)\.(\d+)\.x$/', $part, $m) === 1) {
                if (str_starts_with($core, $m[1] . '.' . $m[2] . '.')) {
                    return true;
                }
                continue;
            }
            if (preg_match('/^\d+\.\d+\.\d+$/', $part) === 1 && version_compare($core, $part, '==')) {
                return true;
            }
        }

        return false;
    }

    /** @return array<string,list<string>> */
    private static function assets(mixed $value): array
    {
        if (!is_array($value)) {
            throw new \InvalidArgumentException('Theme assets must be an object.');
        }

        $result = [];
        foreach ($value as $group => $paths) {
            if (!is_string($group) || preg_match('/^[a-z][a-z0-9_-]{1,40}$/', $group) !== 1 || !is_array($paths)) {
                throw new \InvalidArgumentException('Theme asset group is invalid.');
            }
            $result[$group] = [];
            foreach ($paths as $path) {
                if (!is_string($path)) {
                    throw new \InvalidArgumentException('Theme asset path is invalid.');
                }
                $safe = self::safeRelativePath($path);
                if (!str_starts_with($safe, 'assets/')) {
                    throw new \InvalidArgumentException('Theme assets must live under assets/.');
                }
                $result[$group][] = $safe;
            }
        }
        return $result;
    }

    /** @return list<string> */
    private static function capabilities(mixed $value): array
    {
        if (!is_array($value)) {
            throw new \InvalidArgumentException('Theme capabilities must be an array.');
        }

        $result = [];
        foreach ($value as $capability) {
            if (!is_string($capability) || preg_match(self::CAPABILITY_PATTERN, $capability) !== 1) {
                throw new \InvalidArgumentException('Theme capability is invalid.');
            }
            $result[] = $capability;
        }
        return array_values(array_unique($result));
    }

    /** @return array<string,string> */
    private static function viewOverrides(mixed $value): array
    {
        if (!is_array($value)) {
            throw new \InvalidArgumentException('Theme view_overrides must be an object.');
        }

        $result = [];
        foreach ($value as $view => $path) {
            if (
                !is_string($view)
                || preg_match(self::VIEW_PATTERN, $view) !== 1
                || str_starts_with($view, 'admin.')
                || $view === 'layouts.admin'
                || !is_string($path)
            ) {
                throw new \InvalidArgumentException('Theme view override is invalid.');
            }

            $safe = self::safeRelativePath($path);
            if (!str_starts_with($safe, 'views/') || !str_ends_with($safe, '.php')) {
                throw new \InvalidArgumentException('Theme view overrides must be PHP files under views/.');
            }
            $result[$view] = $safe;
        }
        return $result;
    }

    /** @return array{header_variant:string,header_density:string,logo_variant:string,mega_menu:bool} */
    private static function ui(mixed $value): array
    {
        if ($value === null) {
            $value = [];
        }
        if (!is_array($value)) {
            throw new \InvalidArgumentException('Theme ui must be an object.');
        }

        $headerVariant = $value['header_variant'] ?? 'sticky';
        if (!is_string($headerVariant) || !in_array($headerVariant, ['sticky', 'solid', 'transparent'], true)) {
            throw new \InvalidArgumentException('Theme header_variant is invalid.');
        }

        $headerDensity = $value['header_density'] ?? 'comfortable';
        if (!is_string($headerDensity) || !in_array($headerDensity, ['comfortable', 'compact'], true)) {
            throw new \InvalidArgumentException('Theme header_density is invalid.');
        }

        $logoVariant = $value['logo_variant'] ?? 'auto';
        if (!is_string($logoVariant) || !in_array($logoVariant, ['auto', 'light', 'dark', 'text'], true)) {
            throw new \InvalidArgumentException('Theme logo_variant is invalid.');
        }

        $megaMenu = $value['mega_menu'] ?? false;
        if (!is_bool($megaMenu)) {
            throw new \InvalidArgumentException('Theme mega_menu must be boolean.');
        }

        return [
            'header_variant' => $headerVariant,
            'header_density' => $headerDensity,
            'logo_variant' => $logoVariant,
            'mega_menu' => $megaMenu,
        ];
    }

    /** @return array{preset:list<string>,variants:array<string,string>,defaults:array<string,array<string,mixed>>} */
    private static function homepage(mixed $value): array
    {
        if ($value === null || $value === []) {
            return ['preset' => [], 'variants' => [], 'defaults' => []];
        }
        if (!is_array($value)) {
            throw new \InvalidArgumentException('Theme homepage must be an object.');
        }

        $presetValue = $value['preset'] ?? [];
        if (!is_array($presetValue) || count($presetValue) > 40) {
            throw new \InvalidArgumentException('Theme homepage preset is invalid.');
        }
        $preset = [];
        foreach ($presetValue as $key) {
            if (!is_string($key) || preg_match('/^[a-z][a-z0-9_]{1,60}$/', $key) !== 1) {
                throw new \InvalidArgumentException('Theme homepage section key is invalid.');
            }
            if (!in_array($key, $preset, true)) {
                $preset[] = $key;
            }
        }

        $variantValue = $value['variants'] ?? [];
        if (!is_array($variantValue) || count($variantValue) > 40) {
            throw new \InvalidArgumentException('Theme homepage variants are invalid.');
        }
        $variants = [];
        foreach ($variantValue as $key => $variant) {
            if (
                !is_string($key)
                || preg_match('/^[a-z][a-z0-9_]{1,60}$/', $key) !== 1
                || !is_string($variant)
                || preg_match('/^[a-z][a-z0-9-]{1,60}$/', $variant) !== 1
            ) {
                throw new \InvalidArgumentException('Theme homepage variant is invalid.');
            }
            $variants[$key] = $variant;
        }

        $defaultValue = $value['defaults'] ?? [];
        if (!is_array($defaultValue) || count($defaultValue) > 40) {
            throw new \InvalidArgumentException('Theme homepage defaults are invalid.');
        }
        $defaults = [];
        foreach ($defaultValue as $sectionKey => $config) {
            if (
                !is_string($sectionKey)
                || preg_match('/^[a-z][a-z0-9_]{1,60}$/', $sectionKey) !== 1
                || !is_array($config)
                || count($config) > 50
            ) {
                throw new \InvalidArgumentException('Theme homepage defaults section is invalid.');
            }
            $defaults[$sectionKey] = [];
            foreach ($config as $configKey => $configValue) {
                if (
                    !is_string($configKey)
                    || preg_match('/^[a-z][a-z0-9_]{1,80}$/', $configKey) !== 1
                    || (!is_scalar($configValue) && $configValue !== null)
                ) {
                    throw new \InvalidArgumentException('Theme homepage default value is invalid.');
                }
                if (is_string($configValue) && mb_strlen($configValue) > 12000) {
                    throw new \InvalidArgumentException('Theme homepage default string is too long.');
                }
                $defaults[$sectionKey][$configKey] = $configValue;
            }
        }

        return [
            'preset' => $preset,
            'variants' => $variants,
            'defaults' => $defaults,
        ];
    }

    /** @return array{category_nav:string,artwork_ratio:string,desktop_columns:int,card_variant:string,featured_category:bool} */
    private static function store(mixed $value): array
    {
        if ($value === null || $value === []) {
            return [
                'category_nav' => 'sidebar',
                'artwork_ratio' => '1:1',
                'desktop_columns' => 4,
                'card_variant' => 'elevated',
                'featured_category' => false,
            ];
        }
        if (!is_array($value)) {
            throw new \InvalidArgumentException('Theme store must be an object.');
        }

        $categoryNav = $value['category_nav'] ?? 'sidebar';
        if (!is_string($categoryNav) || !in_array($categoryNav, ['chips', 'sidebar'], true)) {
            throw new \InvalidArgumentException('Theme store category_nav is invalid.');
        }

        $artworkRatio = $value['artwork_ratio'] ?? '1:1';
        if (!is_string($artworkRatio) || !in_array($artworkRatio, ['16:9', '4:3', '1:1', '3:4'], true)) {
            throw new \InvalidArgumentException('Theme store artwork_ratio is invalid.');
        }

        $desktopColumns = filter_var($value['desktop_columns'] ?? 4, FILTER_VALIDATE_INT);
        if (!in_array($desktopColumns, [3, 4], true)) {
            throw new \InvalidArgumentException('Theme store desktop_columns must be 3 or 4.');
        }

        $cardVariant = $value['card_variant'] ?? 'elevated';
        if (!is_string($cardVariant) || !in_array($cardVariant, ['elevated', 'flat', 'outline'], true)) {
            throw new \InvalidArgumentException('Theme store card_variant is invalid.');
        }

        $featuredCategory = $value['featured_category'] ?? false;
        if (!is_bool($featuredCategory)) {
            throw new \InvalidArgumentException('Theme store featured_category must be boolean.');
        }

        return [
            'category_nav' => $categoryNav,
            'artwork_ratio' => $artworkRatio,
            'desktop_columns' => $desktopColumns,
            'card_variant' => $cardVariant,
            'featured_category' => $featuredCategory,
        ];
    }

    /** @return array{listing_variant:string,card_variant:string,featured_article:bool,announcement_variant:string} */
    private static function content(mixed $value): array
    {
        if ($value === null || $value === []) {
            return [
                'listing_variant' => 'editorial',
                'card_variant' => 'elevated',
                'featured_article' => true,
                'announcement_variant' => 'stacked',
            ];
        }
        if (!is_array($value)) {
            throw new \InvalidArgumentException('Theme content must be an object.');
        }

        $listing = $value['listing_variant'] ?? 'editorial';
        if (!is_string($listing) || !in_array($listing, ['editorial', 'cards', 'compact'], true)) {
            throw new \InvalidArgumentException('Theme content listing_variant is invalid.');
        }

        $card = $value['card_variant'] ?? 'elevated';
        if (!is_string($card) || !in_array($card, ['elevated', 'outline', 'minimal'], true)) {
            throw new \InvalidArgumentException('Theme content card_variant is invalid.');
        }

        $featured = $value['featured_article'] ?? true;
        if (!is_bool($featured)) {
            throw new \InvalidArgumentException('Theme content featured_article must be boolean.');
        }

        $announcement = $value['announcement_variant'] ?? 'stacked';
        if (!is_string($announcement) || !in_array($announcement, ['stacked', 'banner'], true)) {
            throw new \InvalidArgumentException('Theme content announcement_variant is invalid.');
        }

        return [
            'listing_variant' => $listing,
            'card_variant' => $card,
            'featured_article' => $featured,
            'announcement_variant' => $announcement,
        ];
    }

    /** @return array{layout:string,visual:string,show_brand_panel:bool} */
    private static function auth(mixed $value): array
    {
        if ($value === null || $value === []) {
            return ['layout' => 'centered', 'visual' => 'minimal', 'show_brand_panel' => false];
        }
        if (!is_array($value)) {
            throw new \InvalidArgumentException('Theme auth must be an object.');
        }
        $layout = $value['layout'] ?? 'centered';
        if (!is_string($layout) || !in_array($layout, ['centered', 'split'], true)) {
            throw new \InvalidArgumentException('Theme auth layout is invalid.');
        }
        $visual = $value['visual'] ?? 'minimal';
        if (!is_string($visual) || !in_array($visual, ['minimal', 'network', 'artwork'], true)) {
            throw new \InvalidArgumentException('Theme auth visual is invalid.');
        }
        $showBrandPanel = $value['show_brand_panel'] ?? ($layout === 'split');
        if (!is_bool($showBrandPanel)) {
            throw new \InvalidArgumentException('Theme auth show_brand_panel must be boolean.');
        }
        return ['layout' => $layout, 'visual' => $visual, 'show_brand_panel' => $showBrandPanel];
    }

    /** @return array{hero_variant:string,stats_variant:string,avatar_shape:string,minecraft_visual:bool} */
    private static function profile(mixed $value): array
    {
        if ($value === null || $value === []) {
            return ['hero_variant' => 'compact', 'stats_variant' => 'grid', 'avatar_shape' => 'round', 'minecraft_visual' => true];
        }
        if (!is_array($value)) {
            throw new \InvalidArgumentException('Theme profile must be an object.');
        }
        $hero = $value['hero_variant'] ?? 'compact';
        if (!is_string($hero) || !in_array($hero, ['compact', 'banner', 'character'], true)) {
            throw new \InvalidArgumentException('Theme profile hero_variant is invalid.');
        }
        $stats = $value['stats_variant'] ?? 'grid';
        if (!is_string($stats) || !in_array($stats, ['grid', 'inline'], true)) {
            throw new \InvalidArgumentException('Theme profile stats_variant is invalid.');
        }
        $avatar = $value['avatar_shape'] ?? 'round';
        if (!is_string($avatar) || !in_array($avatar, ['round', 'rounded', 'square'], true)) {
            throw new \InvalidArgumentException('Theme profile avatar_shape is invalid.');
        }
        $minecraft = $value['minecraft_visual'] ?? true;
        if (!is_bool($minecraft)) {
            throw new \InvalidArgumentException('Theme profile minecraft_visual must be boolean.');
        }
        return ['hero_variant' => $hero, 'stats_variant' => $stats, 'avatar_shape' => $avatar, 'minecraft_visual' => $minecraft];
    }

    /** @return array{layout:string,group_by_date:bool} */
    private static function notifications(mixed $value): array
    {
        if ($value === null || $value === []) {
            return ['layout' => 'split', 'group_by_date' => true];
        }
        if (!is_array($value)) {
            throw new \InvalidArgumentException('Theme notifications must be an object.');
        }
        $layout = $value['layout'] ?? 'split';
        if (!is_string($layout) || !in_array($layout, ['split', 'single'], true)) {
            throw new \InvalidArgumentException('Theme notifications layout is invalid.');
        }
        $group = $value['group_by_date'] ?? true;
        if (!is_bool($group)) {
            throw new \InvalidArgumentException('Theme notifications group_by_date must be boolean.');
        }
        return ['layout' => $layout, 'group_by_date' => $group];
    }

    /** @return array{layout:string,thread_variant:string} */
    private static function applications(mixed $value): array
    {
        if ($value === null || $value === []) {
            return ['layout' => 'grid', 'thread_variant' => 'cards'];
        }
        if (!is_array($value)) {
            throw new \InvalidArgumentException('Theme applications must be an object.');
        }
        $layout = $value['layout'] ?? 'grid';
        if (!is_string($layout) || !in_array($layout, ['grid', 'list'], true)) {
            throw new \InvalidArgumentException('Theme applications layout is invalid.');
        }
        $thread = $value['thread_variant'] ?? 'cards';
        if (!is_string($thread) || !in_array($thread, ['cards', 'timeline'], true)) {
            throw new \InvalidArgumentException('Theme applications thread_variant is invalid.');
        }
        return ['layout' => $layout, 'thread_variant' => $thread];
    }

    /** @return array{layout:string,max_width:string} */
    private static function legal(mixed $value): array
    {
        if ($value === null || $value === []) {
            return ['layout' => 'document', 'max_width' => 'readable'];
        }
        if (!is_array($value)) {
            throw new \InvalidArgumentException('Theme legal must be an object.');
        }
        $layout = $value['layout'] ?? 'document';
        if (!is_string($layout) || !in_array($layout, ['document', 'card'], true)) {
            throw new \InvalidArgumentException('Theme legal layout is invalid.');
        }
        $width = $value['max_width'] ?? 'readable';
        if (!is_string($width) || !in_array($width, ['readable', 'wide'], true)) {
            throw new \InvalidArgumentException('Theme legal max_width is invalid.');
        }
        return ['layout' => $layout, 'max_width' => $width];
    }

    private static function safeRelativePath(string $path): string
    {
        $path = str_replace('\\', '/', trim($path));
        if (
            $path === ''
            || str_contains($path, "\0")
            || str_starts_with($path, '/')
            || preg_match('/^[A-Za-z]:\//', $path) === 1
        ) {
            throw new \InvalidArgumentException('Theme path is invalid.');
        }

        $parts = explode('/', $path);
        foreach ($parts as $part) {
            if ($part === '' || $part === '.' || $part === '..') {
                throw new \InvalidArgumentException('Theme path traversal is not allowed.');
            }
        }

        return implode('/', $parts);
    }
}

