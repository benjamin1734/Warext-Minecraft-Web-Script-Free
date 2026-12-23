<?php $codes = is_array($recoveryCodes ?? null) ? $recoveryCodes : []; ?>
<section class="content-shell account-tfa ui-container" aria-labelledby="tfa-recovery-title">
  <header class="account-tfa__hero"><div><p class="eyebrow">KURULUM TAMAMLANDI</p><h1 id="tfa-recovery-title">Kurtarma kodlarını sakla</h1><p>Her kod yalnızca bir kez kullanılabilir. Bu ekranı kapattıktan sonra kodlar tekrar gösterilmez.</p></div></header>
  <article class="account-tfa__card account-tfa__recovery"><div class="account-tfa__codes"><?php foreach ($codes as $code): ?><code><?= htmlspecialchars((string) $code, ENT_QUOTES, 'UTF-8') ?></code><?php endforeach; ?></div><p>Kodları parola yöneticisine veya güvenli bir çevrimdışı yere kaydet. Telefonuna erişemezsen bu kodlardan biriyle giriş yapabilirsin.</p><a class="btn btn-primary" href="/profile/tfa">Güvenlik ayarlarına dön</a></article>
</section>
