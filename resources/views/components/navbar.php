<?php
$currentPath = is_string($currentPath ?? null) ? $currentPath : '/';
$headerConfig = is_array($headerConfig ?? null) ? $headerConfig : [];
$headerVariant = in_array(($headerConfig['variant'] ?? null), ['sticky', 'solid', 'transparent'], true)
    ? (string) $headerConfig['variant']
    : 'sticky';
$headerDensity = in_array(($headerConfig['density'] ?? null), ['comfortable', 'compact'], true)
    ? (string) $headerConfig['density']
    : 'comfortable';
$logoVariant = in_array(($headerConfig['logo_variant'] ?? null), ['auto', 'light', 'dark', 'text'], true)
    ? (string) $headerConfig['logo_variant']
    : 'auto';
$megaMenu = ($headerConfig['mega_menu'] ?? false) === true;
$showIp = ($headerConfig['show_ip'] ?? true) === true;
$showDiscord = ($headerConfig['show_discord'] ?? true) === true;
$showCart = ($headerConfig['show_cart'] ?? true) === true;
$showNotifications = ($headerConfig['show_notifications'] ?? true) === true;
$transparentOverHero = ($headerConfig['transparent_over_hero'] ?? false) === true;
$serverAddress = is_array($serverStatus ?? null) && is_string($serverStatus['address'] ?? null)
    ? trim((string) $serverStatus['address']) : '';
$discordUrl = is_string($discordUrl ?? null) ? $discordUrl : null;
$themeManifest = is_array($theme['manifest'] ?? null) ? $theme['manifest'] : [];
$modeConfig = is_array($themeManifest['mode'] ?? null) ? $themeManifest['mode'] : [];
$modePolicy = in_array(($modeConfig['policy'] ?? null), ['user','light','dark','system'], true)
    ? (string) $modeConfig['policy']
    : 'dark';
$showModeToggle = $modePolicy === 'user' && (($modeConfig['user_choice'] ?? false) === true);
$memberSurfacePrefixes = ['/profile', '/account', '/siparisler', '/orders', '/cuzdan', '/wallet', '/envanter', '/inventory', '/favoriler', '/bildirimler', '/mesajlar', '/haberler', '/duyurular', '/haber', '/sunucu'];
$isMemberSurface = $shellUser !== null && is_string($currentPath ?? null) && array_reduce(
    $memberSurfacePrefixes,
    static fn(bool $matched, string $prefix): bool => $matched || $currentPath === $prefix || str_starts_with($currentPath, $prefix . '/'),
    false
);

$isAuthSurface = $shellUser === null && in_array($currentPath, ['/login', '/register', '/password/forgot', '/password/reset'], true);
$showHeaderSearch = true;
$headerSearchClass = $isAuthSurface ? 'member-header-search member-header-search--auth' : 'member-header-search';
$primaryNav = is_array($primaryNav ?? null) ? $primaryNav : [];
$enabledModules = is_array($enabledModules ?? null) ? $enabledModules : [];
$showIp = $showIp && (!array_key_exists('minecraft', $enabledModules) || $enabledModules['minecraft'] === true);
$navModuleByPath = [
    '/sunucu' => 'minecraft', '/haberler' => 'content', '/duyurular' => 'content',
    '/magaza' => 'store', '/uyeler' => 'auth',
];
$primaryNav = array_values(array_filter($primaryNav, static function (array $item) use ($enabledModules, $navModuleByPath): bool {
    $module = $navModuleByPath[(string) ($item['href'] ?? '')] ?? null;
    return $module === null || !array_key_exists($module, $enabledModules) || $enabledModules[$module] === true;
}));
if (!array_filter($primaryNav, static fn(array $item): bool => (string) ($item['href'] ?? '') === '/uyeler')) {
    $primaryNav[] = ['href' => '/uyeler', 'label' => 'Üyeler'];
}
$moreNav = [];$accountNav = $shellUser === null ? [] : [
    ['href' => '/profile', 'label' => 'Profilim'],
    ['href' => '/bildirimler', 'label' => 'Bildirimlerim'],
    ['href' => '/siparisler', 'label' => 'Siparişlerim'],
    ['href' => '/envanter', 'label' => 'Envanterim'],
    ['href' => '/favoriler', 'label' => 'Favorilerim'],
    ['href' => '/cuzdan', 'label' => 'Cüzdanım'],
];
$accountModuleByPath = [
    '/bildirimler' => 'notifications',
    '/siparisler' => 'store', '/envanter' => 'inventory', '/favoriler' => 'store',
    '/cuzdan' => 'wallet',
];
$accountNav = array_values(array_filter($accountNav, static function (array $item) use ($enabledModules, $accountModuleByPath): bool {
    $module = $accountModuleByPath[(string) ($item['href'] ?? '')] ?? null;
    return $module === null || !array_key_exists($module, $enabledModules) || $enabledModules[$module] === true;
}));
$serverState = is_array($serverStatus ?? null) ? (string) ($serverStatus['state'] ?? 'unknown') : 'unknown';
if (!in_array($serverState, ['online','offline','unknown'], true)) $serverState = 'unknown';
$isCartActive = $currentPath === '/sepet' || str_starts_with($currentPath, '/checkout');
$isNotificationsActive = $currentPath === '/bildirimler' || str_starts_with($currentPath, '/bildirimler/');
$isAccountActive = false;
foreach ($accountNav as $accountItem) {
    $href = (string) $accountItem['href'];
    if ($currentPath === $href || str_starts_with($currentPath, $href . '/')) {
        $isAccountActive = true;
        break;
    }
}
?>
<header class="site-header site-header-v2<?= $isAuthSurface ? ' site-header-v2--auth' : '' ?>" data-header-variant="<?= htmlspecialchars($headerVariant, ENT_QUOTES, 'UTF-8') ?>" data-header-density="<?= htmlspecialchars($headerDensity, ENT_QUOTES, 'UTF-8') ?>" data-header-transparent-hero="<?= $transparentOverHero ? '1' : '0' ?>" data-header-scroll>
  <div class="container header-shell">
    <?= $this->render('components.navbar.brand', get_defined_vars()) ?>
    <div class="header-desktop-nav">
      <?= $this->render('components.navbar.desktop-nav', get_defined_vars()) ?>
    </div>
    <div class="header-tools">
      <?php if ($showHeaderSearch): ?>
        <form class="<?= htmlspecialchars($headerSearchClass, ENT_QUOTES, 'UTF-8') ?>" method="get" action="/haberler" role="search">
          <?= $this->render('components.ui.icon', ['name' => 'search']) ?>
          <input type="search" name="q" value="<?= htmlspecialchars((string) ($searchQuery ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="Sunucu, oyuncu veya içerik ara..." aria-label="Sunucu, oyuncu veya içerik ara">
        </form>
      <?php endif; ?>
      <?php if ($showIp && $serverAddress !== ''): ?>
        <button class="header-server-pill" type="button" data-copy-ip="<?= htmlspecialchars($serverAddress, ENT_QUOTES, 'UTF-8') ?>" data-copy-label="IP Kopyala" aria-label="Sunucu IP adresini kopyala: <?= htmlspecialchars($serverAddress, ENT_QUOTES, 'UTF-8') ?>" title="Sunucu IP adresini kopyala">
          <span class="header-server-pill__dot" data-state="<?= htmlspecialchars($serverState, ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></span>
          <span class="header-server-pill__copy"><small><?= htmlspecialchars((string) ($serverStatus['label'] ?? 'Sunucu'), ENT_QUOTES, 'UTF-8') ?></small><strong data-copy-text><?= htmlspecialchars($serverAddress, ENT_QUOTES, 'UTF-8') ?></strong></span>
          <?= $this->render('components.ui.icon', ['name' => 'copy']) ?>
        </button>
      <?php endif; ?>
      <?php if ($serverAddress === ''): ?>
        <span class="header-server-pill header-server-pill--unknown" role="status">
          <span class="header-server-pill__dot" data-state="unknown" aria-hidden="true"></span>
          <span class="header-server-pill__copy"><small>Sunucu durumu</small><strong>Henüz ayarlanmadı</strong></span>
        </span>
      <?php endif; ?>
      <?php if ($showDiscord && $discordUrl !== null): ?>
        <a class="header-community-action" href="<?= htmlspecialchars($discordUrl, ENT_QUOTES, 'UTF-8') ?>" aria-label="Topluluğa katıl" title="Topluluğa katıl" rel="noopener noreferrer">
          <?= $this->render('components.ui.icon', ['name' => 'users']) ?>
          <span class="header-action-label">Topluluk</span>
        </a>
      <?php endif; ?>
      <details class="header-locale-menu"><summary class="header-icon-action header-language-action" aria-label="Dil seç"><span class="header-language-action__icon" aria-hidden="true">🌐</span><span class="header-language-action__code"><?= htmlspecialchars(strtoupper((string) ($locale ?? 'tr')), ENT_QUOTES, 'UTF-8') ?></span></summary><div class="header-locale-menu__items"><?php foreach (($availableLocales ?? []) as $availableLocale): if (!is_array($availableLocale)) continue; $code=(string)($availableLocale['code']??'tr'); ?><a lang="<?= htmlspecialchars($code, ENT_QUOTES, 'UTF-8') ?>" href="/dil/<?= rawurlencode($code) ?>?return_to=<?= rawurlencode((string) ($currentPath ?? '/')) ?>"><?= htmlspecialchars((string)($availableLocale['native_name']??$code), ENT_QUOTES, 'UTF-8') ?></a><?php endforeach; ?></div></details>
      <?php if ($showModeToggle): ?>
        <button class="header-icon-action theme-mode-toggle" type="button" data-theme-mode-toggle aria-label="Tema modunu değiştir" title="Tema modunu değiştir">
          <span class="theme-mode-icon theme-mode-icon--light" aria-hidden="true"><?= $this->render('components.ui.icon', ['name' => 'sun']) ?></span>
          <span class="theme-mode-icon theme-mode-icon--dark" aria-hidden="true"><?= $this->render('components.ui.icon', ['name' => 'moon']) ?></span>
        </button>
      <?php endif; ?>
      <?php if ($shellUser !== null): ?>
        <?php if (!empty($shellCanAdmin)): ?>
          <a class="header-icon-action header-admin-shortcut" href="/admin" aria-label="Yönetim paneli" title="Yönetim paneli">
            <?= $this->render('components.ui.icon', ['name' => 'server']) ?>
          </a>
        <?php endif; ?>
        <?php if ($showCart): ?><a class="header-icon-action header-cart-action<?= $isCartActive ? ' is-active' : '' ?>" href="/sepet" aria-label="Sepet"<?= $isCartActive ? ' aria-current="page"' : '' ?>>
          <?= $this->render('components.ui.icon', ['name' => 'cart']) ?>
          <?php if ((int) ($shellCartQuantity ?? 0) > 0): ?><span class="header-count-badge"><?= (int) min(99, (int) $shellCartQuantity) ?><?= (int) $shellCartQuantity > 99 ? '+' : '' ?></span><?php endif; ?>
        </a><?php endif; ?>
        <?php if ($showNotifications): ?><?= $this->render('components.navbar.notifications', get_defined_vars()) ?><?php endif; ?>
        <?= $this->render('components.navbar.user-menu', get_defined_vars()) ?>
      <?php else: ?>
        <div class="header-auth-actions">
          <?= $this->render('components.ui.button', ['label' => 'Giriş Yap', 'href' => '/login', 'variant' => 'ghost', 'size' => 'sm']) ?>
          <?= $this->render('components.ui.button', ['label' => 'Kayıt Ol', 'href' => '/register', 'variant' => 'primary', 'size' => 'sm']) ?>
        </div>
      <?php endif; ?>
      <button id="mobile-nav-trigger" class="header-icon-action header-mobile-toggle" type="button" data-ui-open="#mobile-navigation" aria-expanded="false" aria-controls="mobile-navigation" aria-label="Menüyü aç">
        <?= $this->render('components.ui.icon', ['name' => 'menu']) ?>
      </button>
    </div>
  </div>
  <?= $this->render('components.navbar.mobile-drawer', get_defined_vars()) ?>
</header>
