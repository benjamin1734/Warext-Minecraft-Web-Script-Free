<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\View;

use Warext\MinecraftWeb\Auth\AuthService;
use Warext\MinecraftWeb\Services\Admin\AdminRankResolver;
use Warext\MinecraftWeb\Repositories\CartRepository;
use Warext\MinecraftWeb\Repositories\MinecraftServerRepository;
use Warext\MinecraftWeb\Repositories\NotificationRepository;
use Warext\MinecraftWeb\Repositories\PageRepository;
use Warext\MinecraftWeb\Repositories\SettingsRepository;
use Warext\MinecraftWeb\Repositories\UserRepository;
use Warext\MinecraftWeb\Repositories\WalletRepository;
use Warext\MinecraftWeb\Services\PermissionService;
use Warext\MinecraftWeb\Services\Localization\LocalePackManager;
use Warext\MinecraftWeb\Services\Localization\Translator;

final class ShellContext
{
    /** @var list<string> */
    private const ADMIN_PERMISSION_KEYS = [
        'admin.access',
    ];
    public function __construct(
        private readonly SettingsRepository $settings,
        private readonly PageRepository $pages,
        private readonly ThemeManager $themes,
        private readonly AuthService $auth,
        private readonly PermissionService $permissions,
        private readonly MinecraftServerRepository $minecraftServers,
        private readonly NotificationRepository $notifications,
        private readonly CartRepository $carts,
        private readonly WalletRepository $wallets,
        private readonly UserRepository $users,
        private readonly \PDO $pdo,
        private readonly LocalePackManager $locales
    ) {
    }

    /** @return array<string,mixed> */
    public function build(): array
    {
        $requestedLocale = $_COOKIE['warext_locale'] ?? 'tr';
        $locale = is_string($requestedLocale) && $this->locales->supports($requestedLocale) ? $requestedLocale : 'tr';
        $translator = new Translator($locale, $this->locales);
        $user = $this->auth->currentUser();
        $userId = $this->auth->currentUserId();
        $server = $this->minecraftServers->primaryPublic();
        $notificationCount = $userId === null ? 0 : $this->notifications->unreadCount($userId);
        $shellNotifications = $userId === null ? [] : $this->notifications->forUser($userId, 5);
        $cartQuantity = $userId === null ? 0 : $this->carts->quantityForUser($userId);

        $walletQuick = null;
        if ($userId !== null) {
            $wallet = $this->wallets->findByUser($userId);
            if (is_array($wallet)) {
                $currency = strtoupper((string) ($wallet['currency'] ?? 'TRY'));
                if ($currency === '') {
                    $currency = 'TRY';
                }
                $balanceMinor = max(0, (int) ($wallet['balance_minor'] ?? 0));
                $walletQuick = [
                    'balance_minor' => $balanceMinor,
                    'currency' => $currency,
                    'formatted' => number_format($balanceMinor / 100, 2, ',', '.') . ' ' . $currency,
                ];
            }
        }

        $theme = $this->themes->current();
        $manifest = is_array($theme['manifest'] ?? null) ? $theme['manifest'] : [];
        $themeUi = is_array($manifest['ui'] ?? null) ? $manifest['ui'] : [];
        $themeBranding = is_array($manifest['branding'] ?? null) ? $manifest['branding'] : [];
        $themeHeader = is_array($manifest['header'] ?? null) ? $manifest['header'] : [];
        $headerVariant = in_array(
            ($themeUi['header_variant'] ?? null),
            ['sticky', 'solid', 'transparent'],
            true
        ) ? (string) $themeUi['header_variant'] : 'sticky';
        $headerDensity = in_array(
            ($themeUi['header_density'] ?? null),
            ['comfortable', 'compact'],
            true
        ) ? (string) $themeUi['header_density'] : 'comfortable';
        $logoVariant = in_array(
            ($themeUi['logo_variant'] ?? null),
            ['auto', 'light', 'dark', 'text'],
            true
        ) ? (string) $themeUi['logo_variant'] : 'auto';

        $requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $currentPath = parse_url($requestUri, PHP_URL_PATH);
        if (!is_string($currentPath) || $currentPath === '' || !str_starts_with($currentPath, '/')) {
            $currentPath = '/';
        }
        $isCommunityMemberPage = in_array($currentPath, ['/bildirimler', '/mesajlar', '/haberler', '/duyurular', '/sunucu'], true)
            || str_starts_with($currentPath, '/haber/');
        $communityMemberCount = $isCommunityMemberPage
            ? $this->users->countAdmin('', 'active')
            : 0;
        $enabledModules = [];
        foreach ($this->pdo->query('SELECT module_key, enabled FROM modules')->fetchAll(\PDO::FETCH_ASSOC) as $moduleRow) {
            if (is_array($moduleRow)) {
                $enabledModules[(string) $moduleRow['module_key']] = (int) $moduleRow['enabled'] === 1;
            }
        }

        $adminPermissions = [];
        if ($userId !== null && str_starts_with($currentPath, '/admin')) {
            $permissionRows = $this->permissions->allPermissions();
            $permissionKeys = array_values(array_filter(array_map(
                static fn(array $permission): string => (string) ($permission['permission_key'] ?? ''),
                $permissionRows
            )));
            $adminPermissions = $this->permissions->mapForUser($userId, $permissionKeys);
        }

        $serverLatency = $server !== null && is_numeric($server['last_latency_ms'] ?? null)
            ? max(0, (int) $server['last_latency_ms'])
            : null;
        $serverCheckedAt = $server === null ? '' : trim((string) ($server['last_checked_at'] ?? ''));
        $hasMeasuredServerHealth = $server !== null
            && $serverLatency !== null
            && $serverCheckedAt !== '';
        $serverHealthState = $hasMeasuredServerHealth
            ? (string) $server['health_status']
            : 'unknown';

        $configuredServerIp = trim((string) ($this->settings->get('appearance', 'server_ip', '') ?? ''));
        $configuredServerVersion = trim((string) ($this->settings->get('appearance', 'server_version', '') ?? ''));
        $resolvedPublicAddress = $configuredServerIp !== ''
            ? $configuredServerIp
            : ($server !== null ? ($server['public_address'] ?? $server['address'] ?? null) : null);

        $serverStatus = $server === null
            ? [
                'state' => 'unknown',
                'name' => 'Minecraft',
                'label' => 'Henüz public sunucu tanımlanmadı',
                'latency_ms' => null,
                'checked_at' => null,
                'address' => $resolvedPublicAddress,
                'version' => $configuredServerVersion,
                'online_players' => null,
                'max_players' => null,
            ]
            : [
                'state' => $serverHealthState,
                'name' => (string) $server['name'],
                'label' => match ($serverHealthState) {
                    'online' => 'Çevrimiçi',
                    'offline' => 'Çevrimdışı',
                    default => 'Durum bekleniyor',
                },
                'latency_ms' => $serverLatency,
                'checked_at' => $hasMeasuredServerHealth ? $serverCheckedAt : null,
                'address' => $resolvedPublicAddress,
                'version' => $configuredServerVersion,
                'online_players' => $serverHealthState === 'online' && is_numeric($server['online_players'] ?? null)
                    ? max(0, (int) $server['online_players'])
                    : null,
                'max_players' => $serverHealthState === 'online' && is_numeric($server['max_players'] ?? null)
                    ? max(0, (int) $server['max_players'])
                    : null,
            ];

        $defaultFallbackLogo = '/assets/brand/warext-server-logo-v1.png';
        $siteName = trim((string) ($this->settings->get('appearance', 'site_name', '') ?? ''));
        if ($siteName === '') {
            $siteName = trim((string) ($this->settings->get('site', 'name', '') ?? ''));
        }
        if ($siteName === '') {
            $siteName = trim((string) ($themeBranding['brand_full'] ?? '')) ?: 'Warext Minecraft';
        }
        $brandShort = trim((string) ($this->settings->get('appearance', 'brand_short', '') ?? ''));
        if ($brandShort === '') {
            $brandShort = trim((string) ($themeBranding['brand_short'] ?? '')) ?: 'WAREXT';
        }
        $siteTagline = trim((string) ($this->settings->get('appearance', 'tagline', '') ?? ''));
        if ($siteTagline === '') {
            $siteTagline = trim((string) (($theme['studio_settings']['branding.tagline'] ?? '') ?: '')) ?: 'Minecraft topluluğunun merkezi';
        }
        $brandLogo = self::safeWebAssetUrl($this->settings->get('appearance', 'logo_url'))
            ?? self::safeWebAssetUrl($this->settings->get('appearance', 'logo_dark_url'))
            ?? self::safeWebAssetUrl($this->settings->get('appearance', 'logo_light_url'))
            ?? self::safeWebAssetUrl(is_string($themeBranding['logo'] ?? null) ? $themeBranding['logo'] : null)
            ?? self::safeWebAssetUrl(is_string($themeBranding['logo_dark'] ?? null) ? $themeBranding['logo_dark'] : null)
            ?? self::safeWebAssetUrl(is_string($themeBranding['logo_light'] ?? null) ? $themeBranding['logo_light'] : null);
        $brandLogoLight = $brandLogo;
        $brandLogoDark = $brandLogo;
        $brandLogoDefault = $brandLogo ?? $defaultFallbackLogo;
        $siteFavicon = self::safeWebAssetUrl($this->settings->get('appearance', 'favicon_url'))
            ?? self::safeWebAssetUrl(is_string($themeBranding['favicon'] ?? null) ? $themeBranding['favicon'] : null)
            ?? $brandLogoDefault;
        $serverIconUrl = self::safeWebAssetUrl($this->settings->get('appearance', 'server_icon_url'))
            ?? $brandLogoDefault;
        $siteBrand = [
            'site_name' => $siteName,
            'brand_short' => $brandShort,
            'tagline' => $siteTagline,
            'server_ip' => is_string($serverStatus['address'] ?? null) ? (string) $serverStatus['address'] : '',
            'server_version' => $configuredServerVersion,
            'logo' => $brandLogoDefault,
            'logo_light' => $brandLogoDefault,
            'logo_dark' => $brandLogoDefault,
            'favicon' => $siteFavicon,
            'server_icon' => $serverIconUrl,
        ];
        $systemTokens = [
            '%logo%' => $brandLogoDefault,
            '%logo_light%' => $brandLogoDefault,
            '%logo_dark%' => $brandLogoDefault,
            '%favicon%' => $siteFavicon,
            '%site_name%' => $siteName,
            '%brand_short%' => $brandShort,
            '%tagline%' => $siteTagline,
            '%server_ip%' => is_string($serverStatus['address'] ?? null) ? (string) $serverStatus['address'] : '',
            '%server_version%' => $configuredServerVersion,
            '%server_name%' => (string) ($serverStatus['name'] ?? 'Minecraft'),
        ];
        $theme['system_tokens'] = $systemTokens;

        return [
            'serverIp' => is_string($serverStatus['address'] ?? null) ? (string) $serverStatus['address'] : '',
            'serverVersion' => $configuredServerVersion,
            'locale' => $locale,
            'availableLocales' => $this->locales->available(),
            't' => static fn(string $source): string => $translator->translate($source),
            'clientTranslations' => $translator->clientMessages(),
            'siteName' => $siteName,
            'brandShort' => $brandShort,
            'siteTagline' => $siteTagline,
            'brandLogo' => $brandLogo,
            'brandLogoLight' => $brandLogoLight,
            'brandLogoDark' => $brandLogoDark,
            'brandLogoDefault' => $brandLogoDefault,
            'siteFavicon' => $siteFavicon,
            'serverIconUrl' => $serverIconUrl,
            'siteBrand' => $siteBrand,
            'systemTokens' => $systemTokens,
            'headerConfig' => [
                'variant' => $headerVariant,
                'density' => $headerDensity,
                'logo_variant' => $logoVariant,
                'mega_menu' => ($themeUi['mega_menu'] ?? false) === true,
                'sticky' => ($themeHeader['sticky'] ?? true) === true,
                'transparent_over_hero' => ($themeHeader['transparent_over_hero'] ?? false) === true,
                'show_ip' => ($themeHeader['show_ip'] ?? true) === true,
                'show_discord' => ($themeHeader['show_discord'] ?? true) === true,
                'show_cart' => ($themeHeader['show_cart'] ?? true) === true,
                'show_notifications' => ($themeHeader['show_notifications'] ?? true) === true,
            ],
            'discordUrl' => self::safeWebAssetUrl($this->settings->get('social', 'discord_url')),
            'socialLinks' => self::socialLinks($this->settings),
            'currentPath' => $currentPath,
            'theme' => $theme,
            'shellUser' => $user,
            'adminHighestRank' => AdminRankResolver::forUser($this->pdo, $userId, $user),
            'shellCanAdmin' => $userId !== null && (
                ($adminPermissions['admin.access'] ?? false)
                || (!str_starts_with($currentPath, '/admin')
                    && $this->permissions->can($userId, 'admin.access'))
            ),
            'adminPermissions' => $adminPermissions,
            'shellCartQuantity' => $cartQuantity,
            'shellWallet' => $walletQuick,
            'footerPages' => $this->pages->footerPages(),
            'notificationCount' => $notificationCount,
            'shellNotifications' => $shellNotifications,
            'serverStatus' => $serverStatus,
            'communityMemberCount' => $communityMemberCount,
            'enabledModules' => $enabledModules,
            'heroTitle' => $this->settings->get(
                'appearance',
                'hero_title',
                'Yeni dünyalara bağlan.'
            ) ?? 'Yeni dünyalara bağlan.',
            'heroText' => $this->settings->get('appearance', 'hero_text', '') ?? '',
        ];
    }

    /** @return list<array{label:string,url:string}> */
    private static function socialLinks(SettingsRepository $settings): array
    {
        $links = [];
        foreach ([
            'facebook_url' => 'Facebook',
            'twitter_url' => 'X / Twitter',
            'youtube_url' => 'YouTube',
            'instagram_url' => 'Instagram',
            'tiktok_url' => 'TikTok',
        ] as $key => $label) {
            $url = trim((string) ($settings->get('social', $key, '') ?? ''));
            $parts = $url !== '' ? parse_url($url) : false;
            if (filter_var($url, FILTER_VALIDATE_URL) !== false && is_array($parts)
                && strtolower((string) ($parts['scheme'] ?? '')) === 'https'
                && isset($parts['host']) && !isset($parts['user']) && !isset($parts['pass'])) {
                $links[] = ['label' => $label, 'url' => $url];
            }
        }
        return $links;
    }

    private static function safeWebAssetUrl(?string $url): ?string
    {
        if ($url === null) {
            return null;
        }

        $url = trim($url);
        if ($url === '') {
            return null;
        }

        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            return $url;
        }

        return preg_match('#^https://#i', $url) === 1 ? $url : null;
    }
}
