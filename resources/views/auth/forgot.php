<?php
$manifest = is_array($theme['manifest'] ?? null) ? $theme['manifest'] : [];
$authUi = is_array($manifest['auth'] ?? null) ? $manifest['auth'] : [];
$layout = in_array(($authUi['layout'] ?? null), ['centered','split'], true) ? (string) $authUi['layout'] : 'centered';
$visual = in_array(($authUi['visual'] ?? null), ['minimal','network','artwork'], true) ? (string) $authUi['visual'] : 'minimal';
?>
<section class="content-shell auth-v2 auth-v3" data-auth-layout="<?= htmlspecialchars($layout, ENT_QUOTES, 'UTF-8') ?>" data-auth-visual="<?= htmlspecialchars($visual, ENT_QUOTES, 'UTF-8') ?>">
  <div class="container auth-v2__shell auth-v2__shell--single">
    <div class="auth-v2__panel auth-v2__panel--recovery">
      <div class="auth-v2__recovery-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"></rect><path d="m3 7 9 6 9-6"></path></svg></div>
      <header class="auth-v2__head"><div class="eyebrow">Şifreni sıfırla</div><h1>Hesap erişimini geri kazan</h1><p>Kayıtlı e-posta adresine şifre sıfırlama bağlantısı göndereceğiz.</p></header>
      <?php if ($message !== null): ?><?= $this->render('components.ui.feedback', ['kind'=>'alert','variant'=>'success','title'=>'İstek alındı','message'=>(string)$message]) ?><?php endif; ?>
      <form class="auth-v2__form" method="post" action="/password/forgot">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">
        <label for="forgot-email">E-posta adresi</label><div class="auth-v2__input-field"><span class="auth-v2__field-icon"><?= $this->render('components.ui.icon',['name'=>'mail']) ?></span><input id="forgot-email" type="email" name="email" autocomplete="email" placeholder="ornek@eposta.com" required></div>
        <button class="btn btn-primary auth-v2__submit" type="submit">Sıfırlama bağlantısı gönder <?= $this->render('components.ui.icon',['name'=>'arrow-right']) ?></button>
      </form>
      <div class="auth-v2__divider"><span>veya</span></div>
      <a class="btn auth-v2__back-login" href="/login">Giriş sayfasına dön</a>
    </div>
  </div>
</section>
