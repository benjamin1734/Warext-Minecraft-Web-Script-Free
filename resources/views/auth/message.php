<?php
$manifest = is_array($theme['manifest'] ?? null) ? $theme['manifest'] : [];
$authUi = is_array($manifest['auth'] ?? null) ? $manifest['auth'] : [];
$visual = in_array(($authUi['visual'] ?? null), ['minimal','network','artwork'], true) ? (string) $authUi['visual'] : 'minimal';
?>
<section class="content-shell auth-v2 auth-v3" data-auth-layout="centered" data-auth-visual="<?= htmlspecialchars($visual, ENT_QUOTES, 'UTF-8') ?>">
  <div class="container auth-v2__shell auth-v2__shell--single">
    <div class="auth-v2__panel auth-v2__message">
      <span class="auth-v2__message-icon" aria-hidden="true"><?= $this->render('components.ui.icon',['name'=>'check']) ?></span>
      <div class="eyebrow"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra3.t1c56ac8f2dc6', 'Hesap'), ENT_QUOTES, 'UTF-8') ?></div><h1><?= htmlspecialchars((string) $title, ENT_QUOTES, 'UTF-8') ?></h1>
      <div class="auth-v3__message-copy"><?= htmlspecialchars((string) $message, ENT_QUOTES, 'UTF-8') ?></div>
      <div class="actions"><a class="btn btn-primary" href="/login"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra2.t790357450f9c', 'Giriş'), ENT_QUOTES, 'UTF-8') ?></a><a class="btn" href="/"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra1.tf463b54275f3', 'Ana sayfa'), ENT_QUOTES, 'UTF-8') ?></a></div>
    </div>
  </div>
</section>
