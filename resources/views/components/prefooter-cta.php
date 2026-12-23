<?php
$footerManifest = is_array($theme['manifest']['footer'] ?? null) ? $theme['manifest']['footer'] : [];
$enabled = ($footerManifest['cta_enabled'] ?? true) === true;
$path = is_string($currentPath ?? null) ? $currentPath : '/';
$skip = ($shellUser ?? null) !== null || $path === '/' || str_starts_with($path, '/login') || str_starts_with($path, '/register') || str_starts_with($path, '/password');
if (!$enabled || $skip) return;
$title = trim((string) ($footerManifest['cta_title'] ?? 'Sunucuda yerini al'));
$text = trim((string) ($footerManifest['cta_text'] ?? 'Sunucular, haberler ve hesabın tek merkezde.'));
$label = trim((string) ($footerManifest['cta_label'] ?? 'Hemen Katıl'));
$url = trim((string) ($footerManifest['cta_url'] ?? '/register'));
if ($shellUser !== null && $url === '/register') {
    $url = '/magaza';
    $label = 'Mağazayı Keşfet';
}
if ($url === '' || (!str_starts_with($url, '/') && preg_match('#^https?://#i', $url) !== 1) || str_starts_with($url, '//')) {
    $url = '/register';
}
?>
<section class="shell-prefooter" aria-label="Hızlı katılım">
  <div class="ui-container shell-prefooter__inner">
    <div>
      <div class="ui-surface__eyebrow"><?= htmlspecialchars((string) ($siteName ?? 'Minecraft Sunucusu'), ENT_QUOTES, 'UTF-8') ?></div>
      <h2><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h2>
      <?php if ($text !== ''): ?><p><?= htmlspecialchars($text, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
    </div>
    <div class="ui-cluster shell-prefooter__actions">
      <?= $this->render('components.ui.button', ['label' => $label, 'href' => $url, 'variant' => 'primary', 'icon' => 'arrow-right']) ?>
      <?php if (is_string($discordUrl ?? null) && $discordUrl !== ''): ?><?= $this->render('components.ui.button', ['label' => 'Topluluğa Katıl', 'href' => $discordUrl, 'variant' => 'secondary', 'icon' => 'users']) ?><?php endif; ?>
    </div>
  </div>
</section>
