<?php
$manifest = is_array($theme['manifest'] ?? null) ? $theme['manifest'] : [];
$authUi = is_array($manifest['auth'] ?? null) ? $manifest['auth'] : [];
$layout = in_array(($authUi['layout'] ?? null), ['centered','split'], true) ? (string) $authUi['layout'] : 'centered';
$visual = in_array(($authUi['visual'] ?? null), ['minimal','network','artwork'], true) ? (string) $authUi['visual'] : 'minimal';
?>
<section class="content-shell auth-v2 auth-v3" data-auth-layout="<?= htmlspecialchars($layout, ENT_QUOTES, 'UTF-8') ?>" data-auth-visual="<?= htmlspecialchars($visual, ENT_QUOTES, 'UTF-8') ?>">
  <div class="container auth-v2__shell auth-v2__shell--single">
    <div class="auth-v2__panel auth-v2__panel--recovery">
      <div class="auth-v2__recovery-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12a8 8 0 1 0 2.34-5.66L4 8.5"></path><path d="M4 4v4.5h4.5"></path><path d="M12 8v4l2.5 1.5"></path></svg></div>
      <header class="auth-v2__head"><div class="eyebrow"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra2.tbde6632ed8e8', 'Güvenlik'), ENT_QUOTES, 'UTF-8') ?></div><h1><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra5.t7f51a9b76aae', 'Yeni parola'), ENT_QUOTES, 'UTF-8') ?></h1><p><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra3.t9ce95f12ad4e', 'Hesabın için güçlü ve daha önce kullanmadığın bir parola belirle.'), ENT_QUOTES, 'UTF-8') ?></p></header>
      <?php if ($error !== null): ?><div id="reset-error"><?= $this->render('components.ui.feedback', ['kind'=>'alert','variant'=>'danger','title'=>$tokenValid ? 'Parola güncellenemedi' : 'Bağlantı geçersiz','message'=>(string)$error]) ?></div><?php endif; ?>
      <?php if ($message !== null): ?><?= $this->render('components.ui.feedback', ['kind'=>'alert','variant'=>'success','title'=>'Parola güncellendi','message'=>(string)$message]) ?><?php endif; ?>
      <?php if ($message === null && $tokenValid): ?>
        <form class="auth-v2__form" method="post" action="/password/reset"<?= $error !== null ? ' aria-describedby="reset-error"' : '' ?>>
          <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="token" value="<?= htmlspecialchars((string) $token, ENT_QUOTES, 'UTF-8') ?>">
          <label for="reset-password"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra5.t7f51a9b76aae', 'Yeni parola'), ENT_QUOTES, 'UTF-8') ?></label><div class="auth-v2__password-field"><span class="auth-v2__field-icon"><?= $this->render('components.ui.icon',['name'=>'lock']) ?></span><input id="reset-password" type="password" name="password" minlength="12" autocomplete="new-password" aria-describedby="reset-help" required autofocus><button class="auth-v2__password-toggle" type="button" data-password-toggle aria-controls="reset-password" aria-label="Parolayı göster" aria-pressed="false"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path class="auth-v2__eye-open" d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"></path><circle class="auth-v2__eye-open" cx="12" cy="12" r="3"></circle><path class="auth-v2__eye-closed" d="m3 3 18 18M10.6 5.1A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a16 16 0 0 1-3.1 4.2M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7c1 0 2-.2 2.9-.5"></path></svg></button></div>
          <small id="reset-help" class="muted">En az 12 karakter; en az bir harf ve bir rakam kullan.</small>
          <button class="btn btn-primary auth-v2__submit" type="submit"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra4.t652fec1142bd', 'Parolayı Güncelle'), ENT_QUOTES, 'UTF-8') ?></button>
        </form>
      <?php elseif ($message === null): ?>
        <p class="auth-v2__switch"><a href="/password/forgot"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra5.tb3038bdcd5bb', 'Yeni sıfırlama bağlantısı iste'), ENT_QUOTES, 'UTF-8') ?></a></p>
      <?php endif; ?>
      <p class="auth-v2__switch"><a href="/login"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra2.t9ff2fd4e9f6d', 'Girişe dön'), ENT_QUOTES, 'UTF-8') ?></a></p>
    </div>
  </div>
</section>
