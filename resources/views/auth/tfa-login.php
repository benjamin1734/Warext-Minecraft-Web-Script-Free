<section class="content-shell auth-v2 auth-v3 tfa-screen" data-auth-layout="centered">
  <div class="container auth-v2__shell auth-v2__shell--single">
    <div class="auth-v2__panel">
      <header class="auth-v2__head"><div class="eyebrow">HESAP GÜVENLİĞİ</div><h1>Girişini doğrula</h1><p>Authenticator uygulamasındaki 6 haneli kodu veya tek kullanımlık kurtarma kodunu gir.</p></header>
      <?php if (($error ?? null) !== null): ?><div><?= $this->render('components.ui.feedback', ['kind'=>'alert','variant'=>'danger','title'=>'Doğrulama başarısız','message'=>(string) $error]) ?></div><?php endif; ?>
      <form class="auth-v2__form" method="post" action="/login/tfa">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) ($csrf ?? ''), ENT_QUOTES, 'UTF-8') ?>">
        <label for="tfa-login-code">Doğrulama kodu</label>
        <input id="tfa-login-code" class="tfa-code-input" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="24" autofocus required>
        <button class="btn btn-primary auth-v2__submit" type="submit">Giriş yap</button>
      </form>
      <form method="post" action="/login/tfa/cancel" class="tfa-cancel-form"><input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) ($csrf ?? ''), ENT_QUOTES, 'UTF-8') ?>"><button class="btn" type="submit">İptal et ve girişe dön</button></form>
    </div>
  </div>
</section>
