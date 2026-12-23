<?php
$selectedFeature = is_string($selectedFeature ?? null) ? $selectedFeature : null;
$premiumFeatures = is_array($premiumFeatures ?? null) ? $premiumFeatures : [];
?>
<section class="content-shell public-document-v3">
  <div class="container public-document-v3__shell">
    <header class="public-document-v3__head">
      <span class="eyebrow">WAREXT PRO</span>
      <div>
        <h1><?= $selectedFeature !== null ? htmlspecialchars($selectedFeature, ENT_QUOTES, 'UTF-8') : 'Warext Pro özellikleri' ?></h1>
        <p>Warext Pro, topluluk yönetimi, mağaza ve Minecraft sunucusu için aşağıdaki ek sistemleri sunar.</p>
      </div>
    </header>
    <div class="public-document-v3__content">
      <ul>
        <?php foreach ($premiumFeatures as $feature): ?>
          <li><strong><?= htmlspecialchars((string) ($feature['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>:</strong> <?= htmlspecialchars((string) ($feature['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></li>
        <?php endforeach; ?>
      </ul>
      <p>Pro sürümü hakkında bilgi için Warext ekibiyle iletişime geç.</p>
    </div>
    <footer class="public-document-v3__footer">
      <a class="btn btn-primary" href="https://warext.com/">Warext Pro</a>
      <a class="btn" href="/">Ana sayfa</a>
    </footer>
  </div>
</section>
