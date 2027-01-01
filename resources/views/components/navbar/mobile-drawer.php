<?php
$isMobileActive = static function (string $path, array|string $item): bool {
    $href = is_array($item) ? (string) ($item['href'] ?? '') : $item;
    $prefixes = array_merge([$href], is_array($item) && is_array($item['active_prefixes'] ?? null) ? $item['active_prefixes'] : []);
    foreach ($prefixes as $prefix) {
        $prefix = (string) $prefix;
        if ($prefix === '/' ? $path === '/' : ($path === $prefix || str_starts_with($path, rtrim($prefix, '/') . '/'))) {
            return true;
        }
    }
    return false;
};
$username = (string) ($shellUser['username'] ?? 'Hesap');
?>
<div id="mobile-navigation" class="ui-overlay header-mobile-overlay" data-ui-overlay data-open="false" aria-hidden="true" hidden tabindex="-1">
  <aside class="ui-drawer header-mobile-drawer" role="dialog" aria-modal="true" aria-labelledby="mobile-navigation-title">
    <div class="header-mobile-head">
      <div>
        <div class="ui-surface__eyebrow">Navigasyon</div>
        <h2 id="mobile-navigation-title"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra4.ta314bd0b56a3', 'Menü'), ENT_QUOTES, 'UTF-8') ?></h2>
      </div>
      <button class="ui-icon-button" type="button" data-ui-close aria-label="Menüyü kapat"><?= $this->render('components.ui.icon', ['name' => 'close']) ?></button>
    </div>

    <?php if ($shellUser !== null): ?>
      <div class="mobile-account-card">
        <?= $this->render('components.ui.avatar', ['name' => $username, 'src' => $shellUser['avatar_url'] ?? '', 'minecraftUsername' => $username, 'size' => 'lg', 'shape' => 'square']) ?>
        <div><strong><?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?></strong><?php if (is_array($shellWallet ?? null) && !empty($shellWallet['formatted'])): ?><small><?= htmlspecialchars((string) $shellWallet['formatted'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?></div>
        <?php if ((int) ($notificationCount ?? 0) > 0): ?><span class="ui-badge ui-badge--info"><?= (int) $notificationCount ?> bildirim</span><?php endif; ?>
      </div>
    <?php endif; ?>

    <?php if (($serverAddress ?? '') !== '' || (($showDiscord ?? true) && is_string($discordUrl ?? null) && $discordUrl !== '')): ?>
      <section class="mobile-network-card" aria-label="Sunucu ve topluluk">
        <?php if (($serverAddress ?? '') !== ''): ?>
          <button type="button" class="mobile-network-card__server" data-copy-ip="<?= htmlspecialchars((string) $serverAddress, ENT_QUOTES, 'UTF-8') ?>" data-copy-label="IP Kopyala" aria-label="Sunucu IP adresini kopyala: <?= htmlspecialchars((string) $serverAddress, ENT_QUOTES, 'UTF-8') ?>">
            <span class="header-server-pill__dot" data-state="<?= htmlspecialchars((string) ($serverState ?? 'unknown'), ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></span>
            <span><small><?= htmlspecialchars((string) ($serverStatus['label'] ?? 'Sunucu'), ENT_QUOTES, 'UTF-8') ?></small><strong data-copy-text><?= htmlspecialchars((string) $serverAddress, ENT_QUOTES, 'UTF-8') ?></strong></span>
            <?= $this->render('components.ui.icon', ['name' => 'copy']) ?>
          </button>
        <?php endif; ?>
        <?php if (($showDiscord ?? true) && is_string($discordUrl ?? null) && $discordUrl !== ''): ?>
          <a class="mobile-network-card__community" href="<?= htmlspecialchars($discordUrl, ENT_QUOTES, 'UTF-8') ?>" rel="noopener noreferrer">
            <?= $this->render('components.ui.icon', ['name' => 'users']) ?><span><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra5.t3f89322b7f65', 'Topluluğa Katıl'), ENT_QUOTES, 'UTF-8') ?></span><?= $this->render('components.ui.icon', ['name' => 'external-link']) ?>
          </a>
        <?php endif; ?>
      </section>
    <?php endif; ?>

    <nav class="mobile-nav-groups" aria-label="Mobil navigasyon">
      <section class="mobile-nav-group">
        <h3><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copy.t45d0d89ac964', 'Keşfet'), ENT_QUOTES, 'UTF-8') ?></h3>
        <?php foreach ($primaryNav as $item): $active = $isMobileActive($currentPath, $item); ?><a class="<?= $active ? 'is-active' : '' ?>" href="<?= htmlspecialchars((string) $item['href'], ENT_QUOTES, 'UTF-8') ?>"<?= $active ? ' aria-current="page"' : '' ?>><?= htmlspecialchars((string) $item['label'], ENT_QUOTES, 'UTF-8') ?></a><?php endforeach; ?>
      </section>
      <?php if ($moreNav !== []): ?>
      <section class="mobile-nav-group">
        <h3><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copy.t03e105ea36a7', 'Topluluk'), ENT_QUOTES, 'UTF-8') ?></h3>
        <?php foreach ($moreNav as $item): $active = $isMobileActive($currentPath, $item); ?><a class="<?= $active ? 'is-active' : '' ?>" href="<?= htmlspecialchars((string) $item['href'], ENT_QUOTES, 'UTF-8') ?>"<?= $active ? ' aria-current="page"' : '' ?>><?= htmlspecialchars((string) $item['label'], ENT_QUOTES, 'UTF-8') ?></a><?php endforeach; ?>
      </section>
      <?php endif; ?>
      <?php if ($shellUser !== null): ?>
        <section class="mobile-nav-group">
          <h3><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra3.tc9948748960a', 'Hesabım'), ENT_QUOTES, 'UTF-8') ?></h3>
          <?php foreach ($accountNav as $item): $active = $isMobileActive($currentPath, (string) $item['href']); ?><a class="<?= $active ? 'is-active' : '' ?>" href="<?= htmlspecialchars((string) $item['href'], ENT_QUOTES, 'UTF-8') ?>"<?= $active ? ' aria-current="page"' : '' ?>><?= htmlspecialchars((string) $item['label'], ENT_QUOTES, 'UTF-8') ?></a><?php endforeach; ?>
          <?php if (($showCart ?? true) === true): ?><a href="/sepet">Sepet<?php if ((int) ($shellCartQuantity ?? 0) > 0): ?> <span class="ui-badge"><?= (int) $shellCartQuantity ?></span><?php endif; ?></a><?php endif; ?>
          <?php if (!empty($shellCanAdmin)): ?><a href="/admin"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra5.t7693f46dc930', 'Yönetim Paneli'), ENT_QUOTES, 'UTF-8') ?></a><?php endif; ?>
          <form method="post" action="/logout">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) ($csrf ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copy.t283092d12a56', 'Çıkış Yap'), ENT_QUOTES, 'UTF-8') ?></button>
          </form>
        </section>
      <?php else: ?>
        <section class="mobile-nav-group mobile-auth-group">
          <h3><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra3.t1c56ac8f2dc6', 'Hesap'), ENT_QUOTES, 'UTF-8') ?></h3>
          <a href="/login"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copy.t93f4dcc5424f', 'Giriş Yap'), ENT_QUOTES, 'UTF-8') ?></a>
          <a class="is-primary" href="/register"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copy.tf2c0c4779e9d', 'Kayıt Ol'), ENT_QUOTES, 'UTF-8') ?></a>
        </section>
      <?php endif; ?>
    </nav>
  </aside>
</div>


