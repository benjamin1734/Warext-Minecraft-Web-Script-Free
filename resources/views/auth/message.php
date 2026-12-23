<?php
$manifest = is_array($theme['manifest'] ?? null) ? $theme['manifest'] : [];
$authUi = is_array($manifest['auth'] ?? null) ? $manifest['auth'] : [];
$visual = in_array(($authUi['visual'] ?? null), ['minimal','network','artwork'], true) ? (string) $authUi['visual'] : 'minimal';
?>
<section class="content-shell auth-v2 auth-v3" data-auth-layout="centered" data-auth-visual="<?= htmlspecialchars($visual, ENT_QUOTES, 'UTF-8') ?>">
  <div class="container auth-v2__shell auth-v2__shell--single">
    <div class="auth-v2__panel auth-v2__message">
      <span class="auth-v2__message-icon" aria-hidden="true"><?= $this->render('components.ui.icon',['name'=>'check']) ?></span>
      <div class="eyebrow">Hesap</div><h1><?= htmlspecialchars((string) $title, ENT_QUOTES, 'UTF-8') ?></h1>
      <div class="auth-v3__message-copy"><?= htmlspecialchars((string) $message, ENT_QUOTES, 'UTF-8') ?></div>
      <div class="actions"><a class="btn btn-primary" href="/login">Giriş</a><a class="btn" href="/">Ana sayfa</a></div>
    </div>
  </div>
</section>
