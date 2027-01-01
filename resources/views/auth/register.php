<?php
$values = is_array($values ?? null) ? $values : [];
$manifest = is_array($theme['manifest'] ?? null) ? $theme['manifest'] : [];
$authUi = is_array($manifest['auth'] ?? null) ? $manifest['auth'] : [];
$isDefaultTheme = (string) ($theme['key'] ?? '') === 'default';
$layout = $isDefaultTheme ? 'split' : (in_array(($authUi['layout'] ?? null), ['centered','split'], true) ? (string) $authUi['layout'] : 'centered');
$visual = $isDefaultTheme ? 'network' : (in_array(($authUi['visual'] ?? null), ['minimal','network','artwork'], true) ? (string) $authUi['visual'] : 'minimal');
$showBrand = $isDefaultTheme || ($authUi['show_brand_panel'] ?? false) === true;
?>
<section class="content-shell auth-v2 auth-v3 auth-v2--register" data-auth-layout="<?= htmlspecialchars($layout, ENT_QUOTES, 'UTF-8') ?>" data-auth-visual="<?= htmlspecialchars($visual, ENT_QUOTES, 'UTF-8') ?>">
  <div class="container auth-v2__shell">
    <?php if ($showBrand): ?>
      <aside class="auth-v2__brand auth-v2__brand--register" aria-label="Warext topluluğu">
        <span class="auth-v2__brand-art" aria-hidden="true"><img src="<?= htmlspecialchars((string) (($manifest['site_images']['auth_brand'] ?? null) ?: '/assets/illustrations/news-season.webp'), ENT_QUOTES, 'UTF-8') ?>" alt="" decoding="async"></span>
        <div class="auth-v2__benefit-card"><div class="eyebrow">Topluluğa katıl</div><strong>Oyun, topluluk ve ödüller</strong><p><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra5.td6167cde4022', 'Warext hesabınla tüm dünyalara tek yerden ulaş.'), ENT_QUOTES, 'UTF-8') ?></p><ul class="auth-v2__benefits"><li><span aria-hidden="true"><?= $this->render('components.ui.icon',['name'=>'users']) ?></span>Aktif topluluk</li><li><span aria-hidden="true"><?= $this->render('components.ui.icon',['name'=>'sparkles']) ?></span>Özel etkinlikler</li><li><span aria-hidden="true"><?= $this->render('components.ui.icon',['name'=>'trophy']) ?></span>Kaliteli oyun deneyimi</li></ul></div>
      </aside>
    <?php endif; ?>
    <div class="auth-v2__panel">
      <header class="auth-v2__head"><div class="eyebrow">Aramıza katıl</div><h1><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra5.t9ad559dd611c', 'Warext topluluğuna hoş geldin'), ENT_QUOTES, 'UTF-8') ?></h1><p><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra3.td04f072578ee', 'Hemen hesabını oluştur, maceraya katıl ve topluluğumuzla tanış.'), ENT_QUOTES, 'UTF-8') ?></p></header>
      <?php if ($error !== null): ?><div id="register-error"><?= $this->render('components.ui.feedback', ['kind'=>'alert','variant'=>'danger','title'=>'Hesap oluşturulamadı','message'=>(string)$error]) ?></div><?php endif; ?>
      <?php if ($message !== null): ?><?= $this->render('components.ui.feedback', ['kind'=>'alert','variant'=>'success','title'=>'Hesap oluşturuldu','message'=>(string)$message]) ?><?php endif; ?>
      <form class="auth-v2__form" method="post" action="/register"<?= $error !== null ? ' aria-describedby="register-error"' : '' ?>>
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">
        <?php if (is_array($turnstile ?? null) && isset($turnstile['site_key'])): ?><div class="cf-turnstile" data-sitekey="<?= htmlspecialchars((string) $turnstile['site_key'], ENT_QUOTES, 'UTF-8') ?>"></div><script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script><?php endif; ?>
        <label for="register-username">Minecraft kullanıcı adın</label>
        <div class="auth-v2__input-field"><span class="auth-v2__field-icon"><?= $this->render('components.ui.icon',['name'=>'gamepad']) ?></span><input id="register-username" name="username" minlength="3" maxlength="16" pattern="[A-Za-z0-9_]+" autocomplete="username" aria-describedby="username-help" value="<?= htmlspecialchars((string)($values['username']??''),ENT_QUOTES,'UTF-8') ?>" placeholder="Oyundaki adın (ör. SteveTR)" required></div>
        <small id="username-help" class="muted">Bu ad giriş kullanıcı adın ve Minecraft teslimat hesabın olur. 3–16 karakter; harf, rakam ve alt çizgi.</small>
        <label for="register-email">E-posta</label>
        <div class="auth-v2__input-field"><span class="auth-v2__field-icon"><?= $this->render('components.ui.icon',['name'=>'mail']) ?></span><input id="register-email" type="email" name="email" autocomplete="email" value="<?= htmlspecialchars((string)($values['email']??''),ENT_QUOTES,'UTF-8') ?>" placeholder="ornek@eposta.com" required></div>
        <label for="register-password">Parola</label>
        <div class="auth-v2__password-field"><span class="auth-v2__field-icon"><?= $this->render('components.ui.icon',['name'=>'lock']) ?></span><input id="register-password" type="password" name="password" minlength="12" autocomplete="new-password" aria-describedby="password-help" placeholder="En az 12 karakter" required><button class="auth-v2__password-toggle" type="button" data-password-toggle aria-controls="register-password" aria-label="Parolayı göster" aria-pressed="false"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path class="auth-v2__eye-open" d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"></path><circle class="auth-v2__eye-open" cx="12" cy="12" r="3"></circle><path class="auth-v2__eye-closed" d="m3 3 18 18M10.6 5.1A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a16 16 0 0 1-3.1 4.2M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7c1 0 2-.2 2.9-.5"></path></svg></button></div>
        <small id="password-help" class="muted">En az 12 karakter; en az bir harf ve bir rakam kullan.</small>
        <label class="inline auth-v2__check"><input type="checkbox" name="terms" value="1" required> <span><a href="/sayfa/kullanim-kosullari"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra3.t109d2a4ad5b6', 'Kullanım koşullarını'), ENT_QUOTES, 'UTF-8') ?></a> ve <a href="/sayfa/gizlilik"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra2.t1c41454d6fd9', 'Gizlilik politikasını'), ENT_QUOTES, 'UTF-8') ?></a> kabul ediyorum.</span></label>
        <button class="btn btn-primary auth-v2__submit" type="submit">Hesap Oluştur <?= $this->render('components.ui.icon',['name'=>'arrow-right']) ?></button>
      </form>
      <p class="auth-v2__switch">Zaten hesabın var mı? <a href="/login"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra2.tb872b116e8f6', 'Giriş yap'), ENT_QUOTES, 'UTF-8') ?></a></p>
    </div>
  </div>
</section>
