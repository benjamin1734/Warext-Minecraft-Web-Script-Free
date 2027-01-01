<?php
$manifest = is_array($theme['manifest'] ?? null) ? $theme['manifest'] : [];
$authUi = is_array($manifest['auth'] ?? null) ? $manifest['auth'] : [];
$isDefaultTheme = (string) ($theme['key'] ?? '') === 'default';
$layout = $isDefaultTheme ? 'split' : (in_array(($authUi['layout'] ?? null), ['centered','split'], true) ? (string) $authUi['layout'] : 'centered');
$visual = $isDefaultTheme ? 'network' : (in_array(($authUi['visual'] ?? null), ['minimal','network','artwork'], true) ? (string) $authUi['visual'] : 'minimal');
$showBrand = $isDefaultTheme || ($authUi['show_brand_panel'] ?? false) === true;
$socialProviders = is_array($socialProviders ?? null) ? array_values(array_intersect(['discord', 'google', 'github'], $socialProviders)) : [];
$socialError = is_string($socialError ?? null) ? $socialError : null;
?>
<section class="content-shell auth-v2 auth-v3" data-auth-layout="<?= htmlspecialchars($layout, ENT_QUOTES, 'UTF-8') ?>" data-auth-visual="<?= htmlspecialchars($visual, ENT_QUOTES, 'UTF-8') ?>">
  <div class="container auth-v2__shell">
    <?php if ($showBrand): ?>
      <aside class="auth-v2__brand" aria-label="Sunucu bilgileri">
        <span class="auth-v2__brand-art" aria-hidden="true"><img src="<?= htmlspecialchars((string) (($manifest['site_images']['auth_brand'] ?? null) ?: '/assets/illustrations/news-season.webp'), ENT_QUOTES, 'UTF-8') ?>" alt="" decoding="async"></span>
        <span class="auth-v2__brand-mark" aria-hidden="true">W</span>
        <div class="eyebrow"><?= htmlspecialchars((string) ($brandShort ?? 'WAREXT'), ENT_QUOTES, 'UTF-8') ?></div>
        <h2><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra2.t5fe1ebbe4b7a', 'Daha büyük bir oyun topluluğu.'), ENT_QUOTES, 'UTF-8') ?></h2>
        <p><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra4.tad7af3796c2a', 'Minecraft tutkusunu paylaşan binlerce oyuncuyla bir araya gel.'), ENT_QUOTES, 'UTF-8') ?></p>
        <ul class="auth-v2__trust-points" aria-label="Warext üyelik avantajları">
          <li><?= $this->render('components.ui.icon',['name'=>'users']) ?><span><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra1.td19f9908289d', 'Aktif topluluk'), ENT_QUOTES, 'UTF-8') ?></span></li>
          <li><?= $this->render('components.ui.icon',['name'=>'shield']) ?><span><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra2.te505d59ed0f4', 'Güvenli ortam'), ENT_QUOTES, 'UTF-8') ?></span></li>
          <li><?= $this->render('components.ui.icon',['name'=>'heart']) ?><span><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra3.t7d5b16a7e43b', 'Kalıcı dostluklar'), ENT_QUOTES, 'UTF-8') ?></span></li>
        </ul>
      </aside>
    <?php endif; ?>
    <div class="auth-v2__panel">
      <header class="auth-v2__head"><div class="eyebrow">Hoş geldin</div><h1><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra3.tb761ba6ec8ed', 'Hesabına giriş yap'), ENT_QUOTES, 'UTF-8') ?></h1><p><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra5.tbcfeb13627e4', 'Warext topluluğuna kaldığın yerden devam et.'), ENT_QUOTES, 'UTF-8') ?></p></header>
      <?php if ($error !== null): ?><div id="login-error"><?= $this->render('components.ui.feedback', ['kind'=>'alert','variant'=>'danger','title'=>'Giriş yapılamadı','message'=>(string)$error]) ?></div><?php endif; ?>
      <?php if ($socialError !== null): ?><div><?= $this->render('components.ui.feedback', ['kind'=>'alert','variant'=>'info','title'=>'Sosyal giriş','message'=>$socialError]) ?></div><?php endif; ?>
      <?php if (($mfaMessage ?? null) !== null): ?><div><?= $this->render('components.ui.feedback', ['kind'=>'alert','variant'=>'info','title'=>'Güvenlik doğrulaması','message'=>(string) $mfaMessage]) ?></div><?php endif; ?>
      <form class="auth-v2__form" method="post" action="/login"<?= $error !== null ? ' aria-describedby="login-error"' : '' ?>>
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">
        <?php if (is_string($returnTo ?? null) && $returnTo !== ''): ?><input type="hidden" name="return_to" value="<?= htmlspecialchars($returnTo, ENT_QUOTES, 'UTF-8') ?>"><?php endif; ?>
        <?php if (is_array($turnstile ?? null) && isset($turnstile['site_key'])): ?><div class="cf-turnstile" data-sitekey="<?= htmlspecialchars((string) $turnstile['site_key'], ENT_QUOTES, 'UTF-8') ?>"></div><script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script><?php endif; ?>
        <label for="login-identity">E-posta adresi veya kullanıcı adı</label>
        <div class="auth-v2__input-field"><span class="auth-v2__field-icon"><?= $this->render('components.ui.icon',['name'=>'mail']) ?></span><input id="login-identity" name="identity" autocomplete="username" placeholder="ornek@eposta.com" required></div>
        <div class="auth-v2__field-head"><label for="login-password"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copy.te1ac97fff826', 'Şifre'), ENT_QUOTES, 'UTF-8') ?></label></div>
        <div class="auth-v2__password-field"><span class="auth-v2__field-icon"><?= $this->render('components.ui.icon',['name'=>'lock']) ?></span><input id="login-password" type="password" name="password" autocomplete="current-password" placeholder="Şifrenizi girin" required><button class="auth-v2__password-toggle" type="button" data-password-toggle aria-controls="login-password" aria-label="Parolayı göster" aria-pressed="false"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path class="auth-v2__eye-open" d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"></path><circle class="auth-v2__eye-open" cx="12" cy="12" r="3"></circle><path class="auth-v2__eye-closed" d="m3 3 18 18M10.6 5.1A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a16 16 0 0 1-3.1 4.2M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7c1 0 2-.2 2.9-.5"></path></svg></button></div>
        <div class="auth-v2__login-options"><label class="inline auth-v2__check"><input type="checkbox" name="remember" value="1"> Beni hatırla</label><a href="/password/forgot"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copy.t1250ac70cd16', 'Şifremi unuttum?'), ENT_QUOTES, 'UTF-8') ?></a></div>
        <button class="btn btn-primary auth-v2__submit" type="submit">Giriş Yap <?= $this->render('components.ui.icon',['name'=>'arrow-right']) ?></button>
      </form>
      <?php if ($socialProviders !== []): ?>
        <div class="auth-v2__social-divider" aria-hidden="true"><span><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra6.tb4f539ac447c', 'veya'), ENT_QUOTES, 'UTF-8') ?></span></div>
        <div class="auth-v2__social-actions" aria-label="Sosyal hesapla giriş">
          <?php foreach ($socialProviders as $provider): ?>
            <a class="auth-v2__social-link" href="/auth/<?= rawurlencode($provider) ?>/start">
              <?php if ($provider === 'discord'): ?>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M19.7 5.3a18.2 18.2 0 0 0-4.5-1.4l-.6 1.2a16.7 16.7 0 0 0-5.2 0l-.6-1.2a18.2 18.2 0 0 0-4.5 1.4C1.5 9.5.7 13.6 1.1 17.7a18.5 18.5 0 0 0 5.5 2.8l1.2-1.9-1.9-.9.5-.4c3.7 1.7 7.7 1.7 11.3 0l.5.4-1.9.9 1.2 1.9a18.5 18.5 0 0 0 5.5-2.8c.5-4.8-.8-8.9-3.3-12.4ZM8.7 14.9c-1.1 0-1.9-1-1.9-2.2s.8-2.2 1.9-2.2 1.9 1 1.9 2.2-.8 2.2-1.9 2.2Zm6.6 0c-1.1 0-1.9-1-1.9-2.2s.8-2.2 1.9-2.2 1.9 1 1.9 2.2-.8 2.2-1.9 2.2Z"/></svg>
                Discord ile giriş yap
              <?php elseif ($provider === 'google'): ?>
                <svg viewBox="0 0 48 48" aria-hidden="true"><path fill="#4285F4" d="M43.6 24.5c0-1.4-.1-2.8-.4-4.1H24v7.8h11a9.4 9.4 0 0 1-4.1 6.2v5h6.7c3.9-3.6 6-8.8 6-14.9Z"/><path fill="#34A853" d="M24 44c5.5 0 10.1-1.8 13.5-4.8l-6.7-5c-1.8 1.2-4.1 2-6.8 2-5.3 0-9.8-3.6-11.4-8.4H5.7v5.2A20 20 0 0 0 24 44Z"/><path fill="#FBBC05" d="M12.6 27.8a12 12 0 0 1 0-7.6V15H5.7a20 20 0 0 0 0 18l6.9-5.2Z"/><path fill="#EA4335" d="M24 11.8c3 0 5.7 1 7.8 3.1l5.9-5.9C34.1 5.7 29.5 4 24 4A20 20 0 0 0 5.7 15l6.9 5.2c1.6-4.8 6.1-8.4 11.4-8.4Z"/></svg>
                Google ile giriş yap
              <?php else: ?>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 .8a11.2 11.2 0 0 0-3.54 21.83c.56.1.77-.24.77-.54v-2.1c-3.13.68-3.79-1.33-3.79-1.33-.51-1.3-1.25-1.65-1.25-1.65-1.02-.7.08-.69.08-.69 1.13.08 1.73 1.16 1.73 1.16 1 .1.77 2.47 3.17 1.78.1-.73.4-1.22.72-1.5-2.5-.29-5.13-1.25-5.13-5.56 0-1.23.44-2.24 1.16-3.03-.12-.29-.5-1.44.11-2.99 0 0 .95-.3 3.08 1.16a10.7 10.7 0 0 1 5.6 0c2.13-1.45 3.07-1.16 3.07-1.16.62 1.55.23 2.7.12 2.99.72.79 1.15 1.8 1.15 3.03 0 4.32-2.63 5.27-5.14 5.55.41.36.77 1.04.77 2.1v3.24c0 .3.2.65.78.54A11.2 11.2 0 0 0 12 .8Z"/></svg>
                GitHub ile giriş yap
              <?php endif; ?>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <p class="auth-v2__switch">Hesabın yok mu? <a href="/register"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra3.tb815d7892dd4', 'Kayıt ol'), ENT_QUOTES, 'UTF-8') ?></a></p>
    </div>
  </div>
</section>
