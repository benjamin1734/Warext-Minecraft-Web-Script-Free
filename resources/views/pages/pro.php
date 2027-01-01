<?php
$selectedFeature = is_string($selectedFeature ?? null) ? $selectedFeature : null;
$premiumFeatures = is_array($premiumFeatures ?? null) ? $premiumFeatures : [];
?>
<section class="content-shell public-document-v3">
  <div class="container public-document-v3__shell">
    <header class="public-document-v3__head">
      <span class="eyebrow"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra5.t1368e6c71639', 'WAREXT PRO'), ENT_QUOTES, 'UTF-8') ?></span>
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
      <p><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra4.t257b64aa11a0', 'Pro sürümü hakkında bilgi için Warext ekibiyle iletişime geç.'), ENT_QUOTES, 'UTF-8') ?></p>
    </div>
    <footer class="public-document-v3__footer">
      <a class="btn btn-primary" href="https://warext.com/"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra5.tc90515d95450', 'Warext Pro'), ENT_QUOTES, 'UTF-8') ?></a>
      <a class="btn" href="/"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra1.tf463b54275f3', 'Ana sayfa'), ENT_QUOTES, 'UTF-8') ?></a>
    </footer>
  </div>
</section>
