<?php
$username = (string) ($shellUser['username'] ?? 'Hesap');
$accountNav = [
    ['href' => '/profile', 'label' => 'Profilim'],
    ['href' => '/bildirimler', 'label' => 'Bildirimlerim'],
    ['href' => '/siparisler', 'label' => 'Siparişlerim'],
    ['href' => '/envanter', 'label' => 'Envanterim'],
    ['href' => '/cuzdan', 'label' => 'Cüzdanım'],
];
$isAccountActive = false;
$isNotificationsActive = false;
$memberHeaderBrandVars = get_defined_vars();
$memberHeaderBrandVars['brandClass'] = 'member-app-header__brand site-brand';
$memberHeaderBrandVars['brandMarkClass'] = 'brand-mark member-app-header__brand-mark';
$memberHeaderBrandVars['brandTextClass'] = 'site-brand__text member-app-header__brand-text';
$memberHeaderBrandVars['logoVariant'] = is_array($headerConfig ?? null) && in_array(($headerConfig['logo_variant'] ?? null), ['auto', 'light', 'dark', 'text'], true)
    ? (string) $headerConfig['logo_variant'] : 'auto';
?>
<header class="member-app-header">
  <?= $this->render('components.navbar.brand', $memberHeaderBrandVars) ?>
  <nav class="member-app-header__nav" aria-label="Ana menü">
    <?php
    foreach (($primaryNav ?? []) as $navItem):
        $navActive = false;
        foreach ($navItem['active_prefixes'] ?? [$navItem['href']] as $navPrefix) {
            $navPrefix = (string) $navPrefix;
            if ($navPrefix === '/' ? ($currentPath ?? '/') === '/' : (($currentPath ?? '') === $navPrefix || str_starts_with((string) ($currentPath ?? ''), rtrim($navPrefix, '/') . '/'))) {
                $navActive = true;
                break;
            }
        }
    ?>
      <a href="<?= htmlspecialchars($navItem['href'], ENT_QUOTES, 'UTF-8') ?>"<?= $navActive ? ' class="is-active" aria-current="page"' : '' ?>><?= htmlspecialchars($navItem['label'], ENT_QUOTES, 'UTF-8') ?></a>
    <?php endforeach; ?>
  </nav>
  <form class="member-app-header__search" method="get" action="/haberler" role="search">
    <?= $this->render('components.ui.icon', ['name' => 'search']) ?>
    <input type="search" name="q" value="<?= htmlspecialchars((string) ($searchQuery ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="Sunucu, oyuncu veya içerik ara..." aria-label="Sunucu, oyuncu veya içerik ara">
  </form>
  <div class="member-app-header__actions">
    <details class="header-locale-menu"><summary class="header-icon-action header-language-action" aria-label="Dil seç"><span class="header-language-action__icon" aria-hidden="true">🌐</span><span class="header-language-action__code"><?= htmlspecialchars(strtoupper((string) ($locale ?? 'tr')), ENT_QUOTES, 'UTF-8') ?></span></summary><div class="header-locale-menu__items"><?php foreach (($availableLocales ?? []) as $availableLocale): if (!is_array($availableLocale)) continue; $code=(string)($availableLocale['code']??'tr'); ?><a lang="<?= htmlspecialchars($code, ENT_QUOTES, 'UTF-8') ?>" href="/dil/<?= rawurlencode($code) ?>?return_to=<?= rawurlencode((string) ($currentPath ?? '/')) ?>"><?= htmlspecialchars((string)($availableLocale['native_name']??$code), ENT_QUOTES, 'UTF-8') ?></a><?php endforeach; ?></div></details>
    <?php if (!empty($shellCanAdmin)): ?><a class="header-icon-action header-admin-shortcut" href="/admin" aria-label="Yönetim paneli" title="Yönetim paneli"><?= $this->render('components.ui.icon', ['name' => 'server']) ?></a><?php endif; ?>
    <?php if (($showCart ?? true) === true): ?><a class="header-icon-action header-cart-action<?= ($currentPath ?? '') === '/sepet' ? ' is-active' : '' ?>" href="/sepet" aria-label="Sepet"<?= ($currentPath ?? '') === '/sepet' ? ' aria-current="page"' : '' ?>><?= $this->render('components.ui.icon', ['name' => 'cart']) ?><?php if ((int) ($shellCartQuantity ?? 0) > 0): ?><span class="header-count-badge"><?= (int) min(99, (int) $shellCartQuantity) ?><?= (int) $shellCartQuantity > 99 ? '+' : '' ?></span><?php endif; ?></a><?php endif; ?>
    <?= $this->render('components.navbar.notifications', get_defined_vars()) ?>
    <?= $this->render('components.navbar.user-menu', get_defined_vars()) ?>
  </div>
  <button id="member-mobile-nav-trigger" class="header-icon-action member-app-header__mobile-toggle" type="button" data-ui-open="#member-mobile-navigation" aria-expanded="false" aria-controls="member-mobile-navigation" aria-label="Menüyü aç">
    <?= $this->render('components.ui.icon', ['name' => 'menu']) ?>
  </button>
</header>
<div id="member-mobile-navigation" class="ui-overlay header-mobile-overlay" data-ui-overlay data-open="false" aria-hidden="true" hidden tabindex="-1">
  <aside class="ui-drawer header-mobile-drawer" role="dialog" aria-modal="true" aria-labelledby="member-mobile-navigation-title">
    <div class="header-mobile-head"><div><div class="ui-surface__eyebrow">Navigasyon</div><h2 id="member-mobile-navigation-title"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra4.ta314bd0b56a3', 'Menü'), ENT_QUOTES, 'UTF-8') ?></h2></div><button class="ui-icon-button" type="button" data-ui-close aria-label="Menüyü kapat"><?= $this->render('components.ui.icon', ['name' => 'close']) ?></button></div>
    <nav class="mobile-nav-groups" aria-label="Mobil navigasyon">
      <section class="mobile-nav-group"><h3><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copy.t45d0d89ac964', 'Keşfet'), ENT_QUOTES, 'UTF-8') ?></h3>
        <?php foreach (($primaryNav ?? []) as $navItem):
          $navActive = false;
          foreach ($navItem['active_prefixes'] ?? [$navItem['href']] as $navPrefix) {
              $navPrefix = (string) $navPrefix;
              if ($navPrefix === '/' ? ($currentPath ?? '/') === '/' : (($currentPath ?? '') === $navPrefix || str_starts_with((string) ($currentPath ?? ''), rtrim($navPrefix, '/') . '/'))) { $navActive = true; break; }
          }
        ?>
          <a class="<?= $navActive ? 'is-active' : '' ?>" href="<?= htmlspecialchars((string) $navItem['href'], ENT_QUOTES, 'UTF-8') ?>"<?= $navActive ? ' aria-current="page"' : '' ?>><?= htmlspecialchars((string) $navItem['label'], ENT_QUOTES, 'UTF-8') ?></a>
        <?php endforeach; ?>
      </section>
      <?php if (is_array($accountNav ?? null) && $accountNav !== []): ?><section class="mobile-nav-group"><h3><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra3.tc9948748960a', 'Hesabım'), ENT_QUOTES, 'UTF-8') ?></h3>
        <?php foreach ($accountNav as $item): $active = ($currentPath ?? '') === (string) $item['href'] || str_starts_with((string) ($currentPath ?? ''), (string) $item['href'] . '/'); ?><a class="<?= $active ? 'is-active' : '' ?>" href="<?= htmlspecialchars((string) $item['href'], ENT_QUOTES, 'UTF-8') ?>"<?= $active ? ' aria-current="page"' : '' ?>><?= htmlspecialchars((string) $item['label'], ENT_QUOTES, 'UTF-8') ?></a><?php endforeach; ?>
        <form method="post" action="/logout"><input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) ($csrf ?? ''), ENT_QUOTES, 'UTF-8') ?>"><button type="submit"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copy.t283092d12a56', 'Çıkış Yap'), ENT_QUOTES, 'UTF-8') ?></button></form>
      </section><?php endif; ?>
    </nav>
  </aside>
</div>
