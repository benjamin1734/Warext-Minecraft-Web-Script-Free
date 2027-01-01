<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Admin;

use Warext\MinecraftWeb\Repositories\AdminOperationsRepository;
use Warext\MinecraftWeb\Repositories\SettingsRepository;
use Warext\MinecraftWeb\Services\AuditService;
use Warext\MinecraftWeb\Services\Theme\ThemePackageManager;
use Warext\MinecraftWeb\Services\Theme\ThemeStudioService;
use Warext\MinecraftWeb\Support\RuntimeRequirements;
use Warext\MinecraftWeb\View\ThemeManager;

final class AdminOperationsService
{
    /** @var array<string,list<string>> */
    private const EDITABLE_SETTINGS = [
        'registration' => ['enabled', 'email_verification', 'terms_required'],
        'social' => ['discord_url', 'discord_guild_id', 'facebook_url', 'twitter_url', 'youtube_url', 'instagram_url', 'tiktok_url'],
        'security' => ['login_max_attempts', 'login_window_seconds', 'remember_days'],
        'cloudflare' => ['trusted_proxy_cidrs'],
        'appearance' => ['site_name', 'brand_short', 'tagline', 'logo_url', 'logo_light_url', 'logo_dark_url', 'favicon_url', 'server_icon_url', 'hero_title', 'hero_text'],
        'minecraft' => ['status_label'],
        'store' => ['tax_rate_percent'],
        'admin' => ['dashboard_recent_limit', 'log_view_limit'],
    ];

    public function __construct(
        private readonly \PDO $pdo,
        private readonly AdminOperationsRepository $repository,
        private readonly SettingsRepository $settings,
        private readonly ThemeManager $themes,
        private readonly AuditService $audit,
        private readonly string $basePath,
        private readonly ?ThemePackageManager $themePackages = null,
        private readonly ?ThemeStudioService $themeStudio = null
    ) {
    }

    /**
     * @param list<string>|null $allowedTypes
     * @return array<string,mixed>
     */
    public function dashboard(
        string $query = '',
        string $type = 'all',
        string $status = '',
        ?array $allowedTypes = null,
        int $trendDays = 7
    ): array
    {
        $recentLimit = max(3, min(20, $this->settings->int('admin', 'dashboard_recent_limit', 8)));

        return [
            'stats' => $this->repository->dashboardStats(),
            'trends' => $this->repository->dashboardTrends($trendDays),
            'recentAudit' => $this->repository->recentAudit($recentLimit),
            'searchResults' => $this->repository->search($query, $type, $status, $allowedTypes),
        ];
    }

    /** @return list<array<string,mixed>> */
    public function audit(string $query, string $action, string $actor): array
    {
        return $this->repository->auditLogs(
            trim($query),
            trim($action),
            trim($actor),
            200
        );
    }

    /** @return list<array<string,mixed>> */
    public function logs(string $query = '', string $level = ''): array
    {
        $limit = max(20, min(1000, $this->settings->int('admin', 'log_view_limit', 200)));
        $rawRows = [];
        foreach (['app.log', 'php-error.log', 'installer-diagnostics.log'] as $name) {
            $file = $this->basePath . '/storage/logs/' . $name;
            if (!is_file($file)) {
                continue;
            }
            $lines = @file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if (!is_array($lines)) {
                continue;
            }
            foreach (array_slice($lines, -$limit * 3) as $line) {
                $row = json_decode($line, true);
                if (!is_array($row)) {
                    continue;
                }
                $rawRows[] = [
                    'time' => (string) ($row['time'] ?? ''),
                    'level' => strtoupper((string) ($row['level'] ?? $this->phpLogLevel((string) ($row['type'] ?? '')))),
                    'message' => (string) ($row['message'] ?? ''),
                    'context' => is_array($row['context'] ?? null) ? $row['context'] : [],
                ];
            }
        }

        usort($rawRows, static fn(array $a, array $b): int => strcmp((string) $b['time'], (string) $a['time']));
        $result = [];
        foreach ($rawRows as $row) {
            if ($level !== '' && $row['level'] !== strtoupper($level)) {
                continue;
            }
            if ($query !== '' && !str_contains(mb_strtolower((string) $row['message']), mb_strtolower($query))) {
                continue;
            }
            $result[] = $row;
            if (count($result) >= $limit) {
                break;
            }
        }

        return $result;
    }

    private function phpLogLevel(string $type): string
    {
        return str_contains(strtolower($type), 'warning') ? 'WARNING' : 'ERROR';
    }

    /** @return array<string,mixed> */
    public function health(): array
    {
        $checks = [
            'php_runtime' => RuntimeRequirements::phpSupported(),
            'database' => false,
            'storage_writable' => is_writable($this->basePath . '/storage'),
            'logs_writable' => is_writable($this->basePath . '/storage/logs'),
            'installed_lock' => is_file($this->basePath . '/storage/installed.lock'),
        ];

        try {
            $checks['database'] = $this->pdo->query('SELECT 1')->fetchColumn() == 1;
        } catch (\Throwable) {
            $checks['database'] = false;
        }

        foreach (['pdo_mysql', 'mbstring', 'openssl', 'curl', 'intl', 'sodium', 'zip'] as $extension) {
            $checks['ext_' . $extension] = extension_loaded($extension);
        }

        $stats = $this->repository->dashboardStats();

        return [
            'healthy' => !in_array(false, $checks, true),
            'checks' => $checks,
            'runtime' => [
                'php' => PHP_VERSION,
                'memory_limit' => (string) ini_get('memory_limit'),
                'upload_max_filesize' => (string) ini_get('upload_max_filesize'),
                'post_max_size' => (string) ini_get('post_max_size'),
            ],
            'queues' => [
                'minecraft_due' => $stats['queue_due'],
                'notification_failed' => $stats['failed_notifications'],
            ],
        ];
    }

    /** @return array<string,array<string,string>> */
    public function editableSettings(): array
    {
        $result = [];
        foreach (self::EDITABLE_SETTINGS as $group => $keys) {
            foreach ($keys as $key) {
                $result[$group][$key] = $this->settings->get($group, $key, '') ?? '';
            }
        }
        return $result;
    }

    /** @param array<string,mixed> $input */
    public function saveSettings(array $input, int $actorId, string $ip, string $ua): void
    {
        foreach (self::EDITABLE_SETTINGS as $group => $keys) {
            foreach ($keys as $key) {
                $compound = $group . '__' . $key;
                if (!array_key_exists($compound, $input)) {
                    continue;
                }
                $value = is_scalar($input[$compound]) ? trim((string) $input[$compound]) : '';
                $this->validateSetting($group, $key, $value);
                $before = $this->settings->get($group, $key);
                $this->settings->set($group, $key, $value);
                if ($before !== $value) {
                    $this->audit->record(
                        $actorId,
                        'settings.update',
                        'setting',
                        $group . '.' . $key,
                        $ip,
                        $ua,
                        ['value' => $before],
                        ['value' => $value]
                    );
                }
            }
        }
    }

    public function setModule(string $moduleKey, bool $enabled, int $actorId, string $ip, string $ua): void
    {
        if (!preg_match('/^[a-z0-9_]{2,120}$/', $moduleKey)) {
            throw new \InvalidArgumentException('Module key is invalid.');
        }
        if (defined('WAREXT_FREE_EDITION') && $moduleKey === 'applications') {
            throw new \InvalidArgumentException('The applications module is not included in the free edition.');
        }
        if (!$this->repository->setModuleEnabled($moduleKey, $enabled)) {
            throw new \InvalidArgumentException('Module was not found or already had that state.');
        }

        $this->audit->record(
            $actorId,
            'module.toggle',
            'module',
            $moduleKey,
            $ip,
            $ua,
            null,
            ['enabled' => $enabled]
        );
    }

    /** @param array<string,mixed> $tokens */
    public function saveTheme(
        string $themeKey,
        array $tokens,
        bool $makeCurrent,
        int $actorId,
        string $ip,
        string $ua
    ): void {
        $normalized = [];
        foreach ($tokens as $key => $value) {
            if (is_scalar($value)) {
                $normalized[$key] = trim((string) $value);
            }
        }

        $activeBefore = $this->themes->activeKey();
        $this->themes->updateTokens($themeKey, $normalized);
        if ($makeCurrent) {
            $this->themes->setCurrent($themeKey);
        }

        $this->audit->record(
            $actorId,
            'theme.settings.update',
            'theme',
            $themeKey,
            $ip,
            $ua,
            null,
            ['updated_keys' => array_keys($normalized), 'current' => $makeCurrent]
        );

        if ($makeCurrent && $activeBefore !== $themeKey) {
            $this->audit->record(
                $actorId,
                'theme.activate',
                'theme',
                $themeKey,
                $ip,
                $ua,
                ['theme_key' => $activeBefore],
                ['theme_key' => $themeKey]
            );
        }
    }

    /** @return array<string,mixed> */
    public function themeStudioState(string $themeKey): array
    {
        return $this->requireThemeStudio()->state($themeKey);
    }

    /**
     * @param array<string,mixed> $settings
     * @return array<string,string>
     */
    public function saveThemeDraft(
        string $themeKey,
        array $settings,
        int $actorId,
        string $ip,
        string $ua
    ): array {
        $values = $this->requireThemeStudio()->saveDraft($themeKey, $settings, $actorId);
        $this->audit->record(
            $actorId,
            'theme.settings.draft.save',
            'theme',
            $themeKey,
            $ip,
            $ua,
            null,
            ['updated_keys' => array_keys($values)]
        );
        return $values;
    }

    /**
     * @param array<string,mixed> $settings
     * @return array<string,string>
     */
    public function previewThemeDraft(
        string $themeKey,
        array $settings,
        int $actorId,
        string $ip,
        string $ua
    ): array {
        $values = $this->saveThemeDraft($themeKey, $settings, $actorId, $ip, $ua);
        $this->themes->startPreview($themeKey);
        $this->audit->record(
            $actorId,
            'theme.settings.draft.preview',
            'theme',
            $themeKey,
            $ip,
            $ua,
            null,
            ['enabled' => true, 'updated_keys' => array_keys($values)]
        );
        return $values;
    }

    public function publishThemeDraft(
        string $themeKey,
        int $actorId,
        string $ip,
        string $ua
    ): int {
        $count = $this->requireThemeStudio()->publish($themeKey, $actorId);
        $this->themes->clearPreview();
        $this->audit->record(
            $actorId,
            'theme.settings.publish',
            'theme',
            $themeKey,
            $ip,
            $ua,
            null,
            ['published_count' => $count]
        );
        return $count;
    }

    public function revertThemeDraft(
        string $themeKey,
        int $actorId,
        string $ip,
        string $ua
    ): int {
        $count = $this->requireThemeStudio()->revertDraft($themeKey, $actorId);
        $this->themes->clearPreview();
        $this->audit->record(
            $actorId,
            'theme.settings.draft.revert',
            'theme',
            $themeKey,
            $ip,
            $ua,
            null,
            ['reverted_count' => $count]
        );
        return $count;
    }

    public function resetThemeStudioSettings(
        string $themeKey,
        int $actorId,
        string $ip,
        string $ua
    ): int {
        $count = $this->requireThemeStudio()->reset($themeKey, $actorId);
        $this->themes->clearPreview();
        $this->audit->record(
            $actorId,
            'theme.settings.reset',
            'theme',
            $themeKey,
            $ip,
            $ua,
            null,
            ['default_count' => $count]
        );
        return $count;
    }

    public function activateTheme(
        string $themeKey,
        int $actorId,
        string $ip,
        string $ua
    ): void {
        $before = $this->themes->activeKey();
        $this->themes->setCurrent($themeKey);
        $this->themes->clearPreview();
        $this->audit->record(
            $actorId,
            'theme.activate',
            'theme',
            $themeKey,
            $ip,
            $ua,
            ['theme_key' => $before],
            ['theme_key' => $themeKey]
        );
    }

    /** @return array{path:string,mime:string}|null */
    public function themePreviewAsset(string $themeKey): ?array
    {
        return $this->requireThemeStudio()->previewAsset($themeKey);
    }

    public function previewTheme(
        string $themeKey,
        ?int $actorId = null,
        ?string $ip = null,
        ?string $ua = null
    ): void {
        $this->themes->startPreview($themeKey);
        $this->audit->record(
            $actorId,
            'theme.preview',
            'theme',
            $themeKey,
            $ip,
            $ua,
            null,
            ['enabled' => true]
        );
    }

    public function clearThemePreview(
        ?int $actorId = null,
        ?string $ip = null,
        ?string $ua = null
    ): void {
        $this->themes->clearPreview();
        $this->audit->record(
            $actorId,
            'theme.preview',
            'theme',
            null,
            $ip,
            $ua,
            null,
            ['enabled' => false]
        );
    }

    /** @param array<string,mixed> $upload
     *  @return array<string,mixed>
     */
    public function installThemePackage(
        array $upload,
        int $actorId,
        string $ip,
        string $ua
    ): array {
        $manager = $this->requireThemePackages();
        $result = $manager->install($upload, $actorId);
        $this->audit->record(
            $actorId,
            'theme.install',
            'theme',
            (string) $result['key'],
            $ip,
            $ua,
            null,
            [
                'version' => (string) $result['version'],
                'history_id' => (int) $result['history_id'],
                'trusted_php' => (bool) $result['trusted_php'],
            ]
        );
        return $result;
    }

    /** @param array<string,mixed> $upload
     *  @return array<string,mixed>
     */
    public function updateThemePackage(
        string $themeKey,
        array $upload,
        int $actorId,
        string $ip,
        string $ua
    ): array {
        $manager = $this->requireThemePackages();
        $result = $manager->update($themeKey, $upload, $actorId);
        $this->audit->record(
            $actorId,
            'theme.update',
            'theme',
            $themeKey,
            $ip,
            $ua,
            ['version' => (string) ($result['from_version'] ?? '')],
            [
                'version' => (string) $result['version'],
                'history_id' => (int) $result['history_id'],
                'trusted_php' => (bool) $result['trusted_php'],
            ]
        );
        return $result;
    }

    /** @return array<string,mixed> */
    public function rollbackThemePackage(
        int $historyId,
        int $actorId,
        string $ip,
        string $ua
    ): array {
        $manager = $this->requireThemePackages();
        $result = $manager->rollback($historyId, $actorId);
        $this->audit->record(
            $actorId,
            'theme.rollback',
            'theme',
            (string) $result['key'],
            $ip,
            $ua,
            ['source_history_id' => $historyId],
            [
                'version' => (string) $result['version'],
                'history_id' => (int) $result['history_id'],
            ]
        );
        return $result;
    }

    /** @return array<string,mixed> */
    public function deleteThemePackage(
        string $themeKey,
        int $actorId,
        string $ip,
        string $ua
    ): array {
        $manager = $this->requireThemePackages();
        $result = $manager->delete($themeKey, $actorId);
        $this->audit->record(
            $actorId,
            'theme.delete',
            'theme',
            $themeKey,
            $ip,
            $ua,
            ['version' => (string) ($result['from_version'] ?? '')],
            ['history_id' => (int) $result['history_id']]
        );
        return $result;
    }

    /** @return list<array<string,mixed>> */
    public function themeHistory(): array
    {
        return $this->themePackages?->history(100) ?? [];
    }

    /** @param list<int> $ids */
    public function bulkCommentModeration(
        array $ids,
        string $status,
        int $actorId,
        string $ip,
        string $ua
    ): int {
        if (!in_array($status, ['visible', 'hidden'], true)) {
            throw new \InvalidArgumentException('Bulk comment status must be visible or hidden.');
        }
        $ids = array_values(array_unique(array_filter($ids, static fn(int $id): bool => $id > 0)));
        if ($ids === [] || count($ids) > 100) {
            throw new \InvalidArgumentException('Select between 1 and 100 comments.');
        }

        $changed = $this->repository->moderateComments($ids, $status);
        $this->audit->record(
            $actorId,
            'content.comments.bulk_moderate',
            'content_comment',
            implode(',', $ids),
            $ip,
            $ua,
            null,
            ['status' => $status, 'changed' => $changed]
        );

        return $changed;
    }

    /** @return array<string,mixed> */
    public function permissionQa(): array
    {
        $qa = $this->repository->permissionQa();
        $required = array_keys(\Warext\MinecraftWeb\Services\PermissionCatalog::all());

        $available = array_column($this->pdo->query(
            'SELECT permission_key FROM permissions ORDER BY permission_key'
        )->fetchAll(\PDO::FETCH_ASSOC), 'permission_key');
        $available = array_values(array_filter($available, 'is_string'));

        $qa['required_missing'] = array_values(array_diff($required, $available));
        $qa['ok'] = $qa['administrator_exists'] === true
            && $qa['administrator_missing_permissions'] === []
            && $qa['invalid_user_overrides'] === 0
            && $qa['required_missing'] === [];

        return $qa;
    }

    /** @return list<array<string,mixed>> */
    public function modules(): array
    {
        $modules = $this->repository->modules();
        if (defined('WAREXT_FREE_EDITION')) {
            $modules = array_values(array_filter(
                $modules,
                static fn(array $module): bool => (string) ($module['module_key'] ?? '') !== 'applications'
            ));
        }
        return $modules;
    }

    /** @return list<array<string,mixed>> */
    public function themes(): array
    {
        return $this->themes->all();
    }

    /** @return list<array<string,mixed>> */
    public function crudQa(): array
    {
        $definitions = [
            ['Kullanıcılar', 'app/Controllers/Admin/UserController.php', 'resources/views/admin/users.php'],
            ['Siparişler', 'app/Controllers/Admin/OrderController.php', 'resources/views/admin/orders/index.php'],
            ['Mağaza kategorileri', 'app/Controllers/Admin/StoreCategoryController.php', 'resources/views/admin/store/categories.php'],
            ['Mağaza ürünleri', 'app/Controllers/Admin/StoreProductController.php', 'resources/views/admin/store/products.php'],
            ['Kampanyalar', 'app/Controllers/Admin/StoreCampaignController.php', 'resources/views/admin/store/campaigns.php'],
            ['Minecraft sunucuları', 'app/Controllers/Admin/MinecraftServerController.php', 'resources/views/admin/minecraft/servers.php'],
            ['Minecraft oyun grupları', 'app/Controllers/Admin/MinecraftServerController.php', 'resources/views/admin/minecraft/groups.php'],
            ['İçerik', 'app/Controllers/Admin/ContentController.php', 'resources/views/admin/content/index.php'],
            ['Entegrasyonlar', 'app/Controllers/Admin/IntegrationController.php', 'resources/views/admin/integrations/index.php'],
        ];

        return array_map(fn(array $row): array => [
            'name' => $row[0],
            'controller' => is_file($this->basePath . '/' . $row[1]),
            'view' => is_file($this->basePath . '/' . $row[2]),
            'consistent' => is_file($this->basePath . '/' . $row[1]) && is_file($this->basePath . '/' . $row[2]),
        ], $definitions);
    }

    private function requireThemeStudio(): ThemeStudioService
    {
        if ($this->themeStudio === null) {
            throw new \RuntimeException('Theme Studio is unavailable.');
        }
        return $this->themeStudio;
    }

    private function requireThemePackages(): ThemePackageManager
    {
        if ($this->themePackages === null) {
            throw new \RuntimeException('Theme package manager is unavailable.');
        }
        return $this->themePackages;
    }

    private function validateSetting(string $group, string $key, string $value): void
    {
        if ($group === 'appearance' && in_array($key, ['logo_url', 'logo_light_url', 'logo_dark_url', 'favicon_url', 'server_icon_url'], true)) {
            if ($value !== '') {
                if (mb_strlen($value) > 500 || str_contains($value, '..') || str_contains($value, "\0")) {
                    throw new \InvalidArgumentException('Görsel yolu geçersiz.');
                }
                $ok = (str_starts_with($value, '/') && !str_starts_with($value, '//'))
                    || (preg_match('#^https://#i', $value) === 1 && filter_var($value, FILTER_VALIDATE_URL) !== false);
                if (!$ok) {
                    throw new \InvalidArgumentException('Logo ve simge alanları güvenli site yolu (/uploads/...) veya HTTPS adresi olmalıdır.');
                }
            }
            return;
        }
        if ($group === 'social' && $key === 'discord_guild_id') {
            if ($value !== '' && preg_match('/^[0-9]{17,20}$/', $value) !== 1) {
                throw new \InvalidArgumentException('Discord sunucu kimliği 17–20 rakam olmalıdır.');
            }
            return;
        }
        if ($group === 'social' && str_ends_with($key, '_url')) {
            if ($value !== '') {
                $parts = parse_url($value);
                if (filter_var($value, FILTER_VALIDATE_URL) === false || !is_array($parts)
                    || strtolower((string) ($parts['scheme'] ?? '')) !== 'https'
                    || !isset($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
                    throw new \InvalidArgumentException('Sosyal medya bağlantıları geçerli HTTPS adresi olmalıdır.');
                }
                if ($key === 'discord_url') {
                    $host = strtolower((string) ($parts['host'] ?? ''));
                    $path = trim((string) ($parts['path'] ?? ''), '/');
                    $validHost = in_array($host, ['discord.gg', 'discord.com', 'www.discord.com', 'discordapp.com'], true);
                    $validPath = $host === 'discord.gg'
                        ? preg_match('/^[A-Za-z0-9-]{2,128}$/', $path) === 1
                        : preg_match('#^(?:invite/)?[A-Za-z0-9-]{2,128}$#', $path) === 1;
                    if (!$validHost || !$validPath) {
                        throw new \InvalidArgumentException('Discord davet bağlantısı discord.gg veya discord.com/invite biçiminde olmalıdır.');
                    }
                }
            }
            return;
        }
        if ($group === 'cloudflare' && $key === 'trusted_proxy_cidrs') {
            if (mb_strlen($value) > 4000) {
                throw new \InvalidArgumentException('Proxy CIDR listesi çok uzun.');
            }
            $cidrs = preg_split('/[\\s,;]+/', trim($value), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            foreach ($cidrs as $cidr) {
                $parts = explode('/', $cidr, 2);
                $packed = @inet_pton($parts[0]);
                if ($packed === false || (isset($parts[1]) && (!ctype_digit($parts[1]) || (int) $parts[1] > strlen($packed) * 8))) {
                    throw new \InvalidArgumentException('Proxy CIDR listesinde geçersiz IP ağı var: ' . $cidr);
                }
            }
            return;
        }
        if ($group === 'registration' && $key === 'email_verification'
            && !in_array($value, ['disabled', 'optional', 'required'], true)) {
            throw new \InvalidArgumentException('E-mail verification setting is invalid.');
        }
        if ($group === 'registration' && in_array($key, ['enabled', 'terms_required'], true)
            && !in_array($value, ['0', '1'], true)) {
            throw new \InvalidArgumentException('Boolean registration settings must be 0 or 1.');
        }
        if ($group === 'security' || $group === 'admin') {
            if (!ctype_digit($value)) {
                throw new \InvalidArgumentException('Numeric setting is invalid.');
            }
            $number = (int) $value;
            if ($number < 1 || $number > 86400) {
                throw new \InvalidArgumentException('Numeric setting is out of range.');
            }
        }
        if ($group === 'store' && $key === 'tax_rate_percent') {
            if (!ctype_digit($value) || (int) $value > 100) {
                throw new \InvalidArgumentException('KDV oranı 0 ile 100 arasında tam sayı olmalıdır.');
            }
        }
        if (mb_strlen($value) > 1000) {
            throw new \InvalidArgumentException('Setting value is too long.');
        }
    }
}
