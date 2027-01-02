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
$groupIcons = [
    'Genel' => 'circle',
    'Kullanıcı Yönetimi' => 'users',
    'İçerik & Haberler' => 'file-text',
    'Forum Sistemi' => 'message-square',
    'Topluluk' => 'users',
    'Mağaza Sistemi' => 'package',
    'VIP Sistemi' => 'trophy',
    'Minecraft' => 'server',
    'Bağlantılar' => 'external-link',
    'Güvenlik & Denetim' => 'shield',
    'Tema Yönetimi' => 'sparkles',
];
$groups = [
    'Genel' => [
        ['label'=>'Genel Bakış','href'=>'/admin','icon'=>'circle','permission'=>'admin.access','exact'=>true],
        ['label'=>'Ayarlar','href'=>'/admin/settings','icon'=>'edit-3','permission'=>'settings.view'],
        ['label'=>'Diller ve Çeviriler','href'=>'/admin/languages','icon'=>'globe','permission'=>'settings.languages.manage'],
        ['label'=>'Yedekleme ve Güncelleme','href'=>'/admin/updates','icon'=>'download','permission'=>['updates.view','backups.view']],
    ],
    'Kullanıcı Yönetimi' => [
        ['label'=>'Kullanıcılar','href'=>'/admin/users','icon'=>'users','permission'=>'users.view'],
        ['label'=>'Roller ve İzinler','icon'=>'shield','children'=>[
            ['label'=>'Rol Listesi','href'=>'/admin/roles','icon'=>'users','permission'=>'roles.view','exact'=>true],
            ['label'=>'Rol Ekle','href'=>'/admin/roles/new','icon'=>'plus','permission'=>'roles.create','exact'=>true],
            ['label'=>'Toplu İzin Yönetimi','href'=>'/admin/roles?tab=bulk','icon'=>'shield','permission'=>'roles.permissions.bulk_assign','exactQuery'=>true],
        ]],
        ['label'=>'Permission QA','href'=>'/admin/permissions/qa','icon'=>'shield','permission'=>'permissions.catalog.view'],
    ],
    'İçerik & Haberler' => [
        ['label'=>'Genel Bakış','href'=>'/admin/content','icon'=>'file-text','permission'=>'content.view','exact'=>true],
        ['label'=>'Haber Yönetimi','icon'=>'file-text','children'=>[
            ['label'=>'Haberler','href'=>'/admin/content?area=posts','icon'=>'file-text','permission'=>'content.view','exactQuery'=>true],
            ['label'=>'Haber Ekle','href'=>'/admin/content?area=posts&action=create','icon'=>'plus','permission'=>'content.view','exactQuery'=>true],
        ]],
        ['label'=>'Kategoriler','href'=>'/admin/content?area=categories','icon'=>'folder','permission'=>'content.view','exactQuery'=>true],
        ['label'=>'Sayfalar','href'=>'/admin/content?area=pages','icon'=>'file-text','permission'=>'content.view','exactQuery'=>true],
        ['label'=>'Duyurular','href'=>'/admin/content?area=announcements','icon'=>'sparkles','permission'=>'content.view','exactQuery'=>true],
        ['label'=>'Etiketler & Yorumlar','href'=>'/admin/content?area=comments','icon'=>'message-square','permission'=>'content.view'],
    ],
    'Forum Sistemi' => [
        ['label'=>'Forum Listesi','href'=>'/pro?feature=forum','pro'=>true,'icon'=>'message-square','permission'=>'admin.access'],
        ['label'=>'Forum Ayarları','href'=>'/pro?feature=forum','pro'=>true,'icon'=>'edit-3','permission'=>'admin.access'],
        ['label'=>'Forum Kategorileri','href'=>'/pro?feature=forum','pro'=>true,'icon'=>'folder','permission'=>'admin.access'],
        ['label'=>'Konu & Rapor Moderasyonu','href'=>'/pro?feature=forum','pro'=>true,'icon'=>'shield','permission'=>'admin.access'],
    ],
    'Topluluk' => [
        ['label'=>'Başvuru Sistemi','icon'=>'inbox','children'=>[
            ['label'=>'Başvuru Kuyruğu','href'=>'/pro?feature=applications','pro'=>true,'icon'=>'inbox','permission'=>'admin.access'],
            ['label'=>'Başvuru Formları','href'=>'/pro?feature=applications','pro'=>true,'icon'=>'edit-3','permission'=>'admin.access'],
        ]],
        ['label'=>'Oy Sistemi','icon'=>'trophy','children'=>[
            ['label'=>'Oy Siteleri & Olaylar','href'=>'/pro?feature=reward-definitions','pro'=>true,'icon'=>'trophy','permission'=>'admin.access'],
            ['label'=>'Oy Sitesi Ekle / Ayarlar','href'=>'/pro?feature=reward-definitions','pro'=>true,'icon'=>'plus','permission'=>'admin.access'],
        ]],
        ['label'=>'Destek Sistemi','icon'=>'message-square','children'=>[
            ['label'=>'Talep Kuyruğu','href'=>'/pro?feature=support','pro'=>true,'icon'=>'message-square','permission'=>'admin.access'],
            ['label'=>'Destek Kategorileri','href'=>'/pro?feature=support','pro'=>true,'icon'=>'folder','permission'=>'admin.access'],
            ['label'=>'Hazır Cevap & Yardım','href'=>'/pro?feature=support','pro'=>true,'icon'=>'file-text','permission'=>'admin.access'],
        ]],
        ['label'=>'Oyun Sistemi','icon'=>'gift','children'=>[
            ['label'=>'Genel Bakış','href'=>'/pro?feature=rewards','pro'=>true,'icon'=>'circle','permission'=>'admin.access'],
            ['label'=>'Sandıklar','href'=>'/pro?feature=rewards','pro'=>true,'icon'=>'package','permission'=>'admin.access'],
            ['label'=>'Kart Oyunları','href'=>'/pro?feature=rewards','pro'=>true,'icon'=>'sparkles','permission'=>'admin.access'],
            ['label'=>'Çekilişler','href'=>'/pro?feature=rewards','pro'=>true,'icon'=>'trophy','permission'=>'admin.access'],
            ['label'=>'Ödül Havuzları','href'=>'/pro?feature=rewards','pro'=>true,'icon'=>'gift','permission'=>'admin.access'],
        ]],
    ],
    'Mağaza Sistemi' => [
        ['label'=>'Ürünler & Kategoriler','icon'=>'package','children'=>[
            ['label'=>'Ürünler','href'=>'/admin/store/products','icon'=>'package','permission'=>'store.products.view','exact'=>true],
            ['label'=>'Ürün Ekle','href'=>'/admin/store/products/new','icon'=>'plus','permission'=>'store.products.view','exact'=>true],
            ['label'=>'Kategoriler','href'=>'/admin/store/categories','icon'=>'folder','permission'=>'store.categories.view','exact'=>true],
            ['label'=>'Kategori Ekle','href'=>'/admin/store/categories/new','icon'=>'plus','permission'=>'store.categories.view','exact'=>true],
        ]],
        ['label'=>'Kampanya & Kuponlar','icon'=>'sparkles','children'=>[
            ['label'=>'Kampanyalar','href'=>'/admin/store/campaigns','icon'=>'sparkles','permission'=>'store.campaigns.view'],
            ['label'=>'Kuponlar','href'=>'/pro?feature=coupons','pro'=>true,'icon'=>'ticket','permission'=>'admin.access'],
        ]],
        ['label'=>'Sipariş & Finans','icon'=>'wallet','children'=>[
            ['label'=>'Siparişler','href'=>'/admin/orders','icon'=>'file-text','permission'=>'orders.view'],
            ['label'=>'Ödemeler','href'=>'/admin/payments','icon'=>'wallet','permission'=>'payments.view'],
            ['label'=>'Cüzdan','href'=>'/admin/wallet','icon'=>'wallet','permission'=>'wallet.view'],
            ['label'=>'Teslimatlar','href'=>'/admin/delivery','icon'=>'send','permission'=>'delivery.jobs.view'],
        ]],
    ],
    'VIP Sistemi' => [
        ['label'=>'VIP Paketleri','icon'=>'trophy','children'=>[
            ['label'=>'VIP Listesi','href'=>'/pro?feature=global-vip','pro'=>true,'icon'=>'trophy','permission'=>'admin.access'],
            ['label'=>'VIP Ekle','href'=>'/pro?feature=global-vip','pro'=>true,'icon'=>'plus','permission'=>'admin.access'],
        ]],
        ['label'=>'Özellikler & Global','icon'=>'sparkles','children'=>[
            ['label'=>'Özellik Listesi','href'=>'/pro?feature=vip-features','pro'=>true,'icon'=>'layers','permission'=>'admin.access'],
            ['label'=>'Özellik Ekle','href'=>'/pro?feature=vip-features','pro'=>true,'icon'=>'plus','permission'=>'admin.access'],
            ['label'=>'Global VIP Sistemi','href'=>'/pro?feature=global-vip','pro'=>true,'icon'=>'globe','permission'=>'admin.access'],
            ['label'=>'VIP Teslimleri','href'=>'/pro?feature=vip-deliveries','pro'=>true,'icon'=>'send','permission'=>'admin.access'],
        ]],
    ],
    'Minecraft' => [
        ['label'=>'Sunucular','icon'=>'server','children'=>[
            ['label'=>'Sunucular','href'=>'/admin/minecraft/servers','icon'=>'server','permission'=>'minecraft.servers.view','exact'=>true],
            ['label'=>'Sunucu Ekle','href'=>'/admin/minecraft/servers/new','icon'=>'plus','permission'=>'minecraft.servers.view','exact'=>true],
        ]],
        ['label'=>'Oyun Grupları','icon'=>'layers','children'=>[
            ['label'=>'Oyun Grupları','href'=>'/admin/minecraft/groups','icon'=>'layers','permission'=>'minecraft.groups.view','exact'=>true],
            ['label'=>'Oyun Grubu Ekle','href'=>'/admin/minecraft/groups/new','icon'=>'plus','permission'=>'minecraft.groups.view','exact'=>true],
        ]],
        ['label'=>'Komut & Kuyruk','icon'=>'file-text','children'=>[
            ['label'=>'Komut Şablonları','href'=>'/pro?feature=command-templates','pro'=>true,'icon'=>'file-text','permission'=>'admin.access'],
            ['label'=>'Teslimat Kuyruğu','href'=>'/admin/minecraft/queue','icon'=>'inbox','permission'=>'minecraft.queue.process'],
        ]],
    ],
    'Bağlantılar' => [
        ['label'=>'Tüm Entegrasyonlar','href'=>'/admin/integrations','icon'=>'external-link','permission'=>'integrations.view','exact'=>true],
        ['label'=>'Giriş & Eşitleme','icon'=>'globe','children'=>[
            ['label'=>'Google ile Giriş','href'=>'/admin/integrations?section=social-google','icon'=>'globe','permission'=>'integrations.view','exactQuery'=>true],
            ['label'=>'Discord ile Giriş','href'=>'/admin/integrations?section=social-discord','icon'=>'globe','permission'=>'integrations.view','exactQuery'=>true],
            ['label'=>'GitHub ile Giriş','href'=>'/admin/integrations?section=social-github','icon'=>'globe','permission'=>'integrations.view','exactQuery'=>true],
            ['label'=>'Discord Rol Eşitleme','href'=>'/admin/integrations?section=discord-bot','icon'=>'users','permission'=>'integrations.view','exactQuery'=>true],
        ]],
        ['label'=>'Webhook & Bildirim','icon'=>'send','children'=>[
            ['label'=>'SMTP E-posta Ayarları','href'=>'/admin/integrations?section=smtp-mail','icon'=>'mail','permission'=>'integrations.view','exactQuery'=>true],
            ['label'=>'Webhook Teslimatı','href'=>'/admin/integrations?section=webhooks','icon'=>'send','permission'=>'integrations.view','exactQuery'=>true],
            ['label'=>'Bildirim Şablonları','href'=>'/admin/integrations?section=notifications','icon'=>'file-text','permission'=>'integrations.view','exactQuery'=>true],
        ]],
    ],
    'Güvenlik & Denetim' => [
        ['label'=>'Sistem Sağlığı','href'=>'/admin/system/health','icon'=>'shield','permission'=>'system.health.view'],
        ['label'=>'Turnstile / Bot Koruması','href'=>'/admin/security','icon'=>'shield','permission'=>'security.turnstile.manage'],
        ['label'=>'Audit Kayıtları','href'=>'/admin/audit','icon'=>'file-text','permission'=>'audit.view'],
        ['label'=>'Uygulama Logları','href'=>'/admin/logs','icon'=>'file-text','permission'=>'system.logs.view'],
    ],
    'Tema Yönetimi' => [
        ['label'=>'Theme Studio','href'=>'/admin/themes','icon'=>'sparkles','permission'=>'themes.view'],
        ['label'=>'Ana Sayfa Builder','href'=>'/admin/homepage','icon'=>'folder','permission'=>'homepage.manage'],
    ],
];

$isNavItemActive = static function (array $item) use ($currentAdminPath): bool {
    $href = (string) ($item['href'] ?? '');
    $hrefNoHash = explode('#', $href, 2)[0];
    $parsedHref = parse_url($hrefNoHash);
    $hrefPath = is_array($parsedHref) ? (string) ($parsedHref['path'] ?? $hrefNoHash) : $hrefNoHash;
    $hrefQuery = [];
    if (is_array($parsedHref) && !empty($parsedHref['query'])) {
        parse_str((string) $parsedHref['query'], $hrefQuery);
    }
    if (!empty($item['pro'])) {
        $feature = explode('feature=', $href, 2)[1] ?? '';
        return $currentAdminPath === '/pro' && ($_GET['feature'] ?? '') === $feature;
    }
    if ($hrefQuery !== []) {
        if ($currentAdminPath !== $hrefPath) {
            return false;
        }
        foreach ($hrefQuery as $qk => $qv) {
            if ((string) ($_GET[$qk] ?? '') !== (string) $qv) {
                return false;
            }
        }
        if (!empty($item['exactQuery'])) {
            foreach (['area', 'action', 'section', 'network_page', 'new', 'edit_type'] as $guardKey) {
                if (!array_key_exists($guardKey, $hrefQuery) && trim((string) ($_GET[$guardKey] ?? '')) !== '') {
                    return false;
                }
            }
        }
        return true;
    }
    if (!empty($item['exact'])) {
        if ($currentAdminPath !== $hrefPath) {
            return false;
        }
        foreach (['area', 'action', 'section', 'network_page', 'new', 'edit', 'edit_type', 'form', 'tab'] as $guardKey) {
            if (trim((string) ($_GET[$guardKey] ?? '')) !== '') {
                return false;
            }
        }
        return true;
    }
    return $currentAdminPath === $hrefPath || str_starts_with($currentAdminPath, $hrefPath . '/');
};

$filterNavItems = static function (array $items) use (&$filterNavItems, $can, $isNavItemActive): array {
    $result = [];
    foreach ($items as $item) {
        if (isset($item['children']) && is_array($item['children'])) {
            $filteredChildren = $filterNavItems($item['children']);
            if ($filteredChildren === []) {
                continue;
            }
            $hasActive = false;
            foreach ($filteredChildren as $child) {
                if (!empty($child['active']) || !empty($child['hasActive'])) {
                    $hasActive = true;
                    break;
                }
            }
            $result[] = [
                'type' => 'group',
                'label' => (string) ($item['label'] ?? ''),
                'icon' => (string) ($item['icon'] ?? 'folder'),
                'children' => $filteredChildren,
                'hasActive' => $hasActive,
            ];
            continue;
        }
        if (!$can($item['permission'] ?? 'admin.access')) {
            continue;
        }
        $item['type'] = 'link';
        $item['active'] = $isNavItemActive($item);
        $result[] = $item;
    }
    return $result;
};

$visibleGroups = [];
$activeBreadcrumbTrail = [];
foreach ($groups as $groupLabel => $items) {
    $filtered = $filterNavItems($items);
    if ($filtered === []) {
        continue;
    }
    $visibleGroups[$groupLabel] = $filtered;
    foreach ($filtered as $entry) {
        if (($entry['type'] ?? '') === 'group' && !empty($entry['hasActive'])) {
            $activeBreadcrumbTrail = [$groupLabel, (string) ($entry['label'] ?? '')];
        } elseif (!empty($entry['active'])) {
            $activeBreadcrumbTrail = [$groupLabel];
        }
    }
}
$activeGroup = $activeBreadcrumbTrail[0] ?? 'Yönetim';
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
$adminBrandLogo = $adminSafeAssetUrl($brandLogo ?? null)
    ?? $adminSafeAssetUrl($brandLogoDark ?? null)
    ?? $adminSafeAssetUrl($brandLogoLight ?? null)
    ?? $adminSafeAssetUrl($adminThemeBranding['logo_dark'] ?? null)
    ?? $adminSafeAssetUrl($adminThemeBranding['logo_light'] ?? null)
    ?? $adminSafeAssetUrl($adminThemeBranding['logo'] ?? null);
$adminFavicon = $adminSafeAssetUrl($siteFavicon ?? null)
    ?? $adminSafeAssetUrl($adminThemeBranding['favicon'] ?? null)
    ?? $adminBrandLogo
    ?? '/assets/brand/warext-server-logo-v1.png';
$adminBrandName = trim((string) ($brandShort ?? '')) ?: 'WAREXT';
$displayName = trim((string) ($adminUser['display_name'] ?? ''));
if ($displayName === '') {
    $displayName = (string) ($adminUser['username'] ?? 'Yönetici');
}
$mcName = trim((string) ($adminUser['minecraft_username'] ?? '')) ?: trim((string) ($adminUser['username'] ?? 'Steve'));
$mcClean = preg_replace('/[^A-Za-z0-9_]/', '', $mcName) ?: 'Steve';
$mcHeadPrimary = 'https://mc-heads.net/avatar/' . rawurlencode($mcClean) . '/96';
$mcHeadFallback = 'https://minotar.net/helm/' . rawurlencode($mcClean) . '/96';
$adminEmail = trim((string) ($adminUser['email'] ?? ''));
$rankInfo = is_array($adminHighestRank ?? null) ? $adminHighestRank : ['label' => 'Yönetici', 'kind' => 'role'];
if (empty($adminHighestRank) && !empty($adminUser['role_names'])) {
    $roleList = array_values(array_filter(array_map('trim', explode('||', (string) $adminUser['role_names']))));
    if ($roleList !== []) {
        $rankInfo = ['label' => $roleList[0], 'kind' => 'role'];
    }
}
$logoutCsrf = (string) ($csrf ?? (new \Warext\MinecraftWeb\Security\Csrf())->token());
$initial = mb_strtoupper(mb_substr($displayName, 0, 1));
?>
<!doctype html>
<html lang="<?= htmlspecialchars((string) ($locale ?? 'tr'), ENT_QUOTES, 'UTF-8') ?>" dir="<?= htmlspecialchars((string) (array_column($availableLocales ?? [], 'direction', 'code')[$locale ?? 'tr'] ?? 'ltr'), ENT_QUOTES, 'UTF-8') ?>" data-theme="<?= htmlspecialchars((string) ($theme['key'] ?? 'default'), ENT_QUOTES, 'UTF-8') ?>" data-admin-theme="dark" style="<?= htmlspecialchars((string) ($theme['css_variables'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="color-scheme" content="dark">
  <link rel="icon" href="<?= htmlspecialchars($adminFavicon, ENT_QUOTES, 'UTF-8') ?>">
  <link rel="apple-touch-icon" href="<?= htmlspecialchars($adminFavicon, ENT_QUOTES, 'UTF-8') ?>">
  <title><?= htmlspecialchars($pageTitleText, ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string) $siteName, ENT_QUOTES, 'UTF-8') ?></title>
  <link rel="stylesheet" href="/assets/app-admin.css?v=<?= rawurlencode((string) (@filemtime(dirname(__DIR__, 3) . '/public/assets/app-admin.css') ?: 0)) ?>">
  <link rel="stylesheet" href="/assets/admin-workspace-fixes.css?v=<?= rawurlencode((string) (@filemtime(dirname(__DIR__, 3) . '/public/assets/admin-workspace-fixes.css') ?: 0)) ?>">
  <link rel="stylesheet" href="/assets/admin-enhancements.css?v=<?= rawurlencode((string) (@filemtime(dirname(__DIR__, 3) . '/public/assets/admin-enhancements.css') ?: 0)) ?>">
</head>
<body class="admin-body admin-v3-body">
<a class="skip-link" href="#admin-content">İçeriğe geç</a>
<div class="admin-v3-shell">
  <aside id="admin-sidebar" class="admin-v3-sidebar" data-admin-sidebar aria-label="Yönetim navigasyonu">
    <div class="admin-v3-sidebar__brand">
      <a href="/admin" aria-label="<?= htmlspecialchars($adminBrandName, ENT_QUOTES, 'UTF-8') ?> yönetim paneli">
        <span class="admin-v3-brand-mark" aria-hidden="true"><img src="<?= htmlspecialchars($adminBrandLogo ?? '/assets/brand/warext-server-logo-v1.png', ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($adminBrandName, ENT_QUOTES, 'UTF-8') ?>" width="38" height="38"></span>
        <span><strong><?= htmlspecialchars($adminBrandName, ENT_QUOTES, 'UTF-8') ?></strong><small>YÖNETİM MERKEZİ</small></span>
      </a>
      <button class="admin-v3-sidebar__close" type="button" data-admin-toggle aria-label="Yönetim menüsünü kapat" aria-controls="admin-sidebar" aria-expanded="false"><?= $this->render('components.ui.icon',['name'=>'close']) ?></button>
    </div>

    <div class="admin-v3-profile-card">
      <img class="admin-v3-profile-card__head" src="<?= htmlspecialchars($mcHeadPrimary, ENT_QUOTES, 'UTF-8') ?>" data-fallback-src="<?= htmlspecialchars($mcHeadFallback, ENT_QUOTES, 'UTF-8') ?>" onerror="if(this.dataset.fallbackUsed!=='1'){this.dataset.fallbackUsed='1';this.src=this.dataset.fallbackSrc;}else{this.onerror=null;this.src='/assets/illustrations/minecraft-avatar-default.svg';}" alt="<?= htmlspecialchars($mcClean, ENT_QUOTES, 'UTF-8') ?>" width="44" height="44" loading="eager">
      <div class="admin-v3-profile-card__meta">
        <strong><?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?></strong>
        <small><?= htmlspecialchars($adminEmail !== '' ? $adminEmail : 'Yönetici hesabı', ENT_QUOTES, 'UTF-8') ?></small>
        <span class="admin-v3-rank-banner"><?= htmlspecialchars((string) ($rankInfo['label'] ?? 'Yönetici'), ENT_QUOTES, 'UTF-8') ?></span>
      </div>
    </div>

    <div class="admin-nav-search">
      <label for="admin-nav-search">Menüde ara</label>
      <div><input id="admin-nav-search" type="search" placeholder="Örn. Turnstile, ürün, kullanıcı" autocomplete="off" data-admin-nav-search><kbd>Ctrl K</kbd></div>
      <p data-admin-nav-empty hidden>Bu aramayla eşleşen yönetim sayfası yok. Başka bir kelime dene.</p>
    </div>

    <nav class="admin-v3-nav" aria-label="Yönetim">
      <div class="admin-nav-eyebrow">YÖNETİM</div>
      <?php
      $slugNavKey = static fn (string $label): string => strtolower(preg_replace('/[^a-z0-9]+/i', '-', strtr($label, ['İ'=>'i','I'=>'i','ı'=>'i','Ş'=>'s','ş'=>'s','Ğ'=>'g','ğ'=>'g','Ü'=>'u','ü'=>'u','Ö'=>'o','ö'=>'o','Ç'=>'c','ç'=>'c'])) ?: 'grp');
      $renderNavItems = function (array $entries, string $parentKey = '') use (&$renderNavItems, $slugNavKey): string {
          $html = '';
          foreach ($entries as $entry) {
              if (($entry['type'] ?? '') === 'group') {
                  $subLabel = (string) ($entry['label'] ?? '');
                  $subKey = ($parentKey !== '' ? $parentKey . '--' : '') . $slugNavKey($subLabel);
                  $subHasActive = !empty($entry['hasActive']);
                  $html .= '<details class="admin-nav-accordion admin-nav-accordion--nested" data-admin-accordion="' . htmlspecialchars($subKey, ENT_QUOTES, 'UTF-8') . '" data-has-active="' . ($subHasActive ? '1' : '0') . '"' . ($subHasActive ? ' open' : '') . '>';
                  $html .= '<summary class="admin-nav-accordion__summary">';
                  $html .= '<span class="admin-nav-accordion__icon" aria-hidden="true">' . $this->render('components.ui.icon', ['name' => (string) ($entry['icon'] ?? 'folder')]) . '</span>';
                  $html .= '<span class="admin-nav-accordion__label">' . htmlspecialchars($subLabel, ENT_QUOTES, 'UTF-8') . '</span>';
                  $html .= '<span class="admin-nav-accordion__chevron" aria-hidden="true">' . $this->render('components.ui.icon', ['name' => 'chevron-down']) . '</span>';
                  $html .= '</summary>';
                  $html .= '<div class="admin-nav-accordion__items admin-nav-accordion__items--nested">' . $renderNavItems((array) ($entry['children'] ?? []), $subKey) . '</div>';
                  $html .= '</details>';
              } else {
                  $href = (string) ($entry['href'] ?? '#');
                  $active = !empty($entry['active']);
                  $proBadge = !empty($entry['pro']) ? ' <small class="admin-nav-pro">Pro</small>' : '';
                  $html .= '<a data-admin-nav-item class="' . ($active ? 'is-active' : '') . '" href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '"' . ($active ? ' aria-current="page"' : '') . '>';
                  $html .= '<span>' . htmlspecialchars((string) ($entry['label'] ?? ''), ENT_QUOTES, 'UTF-8') . $proBadge . '</span>';
                  $html .= '</a>';
              }
          }
          return $html;
      };
      foreach ($visibleGroups as $groupLabel => $items):
        $groupHasActive = false;
        foreach ($items as $it) { if (!empty($it['active']) || !empty($it['hasActive'])) { $groupHasActive = true; break; } }
        $groupKey = $slugNavKey($groupLabel);
      ?>
        <?php if (count($items) === 1 && ($items[0]['type'] ?? '') === 'link'): $only = $items[0]; ?>
          <a data-admin-nav-item class="admin-nav-standalone<?= !empty($only['active']) ? ' is-active' : '' ?>" href="<?= htmlspecialchars((string)$only['href'], ENT_QUOTES, 'UTF-8') ?>"<?= !empty($only['active']) ? ' aria-current="page"' : '' ?>>
            <span class="admin-nav-accordion__icon" aria-hidden="true"><?= $this->render('components.ui.icon',['name'=>(string)$only['icon']]) ?></span>
            <span class="admin-nav-accordion__label"><?= htmlspecialchars((string)$only['label'], ENT_QUOTES, 'UTF-8') ?><?php if(!empty($only['pro'])): ?> <small class="admin-nav-pro">Pro</small><?php endif; ?></span>
          </a>
        <?php else: ?>
          <details class="admin-nav-accordion" data-admin-nav-group data-admin-accordion="<?= htmlspecialchars($groupKey, ENT_QUOTES, 'UTF-8') ?>" data-has-active="<?= $groupHasActive ? '1' : '0' ?>"<?= $groupHasActive ? ' open' : '' ?>>
            <summary class="admin-nav-accordion__summary">
              <span class="admin-nav-accordion__icon" aria-hidden="true"><?= $this->render('components.ui.icon',['name'=>(string)($groupIcons[$groupLabel] ?? 'folder')]) ?></span>
              <span class="admin-nav-accordion__label"><?= htmlspecialchars($groupLabel, ENT_QUOTES, 'UTF-8') ?></span>
              <span class="admin-nav-accordion__chevron" aria-hidden="true"><?= $this->render('components.ui.icon',['name'=>'chevron-down']) ?></span>
            </summary>
            <div class="admin-nav-accordion__items"><?= $renderNavItems($items, $groupKey) ?></div>
          </details>
        <?php endif; ?>
      <?php endforeach; ?>
    </nav>

    <div class="admin-v3-sidebar__footer">
      <div class="admin-v3-footer-actions">
        <div class="admin-v3-footer-actions__row">
          <a class="admin-v3-footer-btn admin-v3-footer-btn--site" href="/"><?= $this->render('components.ui.icon',['name'=>'external-link']) ?> Siteye Git</a>
          <button class="admin-v3-footer-btn admin-v3-footer-btn--help" type="button" data-admin-help-placeholder title="Yardım bağlantısı yakında tanımlanacaktır"><?= $this->render('components.ui.icon',['name'=>'shield']) ?> Yardım Al</button>
        </div>
        <form method="post" action="/logout" class="admin-v3-footer-logout">
          <input type="hidden" name="_csrf" value="<?= htmlspecialchars($logoutCsrf, ENT_QUOTES, 'UTF-8') ?>">
          <button class="admin-v3-footer-btn admin-v3-footer-btn--logout" type="submit"><?= $this->render('components.ui.icon',['name'=>'close']) ?> Çıkış Yap</button>
        </form>
      </div>
    </div>
  </aside>
  <button class="admin-v3-overlay" type="button" data-admin-overlay aria-label="Yönetim menüsünü kapat" tabindex="-1"></button>

  <div class="admin-v3-main">
    <header class="admin-v3-topbar">
      <div class="admin-v3-topbar__left">
        <button class="admin-v3-mobile-toggle" type="button" data-admin-toggle aria-expanded="false" aria-controls="admin-sidebar" aria-label="Yönetim menüsünü aç"><?= $this->render('components.ui.icon',['name'=>'menu']) ?></button>
        <nav class="admin-v3-breadcrumb" aria-label="Yönetim yolu">
          <a href="/admin">Yönetim</a><span>/</span>
          <?php foreach ($activeBreadcrumbTrail as $crumb): ?><span><?= htmlspecialchars($crumb, ENT_QUOTES, 'UTF-8') ?></span><span>/</span><?php endforeach; ?>
          <strong><?= htmlspecialchars($pageTitleText, ENT_QUOTES, 'UTF-8') ?></strong>
        </nav>
      </div>
      <div class="admin-v3-topbar__actions">
        <details class="admin-locale-menu"><summary class="btn" aria-label="Dil seç">🌐 <?= htmlspecialchars(strtoupper((string) ($locale ?? 'tr')), ENT_QUOTES, 'UTF-8') ?></summary><div class="admin-locale-menu__items"><?php foreach (($availableLocales ?? []) as $availableLocale): if (!is_array($availableLocale)) continue; $code=(string)($availableLocale['code']??'tr'); ?><a lang="<?= htmlspecialchars($code, ENT_QUOTES, 'UTF-8') ?>" href="/dil/<?= rawurlencode($code) ?>?return_to=<?= rawurlencode((string) ($currentPath ?? '/admin')) ?>"><?= htmlspecialchars((string)($availableLocale['native_name']??$code), ENT_QUOTES, 'UTF-8') ?></a><?php endforeach; ?></div></details>
        <?php foreach ($pageActions as $action):
          if (!is_array($action)) continue;
          $permission=(string)($action['permission']??'admin.access');
          if (!$can($permission)) continue;
          $url=(string)($action['url']??'');
          if ($url==='' || !str_starts_with($url,'/') || str_starts_with($url,'//')) continue;
        ?>
          <a class="btn" href="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?>"><?= $this->render('components.ui.icon',['name'=>(string)($action['icon']??'arrow-right')]) ?> <?= htmlspecialchars((string)($action['label']??'Aç'), ENT_QUOTES, 'UTF-8') ?></a>
        <?php endforeach; ?>
        <?php if (($permissions['system.health.view'] ?? false) === true): ?><a class="btn" href="/admin/system/health"><?= $this->render('components.ui.icon',['name'=>'shield']) ?> Sistem</a><?php endif; ?>
        <a class="btn" href="/"><?= $this->render('components.ui.icon',['name'=>'external-link']) ?> Site</a>
      </div>
    </header>
    <main id="admin-content" class="admin-v3-content" tabindex="-1"><?= $content ?></main>
  </div>
</div>
<?php if (($locale ?? 'tr') !== 'tr'): ?><script>window.WarextClientTranslations = <?= json_encode($clientTranslations ?? [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script><?php endif; ?>
<script src="/assets/rich-editor-jodit.js?v=1" defer></script>
<script src="/assets/app.js?v=<?= rawurlencode((string) (@filemtime(dirname(__DIR__, 3) . '/public/assets/app.js') ?: 0)) ?>" defer></script>
<script src="/assets/admin-auto-slug.js?v=<?= rawurlencode((string) (@filemtime(dirname(__DIR__, 3) . '/public/assets/admin-auto-slug.js') ?: 0)) ?>" defer></script>
<script src="/assets/admin-toast.js?v=<?= rawurlencode((string) (@filemtime(dirname(__DIR__, 3) . '/public/assets/admin-toast.js') ?: 0)) ?>" defer></script>
<script src="/assets/admin-media-upload.js?v=<?= rawurlencode((string) (@filemtime(dirname(__DIR__, 3) . '/public/assets/admin-media-upload.js') ?: 0)) ?>" defer></script>
<script src="/assets/admin-product-editor.js?v=<?= rawurlencode((string) (@filemtime(dirname(__DIR__, 3) . '/public/assets/admin-product-editor.js') ?: 0)) ?>" defer></script>
<script src="/assets/admin-enhancements.js?v=<?= rawurlencode((string) (@filemtime(dirname(__DIR__, 3) . '/public/assets/admin-enhancements.js') ?: 0)) ?>" defer></script>
</body>
</html>
