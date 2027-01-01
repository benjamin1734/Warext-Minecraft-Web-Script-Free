<?php
$isFeatureDisabled = (string) ($code ?? '') === 'module_disabled';
$isServerError = (int) $status >= 500 && !$isFeatureDisabled;
?>
<section class="content-shell public-error-v3 public-error-v3--server" role="alert" aria-labelledby="public-error-title" aria-describedby="public-error-message">
  <div class="container public-error-v3__shell">
    <div class="public-error-v3__icon" aria-hidden="true"><?= $this->render('components.ui.icon',['name'=>'warning']) ?></div>
    <div class="eyebrow"><?= (int) $status ?> · <?= $isFeatureDisabled ? 'ÖZELLİK KAPALI' : ($isServerError ? 'SUNUCU HATASI' : 'İŞLEM TAMAMLANAMADI') ?></div>
    <h1 id="public-error-title"><?= $isFeatureDisabled ? 'Bu özellik şu anda kapalı' : ($isServerError ? 'Bir şeyler planlandığı gibi gitmedi' : 'Bu işlemi tamamlayamadık') ?></h1>
    <p id="public-error-message"><?= htmlspecialchars((string) $message, ENT_QUOTES, 'UTF-8') ?></p>
    <div class="public-error-v3__actions">
      <a class="btn btn-primary" href="/"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copy.tdcd2f7f89bdc', 'Ana Sayfa'), ENT_QUOTES, 'UTF-8') ?></a>
      <a class="btn" href="/pro?feature=support"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra5.tc90515d95450', 'Warext Pro'), ENT_QUOTES, 'UTF-8') ?></a>
    </div>
    <small class="public-error-v3__reference">Referans: <?= htmlspecialchars((string) $reference, ENT_QUOTES, 'UTF-8') ?></small>
  </div>
</section>
