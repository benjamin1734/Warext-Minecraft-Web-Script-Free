<?php
$footerPages = is_array($footerPages ?? null) ? $footerPages : [];
$statusState = (string) ($serverStatus['state'] ?? 'unknown');
$statusLabel = (string) ($serverStatus['label'] ?? 'Durum bilinmiyor');
$statusName = (string) ($serverStatus['name'] ?? 'Minecraft');
?>
<footer class="site-footer nexus-footer">
  <div class="container nexus-footer__shell">
    <section class="nexus-footer__brand" aria-label="Warext Nexus">
      <div class="nexus-footer__brandline">
        <span class="nexus-footer__mark" aria-hidden="true"><img src="/assets/brand/warext-server-logo-v1.png" alt="" width="48" height="48" loading="lazy" decoding="async"></span>
        <div>
          <strong><?= htmlspecialchars((string) $siteName, ENT_QUOTES, 'UTF-8') ?></strong>
          <span>Powered by Warext Nexus</span>
        </div>
      </div>
      <p>Minecraft sunucusu, mağaza ve topluluk deneyimini tek premium network merkezinde birleştir.</p>
      <a class="nexus-footer__status" href="/" aria-label="<?= htmlspecialchars($statusName . ' sunucu durumu: ' . $statusLabel, ENT_QUOTES, 'UTF-8') ?>">
        <span class="nexus-footer__status-dot nexus-footer__status-dot--<?= htmlspecialchars(in_array($statusState, ['online','offline'], true) ? $statusState : 'unknown', ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></span>
        <span><small>Sunucu Durumu</small><strong><?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') ?></strong></span>
      </a>
    </section>

    <nav class="nexus-footer__column" aria-label="Nexus ana bağlantıları">
      <strong>Keşfet</strong>
      <a href="/">Ana Sayfa</a>
      <a href="/sunucu">Sunucular</a>
      <a href="/magaza">Mağaza</a>
      <a href="/haberler">Haberler</a>
      <a href="/uyeler">Üyeler</a>
    </nav>

    <nav class="nexus-footer__column" aria-label="Topluluk ve destek">
      <strong>Topluluk</strong>
      <a href="/duyurular">Duyurular</a>
      <?php if (($shellUser ?? null) !== null): ?><a href="/profile">Hesabım</a><?php else: ?><a href="/login">Giriş Yap</a><?php endif; ?>
    </nav>

    <?php if ($footerPages !== []): ?>
      <nav class="nexus-footer__column nexus-footer__legal" aria-label="Yasal ve bilgilendirme sayfaları">
        <strong>Bilgilendirme</strong>
        <?php foreach ($footerPages as $footerPage): ?>
          <a href="/sayfa/<?= rawurlencode((string) ($footerPage['slug'] ?? '')) ?>"><?= htmlspecialchars((string) ($footerPage['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?></a>
        <?php endforeach; ?>
      </nav>
    <?php endif; ?>

    <nav class="nexus-footer__column nexus-footer__pro" aria-label="Warext Pro"><strong>Warext Pro</strong><a href="/pro">Pro özelliklerini incele</a></nav>
  </div>
  <div class="container nexus-footer__bottom">
    <span>© <?= date('Y') ?> <?= htmlspecialchars((string) $siteName, ENT_QUOTES, 'UTF-8') ?></span>
    <span>WAREXT NEXUS · Minecraft Network Theme</span>
  </div>
</footer>
