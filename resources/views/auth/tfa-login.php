<section class="content-shell auth-v2 auth-v3 tfa-screen" data-auth-layout="centered">
  <div class="container auth-v2__shell auth-v2__shell--single">
    <div class="auth-v2__panel">
      <header class="auth-v2__head"><div class="eyebrow"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra3.tb674097f5036', 'HESAP GÜVENLİĞİ'), ENT_QUOTES, 'UTF-8') ?></div><h1><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra2.te1816d12f5a1', 'Girişini doğrula'), ENT_QUOTES, 'UTF-8') ?></h1><p><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra1.t1fd367f14710', 'Authenticator uygulamasındaki 6 haneli kodu veya tek kullanımlık kurtarma kodunu gir.'), ENT_QUOTES, 'UTF-8') ?></p></header>
      <?php if (($error ?? null) !== null): ?><div><?= $this->render('components.ui.feedback', ['kind'=>'alert','variant'=>'danger','title'=>'Doğrulama başarısız','message'=>(string) $error]) ?></div><?php endif; ?>
      <form class="auth-v2__form" method="post" action="/login/tfa">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) ($csrf ?? ''), ENT_QUOTES, 'UTF-8') ?>">
        <label for="tfa-login-code">Doğrulama kodu</label>
        <input id="tfa-login-code" class="tfa-code-input" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="24" autofocus required>
        <button class="btn btn-primary auth-v2__submit" type="submit"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra2.tb872b116e8f6', 'Giriş yap'), ENT_QUOTES, 'UTF-8') ?></button>
      </form>
      <form method="post" action="/login/tfa/cancel" class="tfa-cancel-form"><input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) ($csrf ?? ''), ENT_QUOTES, 'UTF-8') ?>"><button class="btn" type="submit"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra6.tc5c5eedb1ba1', 'İptal et ve girişe dön'), ENT_QUOTES, 'UTF-8') ?></button></form>
    </div>
  </div>
</section>
