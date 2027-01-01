<section class="content-shell public-error-v3 public-error-v3--404" role="region" aria-labelledby="public-error-title" aria-describedby="public-error-message">
  <div class="container public-error-v3__shell">
    <div class="public-error-v3__icon" aria-hidden="true"><?= $this->render('components.ui.icon',['name'=>'info']) ?></div>
    <div class="eyebrow">404 · SAYFA BULUNAMADI</div>
    <h1 id="public-error-title"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra1.t5ffbedec60a7', 'Aradığın sayfaya ulaşamadık'), ENT_QUOTES, 'UTF-8') ?></h1>
    <p id="public-error-message"><?= htmlspecialchars((string) $message, ENT_QUOTES, 'UTF-8') ?></p>
    <div class="public-error-v3__actions">
      <a class="btn btn-primary" href="/"><?= $this->render('components.ui.icon',['name'=>'arrow-left']) ?> Ana Sayfa</a>
      <a class="btn" href="/pro?feature=support"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra5.tc90515d95450', 'Warext Pro'), ENT_QUOTES, 'UTF-8') ?></a>
    </div>
    <small class="public-error-v3__reference">Referans: <?= htmlspecialchars((string) $reference, ENT_QUOTES, 'UTF-8') ?></small>
  </div>
</section>
