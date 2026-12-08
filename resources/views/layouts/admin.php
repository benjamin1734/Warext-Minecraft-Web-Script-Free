<?php
$permissions = is_array($adminPermissions ?? null) ? $adminPermissions : [];
$currentAdminPath = is_string($currentPath ?? null) ? $currentPath : '/admin';
$adminUser = is_array($shellUser ?? null) ? $shellUser : [];
$can = static function (string|array $required) use ($permissions): bool {
    foreach ((array) $required as $key) {
        if (($permissions[$key] ?? false) === true) {
            return true;
        }
    }
    return false;
};
$groups = [
    'Genel' => [
        ['label'=>'Genel Bakış','href'=>'/admin','icon'=>'circle','permission'=>'admin.access','exact'=>true],
        ['label'=>'Kullanıcılar','href'=>'/admin/users','icon'=>'users','permission'=>'users.view'],
    ],
    'İçerik Yönetimi' => [
        ['label'=>'İçerik','href'=>'/admin/content','icon'=>'file-text','permission'=>'content.manage'],
    ],
    'Topluluk' => [
        ['label'=>'Forum ve öneriler · Pro','href'=>'/pro?feature=forum','icon'=>'message-square','permission'=>'admin.access'],
        ['label'=>'Başvurular','href'=>'/admin/applications','icon'=>'inbox','permission'=>'applications.manage'],
        ['label'=>'Oy sistemi ve ödüller · Pro','href'=>'/pro?feature=reward-definitions','icon'=>'trophy','permission'=>'admin.access'],
        ['label'=>'Destek sistemi · Pro','href'=>'/pro?feature=support','icon'=>'message-square','permission'=>'admin.access'],
        ['label'=>'Oyunlar ve ödüller · Pro','href'=>'/pro?feature=rewards','icon'=>'gift','permission'=>'admin.access'],
    ],
    'Bağlantılar' => [
        ['label'=>'Entegrasyonlar','href'=>'/admin/integrations','icon'=>'external-link','permission'=>'integrations.manage'],
    ],
    'Güvenlik & Denetim' => [
        ['label'=>'Sistem Sağlığı','href'=>'/admin/system/health','icon'=>'shield','permission'=>'system.manage'],
        ['label'=>'Roller ve İzinler','href'=>'/admin/roles','icon'=>'users','permission'=>'system.manage'],
        ['label'=>'Turnstile / Bot Koruması','href'=>'/admin/security','icon'=>'shield','permission'=>'integrations.manage'],
        ['label'=>'Audit Kayıtları','href'=>'/admin/audit','icon'=>'file-text','permission'=>'audit.view'],
        ['label'=>'Uygulama Logları','href'=>'/admin/logs','icon'=>'file-text','permission'=>'system.manage'],
    ],
    'Mağaza & Operasyon' => [
        ['label'=>'Siparişler','href'=>'/admin/orders','icon'=>'file-text','permission'=>'orders.manage'],
        ['label'=>'Ödemeler','href'=>'/admin/payments','icon'=>'wallet','permission'=>'payments.manage'],
        ['label'=>'Cüzdan','href'=>'/admin/wallet','icon'=>'wallet','permission'=>'wallet.manage'],
        ['label'=>'Kuponlar · Pro','href'=>'/pro?feature=coupons','icon'=>'ticket','permission'=>'admin.access'],
        ['label'=>'Hediye kartları · Pro','href'=>'/pro?feature=gift-cards','icon'=>'gift','permission'=>'admin.access'],
        ['label'=>'Bakiye transferi · Pro','href'=>'/pro?feature=wallet-transfers','icon'=>'repeat','permission'=>'admin.access'],
        ['label'=>'Kategoriler','href'=>'/admin/store/categories','icon'=>'folder','permission'=>'store.catalog.manage'],
        ['label'=>'Ürünler','href'=>'/admin/store/products','icon'=>'package','permission'=>'store.catalog.manage'],
        ['label'=>'Kampanyalar','href'=>'/admin/store/campaigns','icon'=>'sparkles','permission'=>'store.catalog.manage'],
        ['label'=>'Teslimatlar','href'=>'/admin/delivery','icon'=>'send','permission'=>'delivery.manage'],
    ],
    'Minecraft' => [
        ['label'=>'Sunucular','href'=>'/admin/minecraft/servers','icon'=>'server','permission'=>'minecraft.servers.manage'],
        ['label'=>'Oyun Grupları','href'=>'/admin/minecraft/groups','icon'=>'layers','permission'=>'minecraft.servers.manage'],
        ['label'=>'Oyuncu etkinliği · Pro','href'=>'/pro?feature=player-activity','icon'=>'activity','permission'=>'admin.access'],
        ['label'=>'Komut Şablonları · Pro','href'=>'/pro?feature=command-templates','icon'=>'file-text','permission'=>'admin.access'],
        ['label'=>'Teslimat Kuyruğu','href'=>'/admin/minecraft/queue','icon'=>'inbox','permission'=>'delivery.manage'],
    ],
    'Yapılandırma' => [
        ['label'=>'Ayarlar','href'=>'/admin/settings','icon'=>'edit-3','permission'=>'settings.manage'],
        ['label'=>'Theme Studio','href'=>'/admin/themes','icon'=>'sparkles','permission'=>'themes.manage'],
        ['label'=>'Ana Sayfa Builder','href'=>'/admin/homepage','icon'=>'folder','permission'=>'settings.manage'],
        ['label'=>'Permission QA','href'=>'/admin/permissions/qa','icon'=>'shield','permission'=>'system.manage'],
        ['label'=>'Yedekleme ve Güncelleme','href'=>'/admin/updates','icon'=>'download','permission'=>['updates.manage','backups.manage']],
    ],
];

$visibleGroups = [];
$activeGroup = 'Yönetim';
foreach ($groups as $groupLabel => $items) {
    foreach ($items as $item) {
        if (!$can($item['permission'])) {
            continue;
        }
        $href = (string) $item['href'];
        $active = !empty($item['exact'])
            ? $currentAdminPath === $href
            : ($currentAdminPath === $href || str_starts_with($currentAdminPath, $href . '/'));
        $item['active'] = $active;
        $visibleGroups[$groupLabel][] = $item;
        if ($active) {
            $activeGroup = $groupLabel;
        }
    }
}
$pageTitleText = (string) ($pageTitle ?? 'Genel Bakış');
$pageActions = is_array($adminActions ?? null) ? $adminActions : [];
$adminThemeBranding = is_array($theme['manifest']['branding'] ?? null) ? $theme['manifest']['branding'] : [];
$adminSafeAssetUrl = static function (mixed $value): ?string {
    if (!is_string($value)) {
        return null;
    }
    $value = trim($value);
    if ($value === '') {
        return null;
    }
    if (str_starts_with($value, '/') && !str_starts_with($value, '//')) {
        return $value;
    }
    return preg_match('#^https://#i', $value) === 1 ? $value : null;
};
$adminBrandLogo = $adminSafeAssetUrl($brandLogoLight ?? null)
    ?? $adminSafeAssetUrl($brandLogoDark ?? null)
    ?? $adminSafeAssetUrl($adminThemeBranding['logo_light'] ?? null)
    ?? $adminSafeAssetUrl($adminThemeBranding['logo_dark'] ?? null)
    ?? $adminSafeAssetUrl($adminThemeBranding['logo'] ?? null);
$adminFavicon = $adminSafeAssetUrl($adminThemeBranding['favicon'] ?? null)
    ?? '/assets/brand/warext-server-logo-v1.png';
$adminBrandName = trim((string) ($brandShort ?? '')) ?: 'WAREXT';
$displayName = trim((string) ($adminUser['display_name'] ?? ''));
if ($displayName === '') {
    $displayName = (string) ($adminUser['username'] ?? 'Yönetici');
}
$initial = mb_strtoupper(mb_substr($displayName, 0, 1));
?>
<!doctype html>
<html lang="tr" data-theme="<?= htmlspecialchars((string) ($theme['key'] ?? 'default'), ENT_QUOTES, 'UTF-8') ?>" style="<?= htmlspecialchars((string) ($theme['css_variables'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="color-scheme" content="dark light">
  <link rel="icon" type="image/png" href="<?= htmlspecialchars($adminFavicon, ENT_QUOTES, 'UTF-8') ?>">
  <link rel="apple-touch-icon" href="<?= htmlspecialchars($adminFavicon, ENT_QUOTES, 'UTF-8') ?>">
  <title><?= htmlspecialchars($pageTitleText, ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string) $siteName, ENT_QUOTES, 'UTF-8') ?></title>
  <link rel="stylesheet" href="/assets/app.css?v=<?= rawurlencode((string) (@filemtime(dirname(__DIR__, 3) . '/public/assets/app.css') ?: 0)) ?>">
</head>
<body class="admin-body admin-v3-body">
<a class="skip-link" href="#admin-content">İçeriğe geç</a>
<div class="admin-v3-shell">
  <aside id="admin-sidebar" class="admin-v3-sidebar" data-admin-sidebar aria-label="Yönetim navigasyonu">
    <div class="admin-v3-sidebar__brand">
      <a href="/admin" aria-label="<?= htmlspecialchars($adminBrandName, ENT_QUOTES, 'UTF-8') ?> yönetim paneli">
        <?php if ($adminBrandLogo !== null): ?><img class="admin-v3-sidebar__brand-logo" src="<?= htmlspecialchars($adminBrandLogo, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($adminBrandName, ENT_QUOTES, 'UTF-8') ?>" width="150" height="40">
        <?php else: ?><span class="admin-v3-brand-mark" aria-hidden="true"><img src="/assets/brand/warext-server-logo-v1.png" alt="" width="38" height="38"></span><span><strong><?= htmlspecialchars($adminBrandName, ENT_QUOTES, 'UTF-8') ?></strong><small>CONTROL CENTER</small></span><?php endif; ?>
      </a>
      <button class="admin-v3-sidebar__close" type="button" data-admin-toggle aria-label="Yönetim menüsünü kapat" aria-controls="admin-sidebar" aria-expanded="false"><?= $this->render('components.ui.icon',['name'=>'close']) ?></button>
    </div>

    <div class="admin-nav-search">
      <label for="admin-nav-search">Menüde ara</label>
      <div><input id="admin-nav-search" type="search" placeholder="Örn. Turnstile, ürün, kullanıcı" autocomplete="off" data-admin-nav-search><kbd>Ctrl K</kbd></div>
      <p data-admin-nav-empty hidden>Bu aramayla eşleşen yönetim sayfası yok. Başka bir kelime dene.</p>
    </div>

    <nav class="admin-v3-nav">
      <?php foreach ($visibleGroups as $groupLabel => $items): ?>
        <section class="admin-v3-nav__group" data-admin-nav-group>
          <h2><?= htmlspecialchars($groupLabel, ENT_QUOTES, 'UTF-8') ?></h2>
          <div>
            <?php foreach ($items as $item): ?>
              <a data-admin-nav-item class="<?= !empty($item['active']) ? 'is-active' : '' ?>" href="<?= htmlspecialchars((string)$item['href'], ENT_QUOTES, 'UTF-8') ?>"<?= !empty($item['active']) ? ' aria-current="page"' : '' ?>>
                <span aria-hidden="true"><?= $this->render('components.ui.icon',['name'=>(string)$item['icon']]) ?></span>
                <span><?= htmlspecialchars((string)$item['label'], ENT_QUOTES, 'UTF-8') ?></span>
              </a>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endforeach; ?>
    </nav>

    <div class="admin-v3-sidebar__footer">
      <div class="admin-v3-user">
        <span class="admin-v3-user__avatar" aria-hidden="true"><?= htmlspecialchars($initial, ENT_QUOTES, 'UTF-8') ?></span>
        <span><strong><?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars((string)($adminUser['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?></small></span>
      </div>
      <a class="admin-v3-site-link" href="/"><?= $this->render('components.ui.icon',['name'=>'external-link']) ?> Siteyi Aç</a>
    </div>
  </aside>
  <button class="admin-v3-overlay" type="button" data-admin-overlay aria-label="Yönetim menüsünü kapat" tabindex="-1"></button>

  <div class="admin-v3-main">
    <header class="admin-v3-topbar">
      <div class="admin-v3-topbar__left">
        <button class="admin-v3-mobile-toggle" type="button" data-admin-toggle aria-expanded="false" aria-controls="admin-sidebar" aria-label="Yönetim menüsünü aç"><?= $this->render('components.ui.icon',['name'=>'menu']) ?></button>
        <nav class="admin-v3-breadcrumb" aria-label="Yönetim yolu">
          <a href="/admin">Yönetim</a><span>/</span>
          <?php if ($activeGroup !== 'Yönetim'): ?><span><?= htmlspecialchars($activeGroup, ENT_QUOTES, 'UTF-8') ?></span><span>/</span><?php endif; ?>
          <strong><?= htmlspecialchars($pageTitleText, ENT_QUOTES, 'UTF-8') ?></strong>
        </nav>
      </div>
      <div class="admin-v3-topbar__actions">
        <?php foreach ($pageActions as $action):
          if (!is_array($action)) continue;
          $permission=(string)($action['permission']??'admin.access');
          if (!$can($permission)) continue;
          $url=(string)($action['url']??'');
          if ($url==='' || !str_starts_with($url,'/') || str_starts_with($url,'//')) continue;
        ?>
          <a class="btn" href="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?>"><?= $this->render('components.ui.icon',['name'=>(string)($action['icon']??'arrow-right')]) ?> <?= htmlspecialchars((string)($action['label']??'Aç'), ENT_QUOTES, 'UTF-8') ?></a>
        <?php endforeach; ?>
        <?php if (($permissions['system.manage'] ?? false) === true): ?><a class="btn" href="/admin/system/health"><?= $this->render('components.ui.icon',['name'=>'shield']) ?> Sistem</a><?php endif; ?>
        <a class="btn" href="/"><?= $this->render('components.ui.icon',['name'=>'external-link']) ?> Site</a>
      </div>
    </header>
    <main id="admin-content" class="admin-v3-content" tabindex="-1"><?= $content ?></main>
  </div>
</div>
<script src="/assets/app.js?v=<?= rawurlencode((string) (@filemtime(dirname(__DIR__, 3) . '/public/assets/app.js') ?: 0)) ?>" defer></script>
</body>
</html>
