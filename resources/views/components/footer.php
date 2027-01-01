<?php
$footerManifest = is_array($theme['manifest']['footer'] ?? null) ? $theme['manifest']['footer'] : [];
$showLegalLinks = ($footerManifest['legal_links'] ?? true) === true;
$showServerFooter = ($footerManifest['server_status'] ?? true) === true;
$showCredit = ($footerManifest['credit_visibility'] ?? true) === true;
$showNavigation = ($footerManifest['show_navigation'] ?? true) === true;
$showSocial = ($footerManifest['social_links'] ?? true) === true;
$socialLinks = $showSocial && is_array($socialLinks ?? null) ? $socialLinks : [];
$footerAvailableColumns = 1 + 1 + ($showNavigation ? 2 : 0) + ($socialLinks !== [] ? 1 : 0)
    + ($showLegalLinks && !empty($footerPages) ? 1 : 0);
$footerColumns = max(1, min(6, (int) ($footerManifest['columns'] ?? 5), $footerAvailableColumns));
$serverAddress = is_array($serverStatus ?? null) && is_string($serverStatus['address'] ?? null)
    ? trim((string) $serverStatus['address']) : '';
$serverState = is_array($serverStatus ?? null) ? (string) ($serverStatus['state'] ?? 'unknown') : 'unknown';
if (!in_array($serverState, ['online','offline','unknown'], true)) $serverState = 'unknown';
$footerLogoLight = is_string($brandLogoLight ?? null) ? trim($brandLogoLight) : '';
$footerLogoDark = is_string($brandLogoDark ?? null) ? trim($brandLogoDark) : '';
$footerLogoDefault = is_string($brandLogoDefault ?? null) && trim($brandLogoDefault) !== '' ? trim($brandLogoDefault) : '/assets/brand/warext-server-logo-v1.png';
$footerTagline = \Warext\MinecraftWeb\View\Theme\ThemeSdk::replacePlainTokens((string) ($siteTagline ?? 'Minecraft topluluğunun merkezi'), get_defined_vars());
$footerSiteName = trim((string) ($siteName ?? ''));
?>
<footer class="site-footer site-footer-v3">
  <div class="ui-container site-footer-v3__grid site-footer-v3__grid--<?= $footerColumns ?>">
    <section class="site-footer-v3__brand">
      <a class="site-footer-v3__logo" href="/" aria-label="<?= htmlspecialchars((string) $siteName, ENT_QUOTES, 'UTF-8') ?> ana sayfa">
        <?php if ($footerLogoLight !== '' || $footerLogoDark !== ''): ?>
          <span class="site-footer-v3__brand-logos" aria-hidden="true">
            <?php if ($footerLogoLight !== ''): ?><img class="site-footer-v3__brand-image site-footer-v3__brand-image--light" src="<?= htmlspecialchars($footerLogoLight, ENT_QUOTES, 'UTF-8') ?>" alt="" width="56" height="48" loading="lazy" decoding="async" onerror="this.onerror=null;this.src='/assets/brand/warext-server-logo-v1.png';"><?php endif; ?>
            <?php if ($footerLogoDark !== ''): ?><img class="site-footer-v3__brand-image site-footer-v3__brand-image--dark" src="<?= htmlspecialchars($footerLogoDark, ENT_QUOTES, 'UTF-8') ?>" alt="" width="56" height="48" loading="lazy" decoding="async" onerror="this.onerror=null;this.src='/assets/brand/warext-server-logo-v1.png';"><?php endif; ?>
          </span>
        <?php else: ?><span class="site-footer-v3__brand-logos" aria-hidden="true"><img class="site-footer-v3__brand-image" src="<?= htmlspecialchars($footerLogoDefault, ENT_QUOTES, 'UTF-8') ?>" alt="" width="56" height="48" loading="lazy" decoding="async"></span><?php endif; ?>
        <span><strong><?= htmlspecialchars((string) $siteName, ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars($footerTagline, ENT_QUOTES, 'UTF-8') ?></small></span>
      </a>
      <?php if ($showServerFooter && is_array($serverStatus ?? null)): ?>
        <div class="site-footer-v3__server">
          <span class="header-server-pill__dot" data-state="<?= htmlspecialchars($serverState, ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></span>
          <div>
            <small><?= htmlspecialchars((string) ($serverStatus['name'] ?? 'Minecraft'), ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string) ($serverStatus['label'] ?? 'Durum bilinmiyor'), ENT_QUOTES, 'UTF-8') ?></small>
            <?php if ($serverAddress !== ''): ?><button type="button" data-copy-ip="<?= htmlspecialchars($serverAddress, ENT_QUOTES, 'UTF-8') ?>" data-copy-label="IP Kopyala" aria-label="Sunucu IP adresini kopyala: <?= htmlspecialchars($serverAddress, ENT_QUOTES, 'UTF-8') ?>"><strong data-copy-text><?= htmlspecialchars($serverAddress, ENT_QUOTES, 'UTF-8') ?></strong><?= $this->render('components.ui.icon', ['name' => 'copy']) ?></button><?php endif; ?>
          </div>
        </div>
      <?php endif; ?>
      <?php if ($showSocial && is_string($discordUrl ?? null) && $discordUrl !== ''): ?>
        <a class="site-footer-v3__community" href="<?= htmlspecialchars($discordUrl, ENT_QUOTES, 'UTF-8') ?>" rel="noopener noreferrer"><?= $this->render('components.ui.icon', ['name' => 'users']) ?><span><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra5.t3f89322b7f65', 'Topluluğa Katıl'), ENT_QUOTES, 'UTF-8') ?></span><?= $this->render('components.ui.icon', ['name' => 'external-link']) ?></a>
      <?php endif; ?>
    </section>

    <?php if ($showNavigation): ?>
      <nav class="site-footer-v3__column" aria-label="Keşfet">
        <h2><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'footer.discover_label', 'Keşfet'), ENT_QUOTES, 'UTF-8') ?></h2>
        <a href="/magaza"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'navigation.store_label', 'Mağaza'), ENT_QUOTES, 'UTF-8') ?></a>
        <a href="/sunucu"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'navigation.servers_label', 'Sunucular'), ENT_QUOTES, 'UTF-8') ?></a>
        <a href="/haberler"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'navigation.news_label', 'Haberler'), ENT_QUOTES, 'UTF-8') ?></a>
        <a href="/duyurular"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'navigation.announcements_label', 'Duyurular'), ENT_QUOTES, 'UTF-8') ?></a>
      </nav>
      <nav class="site-footer-v3__column" aria-label="Topluluk">
        <h2><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'footer.community_label', 'Topluluk'), ENT_QUOTES, 'UTF-8') ?></h2>
        <a href="/uyeler"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'navigation.members_label', 'Üyeler'), ENT_QUOTES, 'UTF-8') ?></a>
        <?php if ($shellUser === null): ?><a href="/register"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'footer.join_label', 'Aramıza Katıl'), ENT_QUOTES, 'UTF-8') ?></a><?php endif; ?>
      </nav>
    <?php endif; ?>

    <?php if ($socialLinks !== []): ?>
      <nav class="site-footer-v3__column site-footer-v3__social" aria-label="Sosyal medya">
        <h2><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'footer.social_label', 'Bizi Takip Et'), ENT_QUOTES, 'UTF-8') ?></h2>
        <?php foreach ($socialLinks as $socialLink): ?>
          <?php if (is_array($socialLink) && isset($socialLink['label'], $socialLink['url'])): ?>
            <a href="<?= htmlspecialchars((string) $socialLink['url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer"><?= htmlspecialchars((string) $socialLink['label'], ENT_QUOTES, 'UTF-8') ?></a>
          <?php endif; ?>
        <?php endforeach; ?>
      </nav>
    <?php endif; ?>

    <nav class="site-footer-v3__column site-footer-v3__pro" aria-label="Warext Pro">
      <h2><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra5.tc90515d95450', 'Warext Pro'), ENT_QUOTES, 'UTF-8') ?></h2>
      <a href="/pro"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra4.t482a28563dd1', 'Pro özelliklerini incele'), ENT_QUOTES, 'UTF-8') ?></a>
    </nav>

    <?php if ($showLegalLinks && !empty($footerPages)): ?>
      <nav class="site-footer-v3__column site-footer-v3__legal" aria-label="Bilgi ve yasal sayfalar">
        <h2><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'footer.legal_label', 'Bilgi'), ENT_QUOTES, 'UTF-8') ?></h2>
        <?php foreach ($footerPages as $footerPage): ?>
          <a href="/sayfa/<?= rawurlencode((string) ($footerPage['slug'] ?? '')) ?>"><?= htmlspecialchars((string) ($footerPage['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?></a>
        <?php endforeach; ?>
      </nav>
    <?php endif; ?>
  </div>
  <div class="ui-container site-footer-v3__bottom">
    <span>© <?= date('Y') ?> <?= htmlspecialchars((string) $siteName, ENT_QUOTES, 'UTF-8') ?></span>
    <strong class="site-footer-credit">Bu site <a href="https://www.portfolio.warext.com/" target="_blank" rel="noopener noreferrer"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra5.t209ea96c3222', 'benjamin17'), ENT_QUOTES, 'UTF-8') ?></a> tarafından tasarlandı ve geliştirildi.</strong>
    <?php if ($showCredit): ?><span>Warext Minecraft Web Script · Warext Studios</span><?php endif; ?>
  </div>
</footer>

