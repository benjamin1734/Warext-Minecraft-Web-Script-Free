<?php
$servers = is_array($servers ?? null) ? $servers : [];
?>
<section class="content-shell server-info-v3">
  <?= $this->render('components.ui.breadcrumbs', ['items' => [['label' => 'Ana Sayfa', 'href' => '/'], ['label' => 'Sunucu']]]) ?>
  <div class="ui-container server-info-v3__content">
    <header class="server-info-v3__hero">
      <?php $siteImages=is_array($theme['manifest']['site_images']??null)?$theme['manifest']['site_images']:[]; ?><img src="<?= htmlspecialchars((string)($siteImages['server_hero']??'/assets/illustrations/hero-modern.webp'),ENT_QUOTES,'UTF-8') ?>" alt="" width="1600" height="900" fetchpriority="high" decoding="async">
      <div class="server-info-v3__hero-copy">
        <span class="server-info-v3__eyebrow"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra5.t25cb3bc785a1', 'WAREXT NETWORK'), ENT_QUOTES, 'UTF-8') ?></span>
        <h1><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra4.t89697d3fec42', 'Maceraya katıl'), ENT_QUOTES, 'UTF-8') ?></h1>
        <p><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra4.t68bd9d385faf', 'Sunucu durumunu görüntüle, bağlantı adresini kopyala ve topluluğa katıl.'), ENT_QUOTES, 'UTF-8') ?></p>
      </div>
    </header>

    <section class="server-status-directory" aria-labelledby="server-status-directory-title">
      <header class="server-status-directory__head">
        <div><span class="server-info-v3__eyebrow"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra4.tad600590f8a5', 'SUNUCU AĞI'), ENT_QUOTES, 'UTF-8') ?></span><h2 id="server-status-directory-title"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copy.tadceeff05ce3', 'Sunucu durumu'), ENT_QUOTES, 'UTF-8') ?></h2><p><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra2.t64a599ae4783', 'Durum ve oyuncu sayıları son bağlantı kontrolünden alınır.'), ENT_QUOTES, 'UTF-8') ?></p></div>
        <span><?= count($servers) ?> açık sunucu</span>
      </header>
      <?php if ($servers === []): ?>
        <div class="server-status-directory__empty"><strong>Henüz herkese açık sunucu yok.</strong><span><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra5.t469d51b325d3', 'Yöneticin herkese açık bir sunucu eklediğinde burada listelenecek.'), ENT_QUOTES, 'UTF-8') ?></span><?php if (!empty($shellCanAdmin)): ?><a class="btn" href="/admin/minecraft/servers"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra4.t715c70af281b', 'Sunucu ayarlarını aç'), ENT_QUOTES, 'UTF-8') ?></a><?php endif; ?></div>
      <?php else: ?>
        <div class="server-status-grid">
          <?php foreach ($servers as $server):
            $state = in_array(($server['health_status'] ?? null), ['online','offline'], true) ? (string) $server['health_status'] : 'unknown';
            $stateLabel = match ($state) { 'online' => 'Çevrimiçi', 'offline' => 'Çevrimdışı', default => 'Durum bekleniyor' };
            $address = trim((string) ($server['public_address'] ?? ''));
            $players = $state === 'online' && is_numeric($server['online_players'] ?? null) ? max(0, (int) $server['online_players']) : null;
            $capacity = $state === 'online' && is_numeric($server['max_players'] ?? null) ? max(0, (int) $server['max_players']) : null;
          ?>
            <article class="server-status-card" data-state="<?= htmlspecialchars($state, ENT_QUOTES, 'UTF-8') ?>">
              <header class="server-status-card__head"><span class="server-status-card__indicator" aria-hidden="true"></span><div><h3><?= htmlspecialchars((string) $server['name'], ENT_QUOTES, 'UTF-8') ?></h3><span><?= !empty($server['is_primary']) ? 'Ana sunucu' : htmlspecialchars((string) ($server['slug'] ?? 'Minecraft'), ENT_QUOTES, 'UTF-8') ?></span></div><?= $this->render('components.ui.server-badge', ['state' => $state, 'label' => $stateLabel]) ?></header>
              <div class="server-status-card__metrics"><div><small>Oyuncular</small><strong><?= $players !== null ? number_format($players, 0, ',', '.') . ($capacity !== null && $capacity > 0 ? ' / ' . number_format($capacity, 0, ',', '.') : '') : '—' ?></strong></div><div><small>Yanıt süresi</small><strong><?= is_numeric($server['last_latency_ms'] ?? null) ? (int) $server['last_latency_ms'] . ' ms' : '—' ?></strong></div></div>
              <footer class="server-status-card__foot">
                <?php if ($address !== ''): ?><?= $this->render('components.ui.copy-ip-button', ['ip' => $address, 'label' => $server['name'] . ' adresini kopyala']) ?><?php else: ?><span class="server-status-card__address-missing"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra3.t5b85edd303e0', 'Katılım adresi ayarlanmamış'), ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                <small><?= !empty($server['last_checked_at']) ? 'Son kontrol: ' . htmlspecialchars((string) $server['last_checked_at'], ENT_QUOTES, 'UTF-8') : 'Henüz kontrol edilmedi' ?></small>
              </footer>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

    <div class="server-info-v3__steps">
      <article><span>01</span><h3>Minecraft'ı aç</h3><p><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra3.t01ca0b99f01a', 'Java veya Bedrock sürümünü başlat.'), ENT_QUOTES, 'UTF-8') ?></p></article>
      <article><span>02</span><h3><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra6.t9e9ec233f188', 'Çok oyunculuya geç'), ENT_QUOTES, 'UTF-8') ?></h3><p><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra4.tb2597222c13a', 'Sunucu ekle seçeneğini kullan.'), ENT_QUOTES, 'UTF-8') ?></p></article>
      <article><span>03</span><h3>Warext'e katıl</h3><p><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra1.t4af22c421538', 'Adresini ekle ve maceraya başla.'), ENT_QUOTES, 'UTF-8') ?></p></article>
    </div>
  </div>
</section>
