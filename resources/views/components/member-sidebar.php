<?php
$memberName = (string) ($shellUser['username'] ?? 'Oyuncu');
$memberPath = is_string($currentPath ?? null) ? $currentPath : '/';
$memberItems = [
    ['section' => 'GENEL', 'label' => 'Ana Sayfa', 'href' => '/', 'icon' => 'arrow-left', 'match' => ['/'], 'exact' => true],
    ['section' => 'HESAP', 'label' => 'Profilim', 'href' => '/profile', 'icon' => 'user', 'match' => ['/profile', '/account', '/oyuncu'], 'exact' => true],
    ['section' => 'HESAP', 'label' => 'Hesap Ayarları', 'href' => '/profile?settings=1#profile-panel-settings', 'icon' => 'folder', 'match' => []],
    ['section' => 'HESAP', 'label' => 'Minecraft Hesabım', 'href' => '/profile#profile-panel-minecraft', 'icon' => 'server', 'match' => []],
    ['section' => 'HESAP', 'label' => 'Bildirimler', 'href' => '/bildirimler', 'icon' => 'bell', 'match' => ['/bildirimler', '/notifications']],
    ['section' => 'HESAP', 'label' => 'Güvenlik', 'href' => '/profile/tfa', 'icon' => 'shield', 'match' => ['/profile/tfa'], 'exact' => true],
    ['section' => 'HESAP', 'label' => 'Oturumlar', 'href' => '/profile/sessions', 'icon' => 'lock', 'match' => ['/profile/sessions'], 'exact' => true],
    ['section' => 'TOPLULUK', 'label' => 'Mesajlar', 'href' => '/mesajlar', 'icon' => 'mail', 'match' => ['/mesajlar']],
    ['section' => 'TOPLULUK', 'label' => 'Favoriler', 'href' => '/favoriler', 'icon' => 'heart', 'match' => ['/favoriler']],
    ['section' => 'TOPLULUK', 'label' => 'Haberler', 'href' => '/haberler', 'icon' => 'file-text', 'match' => ['/haberler', '/haber']],
    ['section' => 'TOPLULUK', 'label' => 'Duyurular', 'href' => '/duyurular', 'icon' => 'bell', 'match' => ['/duyurular', '/duyuru']],
    ['section' => 'TOPLULUK', 'label' => 'Sunucu', 'href' => '/sunucu', 'icon' => 'server', 'match' => ['/sunucu']],
    ['section' => 'MAĞAZA', 'label' => 'Mağaza', 'href' => '/magaza', 'icon' => 'cart', 'match' => ['/magaza']],
    ['section' => 'MAĞAZA', 'label' => 'Siparişlerim', 'href' => '/siparisler', 'icon' => 'cart', 'match' => ['/siparisler', '/orders', '/odemeler', '/payments']],
    ['section' => 'MAĞAZA', 'label' => 'Cüzdanım', 'href' => '/cuzdan', 'icon' => 'wallet', 'match' => ['/cuzdan', '/wallet']],
    ['section' => 'MAĞAZA', 'label' => 'Envanterim', 'href' => '/envanter', 'icon' => 'package', 'match' => ['/envanter', '/inventory']],
];
$memberServerAddress = is_array($serverStatus ?? null) && is_string($serverStatus['address'] ?? null)
    ? trim((string) $serverStatus['address']) : '';
$memberServerState = is_array($serverStatus ?? null) ? (string) ($serverStatus['state'] ?? 'unknown') : 'unknown';
?>
<aside class="member-sidebar member-sidebar--account" aria-label="Üye menüsü">
  <a class="member-sidebar__brand" href="/" aria-label="<?= htmlspecialchars((string) ($brandShort ?? 'WAREXT'), ENT_QUOTES, 'UTF-8') ?> ana sayfa">
    <span class="member-sidebar__brand-mark" aria-hidden="true">W</span>
    <span class="member-sidebar__brand-copy"><strong><?= htmlspecialchars((string) ($brandShort ?? 'WAREXT'), ENT_QUOTES, 'UTF-8') ?></strong><small>Minecraft Topluluğu</small></span>
  </a>
  <div class="member-sidebar__identity">
    <?= $this->render('components.ui.avatar', ['name' => $memberName, 'src' => $shellUser['avatar_url'] ?? '', 'minecraftUsername' => $shellUser['minecraft_username'] ?? '', 'className' => 'member-sidebar__avatar']) ?>
    <span><strong><?= htmlspecialchars($memberName, ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra6.t87a76d3a2f52', 'Üye'), ENT_QUOTES, 'UTF-8') ?></small></span>
  </div>
  <section class="member-sidebar__community-server" aria-label="Minecraft sunucusu">
    <div class="member-sidebar__community-server-state"><span class="member-sidebar__server-dot member-sidebar__server-dot--<?= htmlspecialchars(in_array($memberServerState, ['online','offline'], true) ? $memberServerState : 'unknown', ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></span><span><?= htmlspecialchars($memberServerAddress !== '' ? (string) ($serverStatus['label'] ?? 'Durum bekleniyor') : 'Sunucu ayarlanmadı', ENT_QUOTES, 'UTF-8') ?></span></div>
    <?php if ($memberServerAddress !== ''): ?><?= $this->render('components.ui.copy-ip-button', ['ip' => $memberServerAddress, 'label' => 'Sunucuya Katıl']) ?><?php else: ?><a class="member-sidebar__community-server-link" href="/sunucu"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra4.tf0c09f250f75', 'Sunucu bilgileri'), ENT_QUOTES, 'UTF-8') ?></a><?php endif; ?>
    <?php if (is_numeric($serverStatus['online_players'] ?? null)): ?><small><?= number_format((int) $serverStatus['online_players'], 0, ',', '.') ?> çevrimiçi oyuncu</small><?php endif; ?>
    <small><?= number_format(max(0, (int) ($communityMemberCount ?? 0)), 0, ',', '.') ?> toplam üye</small>
  </section>
  <nav class="member-sidebar__nav" aria-label="Üye menü bağlantıları">
    <div class="member-sidebar__group">
      <?php $memberLastSection = null; ?>
      <?php foreach ($memberItems as $item):
          $memberSection = (string) ($item['section'] ?? '');
          if ($memberSection !== '' && $memberSection !== $memberLastSection): ?>
            <span class="member-sidebar__group-label"><?= htmlspecialchars($memberSection, ENT_QUOTES, 'UTF-8') ?></span>
          <?php endif; $memberLastSection = $memberSection;
          $active = false;
          foreach ($item['match'] as $matchPath) {
              $matches = !empty($item['exact'])
                  ? $memberPath === $matchPath
                  : (($matchPath === '/' && $memberPath === '/') || ($matchPath !== '/' && ($memberPath === $matchPath || str_starts_with($memberPath, $matchPath . '/'))));
              if ($matches) {
                  $active = true;
                  break;
              }
          }
        ?>
          <a class="member-sidebar__link<?= $active ? ' is-active' : '' ?>" href="<?= htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8') ?>"<?= $active ? ' aria-current="page"' : '' ?>>
            <?= $this->render('components.ui.icon', ['name' => $item['icon']]) ?>
            <span><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></span>
            <?php if ($item['href'] === '/bildirimler' && (int) ($notificationCount ?? 0) > 0): ?><small><?= min(99, (int) $notificationCount) ?></small><?php endif; ?>
          </a>
      <?php endforeach; ?>
    </div>
  </nav>
  <form class="member-sidebar__logout" method="post" action="/logout">
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) ($csrf ?? ''), ENT_QUOTES, 'UTF-8') ?>">
    <?= $this->render('components.ui.icon', ['name' => 'arrow-left']) ?><button type="submit"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copy.t283092d12a56', 'Çıkış Yap'), ENT_QUOTES, 'UTF-8') ?></button>
  </form>
</aside>





