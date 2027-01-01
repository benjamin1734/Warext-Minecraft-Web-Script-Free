<section class="content-shell public-error-v3 public-error-v3--banned" role="alert" aria-labelledby="public-error-title" aria-describedby="public-error-message">
  <div class="container public-error-v3__shell">
    <div class="public-error-v3__icon" aria-hidden="true"><?= $this->render('components.ui.icon',['name'=>'lock']) ?></div>
    <div class="eyebrow">403 · HESAP KISITLAMASI</div>
    <h1 id="public-error-title"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra1.tcc322accaeb4', 'Bu hesap şu anda kısıtlı'), ENT_QUOTES, 'UTF-8') ?></h1>
    <p id="public-error-message"><?= htmlspecialchars((string) $message, ENT_QUOTES, 'UTF-8') ?></p>
    <p class="public-error-v3__hint">Kısıtlamanın hatalı olduğunu düşünüyorsan site yönetimiyle sunucunun belirlediği iletişim kanallarından görüşebilirsin.</p>
    <div class="public-error-v3__actions">
      <a class="btn btn-primary" href="/pro?feature=support"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra5.tc90515d95450', 'Warext Pro'), ENT_QUOTES, 'UTF-8') ?></a>
      <a class="btn" href="/"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copy.tdcd2f7f89bdc', 'Ana Sayfa'), ENT_QUOTES, 'UTF-8') ?></a>
    </div>
    <small class="public-error-v3__reference">Referans: <?= htmlspecialchars((string) $reference, ENT_QUOTES, 'UTF-8') ?></small>
  </div>
</section>
