<?php
$runtimeManifest = is_array($theme['manifest'] ?? null) ? $theme['manifest'] : [];
$runtimeMotion = is_array($runtimeManifest['motion'] ?? null) ? (string) ($runtimeManifest['motion']['level'] ?? 'normal') : 'normal';
if (!in_array($runtimeMotion, ['off','subtle','normal','strong'], true)) {
    $runtimeMotion = 'normal';
}
$runtimeTexture = is_array($runtimeManifest['texture'] ?? null) ? (string) ($runtimeManifest['texture']['intensity'] ?? 'medium') : 'medium';
if (!in_array($runtimeTexture, ['low','medium','high'], true)) {
    $runtimeTexture = 'medium';
}
$runtimeModeConfig = is_array($runtimeManifest['mode'] ?? null) ? $runtimeManifest['mode'] : [];
$runtimeModePolicy = (string) ($runtimeModeConfig['policy'] ?? 'light');
if (!in_array($runtimeModePolicy, ['user','light','dark','system'], true)) {
    $runtimeModePolicy = 'light';
}
$runtimeModeDefault = (string) ($runtimeModeConfig['default'] ?? 'light');
if (!in_array($runtimeModeDefault, ['light','dark','system'], true)) {
    $runtimeModeDefault = 'light';
}
$runtimeModeUserChoice = ($runtimeModeConfig['user_choice'] ?? false) === true && $runtimeModePolicy === 'user';
$runtimeMode = $runtimeModePolicy === 'user' ? $runtimeModeDefault : $runtimeModePolicy;
$runtimeCards = is_array($runtimeManifest['cards'] ?? null) ? $runtimeManifest['cards'] : [];
$runtimeTypography = is_array($runtimeManifest['typography'] ?? null) ? $runtimeManifest['typography'] : [];
$runtimePalette = is_array($runtimeManifest['palette'] ?? null) ? $runtimeManifest['palette'] : [];
$cardRadiusValue = $runtimeCards['radius'] ?? null;
$cardRadius = is_string($cardRadiusValue) && in_array($cardRadiusValue, ['7px','12px','14px','18px','20px','24px'], true) ? $cardRadiusValue : '7px';
$cardBorderValue = $runtimeCards['border'] ?? null;
$cardBorder = is_string($cardBorderValue) && in_array($cardBorderValue, ['none','subtle','strong'], true) ? $cardBorderValue : 'subtle';
$cardShadowValue = $runtimeCards['shadow'] ?? null;
$cardShadow = is_string($cardShadowValue) && in_array($cardShadowValue, ['none','soft','strong'], true) ? $cardShadowValue : 'soft';
$cardHoverValue = $runtimeCards['hover'] ?? null;
$cardHover = is_string($cardHoverValue) && in_array($cardHoverValue, ['none','lift','glow'], true) ? $cardHoverValue : 'lift';
$cardMediaRatioValue = $runtimeCards['media_ratio'] ?? null;
$cardMediaRatio = is_string($cardMediaRatioValue) && in_array($cardMediaRatioValue, ['16:9','4:3','1:1','3:4'], true) ? $cardMediaRatioValue : '4:3';
$cardBlur = max(0, min(24, (int) ($runtimeCards['blur'] ?? 0)));
$baseSize = max(14, min(20, (int) ($runtimeTypography['base_size'] ?? 16)));
$headingWeight = max(500, min(900, (int) ($runtimeTypography['heading_weight'] ?? 800)));
$bodyWeight = max(400, min(700, (int) ($runtimeTypography['body_weight'] ?? 500)));
$headingScale = max(100, min(140, (int) ($runtimeTypography['heading_scale'] ?? 112)));
$runtimeCssVariables = (string) ($theme['css_variables'] ?? '');
foreach ([
    '--w-card-radius' => $cardRadius,
    '--w-card-blur' => $cardBlur . 'px',
    '--w-theme-base-size' => $baseSize . 'px',
    '--w-theme-heading-weight' => (string) $headingWeight,
    '--w-theme-body-weight' => (string) $bodyWeight,
    '--w-theme-heading-scale' => (string) ($headingScale / 100),
    '--w-accent-secondary' => (string) ($runtimePalette['accent_secondary'] ?? ''),
    '--w-raised' => (string) ($runtimePalette['raised'] ?? ''),
    '--w-warning' => (string) ($runtimePalette['warning'] ?? ''),
] as $name => $value) {
    if ($value !== '') {
        $runtimeCssVariables .= ($runtimeCssVariables !== '' ? ';' : '') . $name . ':' . $value;
    }
}
$coreAssetVersion = static function (string $asset): string {
    $relative = ltrim($asset, '/');
    $file = dirname(__DIR__, 3) . '/public/' . $relative;
    $mtime = @filemtime($file);
    return $mtime !== false ? (string) $mtime : '1';
};
$cssRoute = match (true) {
    ($currentPath ?? '') === '/' => 'home',
    preg_match('#^/(magaza|pazar|sepet|cart|siparisler|orders|cuzdan|wallet|envanter|inventory|favoriler)(?:/|$)#', (string) ($currentPath ?? '')) === 1 => 'commerce',
    preg_match('#^/(forum|oneriler|haberler|haber|duyurular|duyuru|oy|oyunlar|destek|support|yardim-merkezi|basvurular|basvurularim)(?:/|$)#', (string) ($currentPath ?? '')) === 1 => 'community',
    preg_match('#^/(profile|account|oyuncu|bildirimler|notifications|mesajlar|giris|login|kayit|register|sifremi-unuttum)(?:/|$)#', (string) ($currentPath ?? '')) === 1 => 'account',
    preg_match('#^/(sunucu|sunucular|servers|server)(?:/|$)#', (string) ($currentPath ?? '')) === 1 => 'servers',
    default => null,
};
$appCssAsset = is_string($cssRoute) ? 'assets/app-' . $cssRoute . '.css' : 'assets/app.css';
$cssVersion = $coreAssetVersion($appCssAsset);
$jsVersion = $coreAssetVersion('assets/app.js');
$memberShellPrefixes = [
    '/profile', '/account', '/oyuncu', '/siparisler', '/orders', '/odemeler', '/payments', '/cuzdan', '/wallet',
    '/envanter', '/inventory', '/favoriler', '/bildirimler', '/notifications', '/mesajlar', '/haberler', '/haber', '/duyurular', '/duyuru',
    '/sunucu',
];
$isMemberPaymentFlow = is_string($currentPath ?? null)
    && (preg_match('#^/siparisler/\d+/odeme(?:/[^/]+)?$#', $currentPath) === 1 || str_starts_with($currentPath, '/odemeler/'));
$showMemberSidebar = false;
$showMemberAppShell = false;
$memberAppShellMode = 'profile';
if (is_string($currentPath ?? null) && (
    in_array($currentPath, ['/siparisler', '/orders', '/magaza', '/sepet', '/cart', '/cuzdan', '/wallet', '/envanter', '/inventory', '/favoriler'], true)
    || str_starts_with($currentPath, '/siparisler/')
    || str_starts_with($currentPath, '/orders/')
    || str_starts_with($currentPath, '/magaza/')
    || str_starts_with($currentPath, '/odemeler/')
    || str_starts_with($currentPath, '/payments/')
)) {
    $memberAppShellMode = 'commerce';
} elseif (is_string($currentPath ?? null) && (
    in_array($currentPath, ['/bildirimler', '/notifications', '/mesajlar', '/haberler', '/duyurular', '/duyuru', '/sunucu'], true)
    || str_starts_with($currentPath, '/bildirimler/')
    || str_starts_with($currentPath, '/notifications/')
    || str_starts_with($currentPath, '/mesajlar/')
    || str_starts_with($currentPath, '/haberler/')
    || str_starts_with($currentPath, '/duyurular/')
    || str_starts_with($currentPath, '/duyuru/')
    || str_starts_with($currentPath, '/haber/')
)) {
    $memberAppShellMode = 'community';
} elseif (is_string($currentPath ?? null) && (
    $currentPath === '/profile' || $currentPath === '/account'
    || $currentPath === '/oyuncu' || str_starts_with($currentPath, '/oyuncu/')
    || str_starts_with($currentPath, '/profile/')
    || str_starts_with($currentPath, '/account/')
)) {
    $memberAppShellMode = 'profile';
}
$isMemberCommerceDashboard = is_string($currentPath ?? null) && (
    in_array($currentPath, ['/siparisler', '/cuzdan', '/wallet', '/envanter', '/inventory', '/favoriler'], true)
    || preg_match('#^/siparisler/\d+$#', $currentPath) === 1
);
$showMemberAppShell = $showMemberSidebar && $memberAppShellMode !== 'profile';
$showCart = $showMemberAppShell
    ? ($memberAppShellMode === 'commerce' && (($headerConfig['show_cart'] ?? true) === true))
    : (($headerConfig['show_cart'] ?? true) === true);
$useMemberAppHeader = $showMemberAppShell;
$primaryNav = [];
$enabledModules = is_array($enabledModules ?? null) ? $enabledModules : [];
$primaryNavItems = [
    ['href' => '/', 'label' => 'Ana Sayfa'],
    ['href' => '/sunucu', 'label' => 'Sunucular'],
    ['href' => '/haberler', 'label' => 'Haberler', 'active_prefixes' => ['/haberler', '/haber']],
    ['href' => '/duyurular', 'label' => 'Duyurular', 'active_prefixes' => ['/duyurular', '/duyuru']],
    ['href' => '/magaza', 'label' => 'Mağaza', 'active_prefixes' => ['/magaza', '/sepet', '/cart', '/checkout', '/siparisler', '/orders', '/cuzdan', '/wallet', '/envanter', '/inventory', '/favoriler', '/odemeler', '/payments']],
    ['href' => '/uyeler', 'label' => 'Üyeler'],
];
$navTextKeys = [
    '/' => 'home', '/sunucu' => 'servers', '/haberler' => 'news',
    '/duyurular' => 'announcements', '/magaza' => 'store', '/uyeler' => 'members',
];
foreach ($primaryNavItems as &$navItem) {
    $key = $navTextKeys[$navItem['href']] ?? null;
    if ($key !== null) {
        $navItem['label'] = \Warext\MinecraftWeb\Support\StudioText::text($theme, "navigation.{$key}_label", $navItem['label']);
    }
}
unset($navItem);
$navModuleByPath = [
    '/sunucu' => 'minecraft', '/haberler' => 'content', '/duyurular' => 'content',
    '/magaza' => 'store', '/uyeler' => 'auth',
];
$primaryNav = array_values(array_filter($primaryNavItems, static function (array $item) use ($enabledModules, $navModuleByPath): bool {
    $module = $navModuleByPath[(string) ($item['href'] ?? '')] ?? null;
    return $module === null || !array_key_exists($module, $enabledModules) || $enabledModules[$module] === true;
}));
$memberAppShellClass = $showMemberAppShell
    ? 'member-app-shell member-app-shell--' . $memberAppShellMode . ($isMemberCommerceDashboard ? ' member-app-shell--commerce-dashboard' : '')
    : '';
$bodyClassNames = $memberAppShellClass !== '' ? preg_split('/\s+/', trim($memberAppShellClass)) : [];
if (($currentPath ?? '/') === '/') $bodyClassNames[] = 'public-homepage';
$bodyClassNames = array_values(array_unique(array_filter($bodyClassNames, 'is_string')));
$bodyClassAttribute = $bodyClassNames === [] ? '' : ' class="' . htmlspecialchars(implode(' ', $bodyClassNames), ENT_QUOTES, 'UTF-8') . '"';
?>
<?php
$resolvedFavicon = is_string($siteFavicon ?? null) && trim($siteFavicon) !== '' ? trim($siteFavicon) : '/assets/brand/warext-server-logo-v1.png';
$resolvedServerIcon = is_string($serverIconUrl ?? null) && trim($serverIconUrl) !== '' ? trim($serverIconUrl) : '/assets/brand/warext-server-logo-v1.png';
$themeCapabilities = is_array($runtimeManifest['capabilities'] ?? null) ? $runtimeManifest['capabilities'] : [];
$supportsGlobalHero = in_array('global_hero', $themeCapabilities, true) || in_array(($theme['key'] ?? ''), ['default', 'nameless-revamp'], true);
$useCoreCss = !in_array('no_core_css', $themeCapabilities, true);
?>
<!doctype html>
<html lang="<?= htmlspecialchars((string) ($locale ?? 'tr'), ENT_QUOTES, 'UTF-8') ?>" dir="<?= htmlspecialchars((string) (array_column($availableLocales ?? [], 'direction', 'code')[$locale ?? 'tr'] ?? 'ltr'), ENT_QUOTES, 'UTF-8') ?>" data-theme="<?= htmlspecialchars((string) ($theme['key'] ?? 'default'), ENT_QUOTES, 'UTF-8') ?>" data-theme-preview="<?= !empty($theme['is_preview']) ? '1' : '0' ?>" data-theme-motion="<?= htmlspecialchars($runtimeMotion, ENT_QUOTES, 'UTF-8') ?>" data-theme-texture="<?= htmlspecialchars($runtimeTexture, ENT_QUOTES, 'UTF-8') ?>" data-theme-mode="<?= htmlspecialchars($runtimeMode, ENT_QUOTES, 'UTF-8') ?>" data-theme-mode-policy="<?= htmlspecialchars($runtimeModePolicy, ENT_QUOTES, 'UTF-8') ?>" data-theme-mode-default="<?= htmlspecialchars($runtimeModeDefault, ENT_QUOTES, 'UTF-8') ?>" data-theme-mode-user-choice="<?= $runtimeModeUserChoice ? '1' : '0' ?>" data-card-border="<?= htmlspecialchars($cardBorder, ENT_QUOTES, 'UTF-8') ?>" data-card-shadow="<?= htmlspecialchars($cardShadow, ENT_QUOTES, 'UTF-8') ?>" data-card-hover="<?= htmlspecialchars($cardHover, ENT_QUOTES, 'UTF-8') ?>" data-card-media-ratio="<?= htmlspecialchars($cardMediaRatio, ENT_QUOTES, 'UTF-8') ?>" style="<?= htmlspecialchars($runtimeCssVariables, ENT_QUOTES, 'UTF-8') ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="color-scheme" content="dark light">
  <meta name="theme-color" content="#1e88d2">
  <link rel="manifest" href="/manifest/<?= rawurlencode((string) ($locale ?? 'tr')) ?>.webmanifest">
  <?php if ($supportsGlobalHero && empty($showMemberSidebar)): ?><link rel="preload" as="image" href="/assets/illustrations/hero-modern.webp" fetchpriority="high"><?php endif; ?>
  <link rel="icon" href="<?= htmlspecialchars($resolvedFavicon, ENT_QUOTES, 'UTF-8') ?>">
  <link rel="apple-touch-icon" href="<?= htmlspecialchars($resolvedFavicon, ENT_QUOTES, 'UTF-8') ?>">
  <title><?= htmlspecialchars((string) ($pageTitle ?? $siteName), ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string) $siteName, ENT_QUOTES, 'UTF-8') ?></title>
  <?php $resolvedMetaDescription = !empty($metaDescription) ? (string) $metaDescription : ($siteName . ' — Minecraft sunucu topluluğu, mağaza ve haberler.'); ?>
  <meta name="description" content="<?= htmlspecialchars($resolvedMetaDescription, ENT_QUOTES, 'UTF-8') ?>">
  <?php if (!empty($canonicalUrl)): ?><link rel="canonical" href="<?= htmlspecialchars((string) $canonicalUrl, ENT_QUOTES, 'UTF-8') ?>"><?php endif; ?>
  <?php foreach (($headImagePreloads ?? []) as $preloadImage): if (is_string($preloadImage) && str_starts_with($preloadImage, '/assets/illustrations/')): ?><link rel="preload" as="image" href="<?= htmlspecialchars($preloadImage, ENT_QUOTES, 'UTF-8') ?>" fetchpriority="high">
  <?php endif; endforeach; ?>
  <meta property="og:title" content="<?= htmlspecialchars((string) ($pageTitle ?? $siteName), ENT_QUOTES, 'UTF-8') ?>">
  <?php if (!empty($metaDescription)): ?><meta property="og:description" content="<?= htmlspecialchars((string) $metaDescription, ENT_QUOTES, 'UTF-8') ?>"><?php endif; ?>
  <?php if (!empty($canonicalUrl)): ?><meta property="og:url" content="<?= htmlspecialchars((string) $canonicalUrl, ENT_QUOTES, 'UTF-8') ?>"><?php endif; ?>
  <meta property="og:type" content="<?= htmlspecialchars((string) ($ogType ?? 'website'), ENT_QUOTES, 'UTF-8') ?>">
  <?php if (!empty($robotsMeta)): ?><meta name="robots" content="<?= htmlspecialchars((string) $robotsMeta, ENT_QUOTES, 'UTF-8') ?>"><?php endif; ?>
  <?php if (!empty($structuredData) && is_array($structuredData)): ?><script type="application/ld+json"><?= json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script><?php endif; ?>
  <?php if ($useCoreCss): ?><link rel="stylesheet" href="/<?= htmlspecialchars($appCssAsset, ENT_QUOTES, 'UTF-8') ?>?v=<?= rawurlencode($cssVersion) ?>">
  <?php if ($currentPath === '/oneriler'): ?><link rel="stylesheet" href="/assets/suggestions.css?v=<?= rawurlencode($coreAssetVersion('assets/suggestions.css')) ?>"><?php endif; ?>
  <?php endif; ?>
  <?php foreach (($theme['styles'] ?? []) as $themeStyle): $sep = str_contains((string) $themeStyle, '?') ? '&' : '?'; ?><link rel="stylesheet" href="<?= htmlspecialchars((string) $themeStyle . $sep . 'v=' . rawurlencode((string) ($theme['version'] ?? '')), ENT_QUOTES, 'UTF-8') ?>"><?php endforeach; ?>
  <?php if ($useCoreCss && $showMemberAppShell): ?>
    <link rel="stylesheet" href="/assets/member-design-system.css?v=<?= rawurlencode($coreAssetVersion('assets/member-design-system.css')) ?>">
  <?php endif; ?>
  <?php if ($useCoreCss): ?><link rel="stylesheet" href="/assets/mobile-layout.css?v=<?= rawurlencode($coreAssetVersion('assets/mobile-layout.css')) ?>"><?php endif; ?>
</head>
<body<?= $bodyClassAttribute ?>>
<a class="skip-link" href="#main-content"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra6.t1d1efc464bcb', 'İçeriğe geç'), ENT_QUOTES, 'UTF-8') ?></a>
<?php if ($useMemberAppHeader): ?>
<?= $this->render('components.member-app-header', get_defined_vars()) ?>
<?php else: ?>
<?= $this->render('components.navbar', get_defined_vars()) ?>
<?php endif; ?>
<?php
$isGlobalHeroExcluded = is_string($currentPath ?? null) && (
    preg_match('#^/(giris|login|kayit|register|sifremi-unuttum|password|auth)(?:/|$)#', $currentPath) === 1
    || preg_match('#^/siparisler/\d+/odeme(?:/[^/]+)?$#', $currentPath) === 1
    || str_starts_with($currentPath, '/odemeler/')
);
$showGlobalPageHero = $supportsGlobalHero
    && !$isGlobalHeroExcluded
    && empty($showMemberSidebar)
    && \Warext\MinecraftWeb\Support\StudioText::enabled($theme, 'global_hero.show');
$globalHeroSettings = is_array($theme['studio_settings'] ?? null) ? $theme['studio_settings'] : [];
$globalHeroDefaults = [
    1 => ['Yeni dünyalara bağlan', 'Warext topluluğunda sunucuları keşfet, haberleri takip et ve macerana katıl.', '/assets/illustrations/hero-modern.webp', 'Sunucuları keşfet', '/sunucu'],
    2 => ['Topluluğu keşfet', 'Warext üyelerini ve topluluk duyurularını tek yerden takip et.', '/assets/illustrations/announcement-community.webp', 'Üyeleri keşfet', '/uyeler'],
    3 => ['Maceranı seç', 'Rütbeleri, kasaları ve topluluk için hazırlanan içerikleri incele.', '/assets/illustrations/news-season.webp', 'Mağazayı keşfet', '/magaza'],
];
$globalHeroSlides = [];
foreach ($globalHeroDefaults as $slideNumber => [$defaultTitle, $defaultSubtitle, $defaultArtwork, $defaultCtaLabel, $defaultCtaUrl]) {
    $prefix = 'global_hero.slide_' . $slideNumber . '_';
    $title = trim((string) ($globalHeroSettings[$prefix . 'title'] ?? $defaultTitle));
    if ($title === '') continue;
    $globalHeroSlides[] = [
        'title' => $title,
        'subtitle' => trim((string) ($globalHeroSettings[$prefix . 'subtitle'] ?? $defaultSubtitle)),
        'artwork' => trim((string) ($globalHeroSettings[$prefix . 'artwork'] ?? $defaultArtwork)),
        'cta_label' => trim((string) ($globalHeroSettings[$prefix . 'cta_label'] ?? $defaultCtaLabel)),
        'cta_url' => trim((string) ($globalHeroSettings[$prefix . 'cta_url'] ?? $defaultCtaUrl)),
    ];
}
$globalHeroInterval = max(4, min(15, (int) ($globalHeroSettings['global_hero.interval'] ?? 5)));
$globalHeroServerState = is_array($serverStatus ?? null) ? (string) ($serverStatus['state'] ?? 'unknown') : 'unknown';
if (!in_array($globalHeroServerState, ['online', 'offline', 'unknown'], true)) $globalHeroServerState = 'unknown';
$globalHeroServerAddress = is_array($serverStatus ?? null) && is_string($serverStatus['address'] ?? null)
    ? trim((string) $serverStatus['address']) : '';
$globalHeroServerVersion = is_string($serverVersion ?? null) && trim($serverVersion) !== ''
    ? trim($serverVersion)
    : (is_array($serverStatus ?? null) && is_string($serverStatus['version'] ?? null) ? trim((string) $serverStatus['version']) : '');
$globalHeroOnlinePlayers = is_array($serverStatus ?? null) && is_numeric($serverStatus['online_players'] ?? null)
    ? max(0, (int) $serverStatus['online_players'])
    : null;
$globalHeroMaxPlayers = is_array($serverStatus ?? null) && is_numeric($serverStatus['max_players'] ?? null)
    ? max(0, (int) $serverStatus['max_players'])
    : null;
$globalHeroStatusText = $globalHeroServerState === 'online'
    ? ($globalHeroOnlinePlayers !== null
        ? ($globalHeroMaxPlayers !== null && $globalHeroMaxPlayers > 0
            ? $globalHeroOnlinePlayers . ' / ' . $globalHeroMaxPlayers . ' Çevrimiçi'
            : $globalHeroOnlinePlayers . ' Aktif Oyuncu')
        : 'Çevrimiçi')
    : 'Çevrimdışı';
?>
<?php if ($showGlobalPageHero && $globalHeroSlides !== []): ?>
<section class="global-page-hero" aria-label="<?= htmlspecialchars((string) $siteName, ENT_QUOTES, 'UTF-8') ?>" data-global-hero data-interval="<?= $globalHeroInterval ?>">
    <div class="global-page-hero__slides">
      <?php foreach ($globalHeroSlides as $slideIndex => $slide): ?>
        <article class="global-page-hero__slide<?= $slideIndex === 0 ? ' is-active' : '' ?>" data-global-hero-slide aria-hidden="<?= $slideIndex === 0 ? 'false' : 'true' ?>">
          <?php if ($slide['artwork'] !== ''): ?><img class="global-page-hero__image" src="<?= htmlspecialchars($slide['artwork'], ENT_QUOTES, 'UTF-8') ?>" alt="" width="1600" height="900" loading="eager" <?= $slideIndex === 0 ? 'fetchpriority="high"' : '' ?> decoding="async"><?php endif; ?>
          <div class="global-page-hero__shade"></div>
          <div class="container global-page-hero__layout">
            <div class="global-page-hero__copy">
              <?php if (\Warext\MinecraftWeb\Support\StudioText::enabled($theme, 'global_hero.show_eyebrow')): ?>
              <span class="global-page-hero__eyebrow"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme, 'global_hero.eyebrow', (string) ($siteName ?? 'Warext Minecraft')), ENT_QUOTES, 'UTF-8') ?></span>
              <?php endif; ?>
              <?php if (($currentPath ?? '/') === '/'): ?><h1 class="global-page-hero__title"><?= htmlspecialchars($slide['title'], ENT_QUOTES, 'UTF-8') ?></h1><?php else: ?><h2 class="global-page-hero__title"><?= htmlspecialchars($slide['title'], ENT_QUOTES, 'UTF-8') ?></h2><?php endif; ?>
              <p><?= htmlspecialchars($slide['subtitle'], ENT_QUOTES, 'UTF-8') ?></p>
              <div class="global-page-hero__actions">
                <?php if ($slide['cta_label'] !== '' && $slide['cta_url'] !== ''): ?><a class="ui-button ui-button--primary" href="<?= htmlspecialchars($slide['cta_url'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($slide['cta_label'], ENT_QUOTES, 'UTF-8') ?> <?= $this->render('components.ui.icon', ['name' => 'arrow-right']) ?></a><?php endif; ?>
                <div class="global-page-hero__play-widget">
                  <button type="button" class="global-page-hero__play-btn"<?php if ($globalHeroServerAddress !== ''): ?> data-copy-ip="<?= htmlspecialchars($globalHeroServerAddress, ENT_QUOTES, 'UTF-8') ?>" data-copy-label="Hemen Oyna"<?php endif; ?>>
                    <span class="global-page-hero__play-copy-wrap">
                      <strong>Hemen Oyna</strong>
                      <small data-copy-text><?= htmlspecialchars($globalHeroServerAddress !== '' ? $globalHeroServerAddress : 'IP Ayarlanmadı', ENT_QUOTES, 'UTF-8') ?></small>
                    </span>
                    <span class="global-page-hero__play-icon" aria-hidden="true"><?= $this->render('components.ui.icon', ['name' => 'copy']) ?></span>
                  </button>
                  <div class="global-page-hero__play-meta">
                    <?php if ($globalHeroServerVersion !== ''): ?><span class="global-page-hero__play-version"><?= htmlspecialchars($globalHeroServerVersion, ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                    <span class="global-page-hero__play-status" data-state="<?= htmlspecialchars($globalHeroServerState, ENT_QUOTES, 'UTF-8') ?>"><i aria-hidden="true"></i><?= htmlspecialchars($globalHeroStatusText, ENT_QUOTES, 'UTF-8') ?></span>
                  </div>
                </div>
              </div>
            </div>
            <?php if ($globalHeroServerAddress !== '' && \Warext\MinecraftWeb\Support\StudioText::enabled($theme, 'global_hero.show_server')): ?>
            <aside class="global-page-hero__server" aria-label="<?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme, 'global_hero.server_label', 'Sunucu durumu'), ENT_QUOTES, 'UTF-8') ?>">
              <img src="<?= htmlspecialchars($resolvedServerIcon, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars((string) $siteName, ENT_QUOTES, 'UTF-8') ?>" width="72" height="72" decoding="async">
              <div class="global-page-hero__server-info">
                <span class="global-page-hero__server-label"><i class="global-page-hero__status-dot" data-state="<?= htmlspecialchars($globalHeroServerState, ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme, 'global_hero.server_label', 'Sunucu durumu'), ENT_QUOTES, 'UTF-8') ?></span>
                <strong><?= htmlspecialchars((string) ($serverStatus['label'] ?? 'Henüz public sunucu tanımlanmadı'), ENT_QUOTES, 'UTF-8') ?></strong>
                <?php if ($globalHeroServerAddress !== ''): ?><button type="button" data-copy-ip="<?= htmlspecialchars($globalHeroServerAddress, ENT_QUOTES, 'UTF-8') ?>" data-copy-label="Sunucu adresini kopyala"><span data-copy-text><?= htmlspecialchars($globalHeroServerAddress, ENT_QUOTES, 'UTF-8') ?></span> <?= $this->render('components.ui.icon', ['name' => 'copy']) ?></button><?php endif; ?>
              </div>
            </aside>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <?php if (count($globalHeroSlides) > 1): ?>
      <div class="global-page-hero__controls" aria-label="Karşılama slaytları">
        <button type="button" data-global-hero-prev aria-label="Önceki slayt"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg></button>
        <div><?php foreach ($globalHeroSlides as $slideIndex => $_slide): ?><button type="button" data-global-hero-dot="<?= $slideIndex ?>" aria-label="<?= $slideIndex + 1 ?>. slaytı göster" aria-current="<?= $slideIndex === 0 ? 'true' : 'false' ?>"></button><?php endforeach; ?></div>
        <button type="button" data-global-hero-next aria-label="Sonraki slayt"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg></button>
      </div>
    <?php endif; ?>
  </section>
<?php endif; ?>
<main id="main-content" tabindex="-1"<?= $showMemberSidebar ? ' class="member-layout ' . ($showMemberAppShell ? 'member-layout--app' : 'member-layout--' . $memberAppShellMode) . '"' : '' ?>>
  <?php if ($showMemberSidebar): ?>
    <?= $this->render('components.member-sidebar', get_defined_vars()) ?>
    <div class="member-layout__content">
      <?php if ($showMemberAppShell): ?><div class="member-app-page"><?= $content ?></div><?php else: ?><?= $content ?><?php endif; ?>
    </div>
  <?php else: ?>
    <?= $content ?>
  <?php endif; ?>
</main>
<?php if (!$showMemberSidebar): ?>
  <?= $this->render('components.prefooter-cta', get_defined_vars()) ?>
  <?= $this->render('components.footer', get_defined_vars()) ?>
<?php endif; ?>
<div class="ui-toast-region" data-toast-region aria-live="polite" aria-atomic="false"></div>
<?= $this->render('components.cookie-consent', get_defined_vars()) ?>
<?php foreach (($theme['scripts'] ?? []) as $themeScript): ?><script src="<?= htmlspecialchars((string) $themeScript, ENT_QUOTES, 'UTF-8') ?>" defer></script><?php endforeach; ?>
<?php if (($locale ?? 'tr') !== 'tr'): ?><script>window.WarextClientTranslations = <?= json_encode($clientTranslations ?? [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script><?php endif; ?>
<script src="/assets/rich-editor-jodit.js?v=1" defer></script>
<script src="/assets/app.js?v=<?= rawurlencode($jsVersion) ?>" defer></script>
<script src="/assets/cookie-consent.js?v=<?= rawurlencode($coreAssetVersion('assets/cookie-consent.js')) ?>" defer></script>
<script>if('serviceWorker' in navigator){window.addEventListener('load',()=>navigator.serviceWorker.register('/sw.js').catch(()=>{}));}</script>
</body>
</html>





