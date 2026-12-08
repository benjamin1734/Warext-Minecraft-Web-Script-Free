<?php
$avatarFallback = '/assets/illustrations/minecraft-avatar-default.svg';

$displayName = trim((string) ($user['display_name'] ?? '')) ?: (string) ($user['username'] ?? 'Oyuncu');
$username = (string) ($user['username'] ?? '');
$minecraftUsername = trim((string) ($user['minecraft_username'] ?? ''));
$avatarUrl = trim((string) ($user['avatar_url'] ?? ''));
$avatarUrl = (str_starts_with($avatarUrl, '/') && !str_starts_with($avatarUrl, '//')) || preg_match('#^https://#i', $avatarUrl) === 1 ? $avatarUrl : '';
$avatarUrl = $avatarUrl !== '' ? $avatarUrl : $avatarFallback;
$skinUsername = preg_match('/^[A-Za-z0-9_]{3,16}$/', $minecraftUsername) === 1 ? $minecraftUsername : '';
if ($skinUsername !== '') {
    $avatarUrl = 'https://mc-heads.net/avatar/' . rawurlencode($skinUsername) . '/256';
}
$roles = array_values(array_filter(explode('||', (string) ($user['role_names'] ?? '')), static fn(string $value): bool => trim($value) !== ''));
$summary = is_array($profileSummary ?? null) ? $profileSummary : [];
$walletAmount = (string) ($shellWallet['formatted'] ?? '0,00 TRY');
$settingsOpen = !empty($settingsOpen) || $error !== null || $message !== null;
$discordAccount = is_array($discordAccount ?? null) ? $discordAccount : null;
$discordConfigured = !empty($discordConfigured);
$discordNotice = trim((string) ($discordNotice ?? ''));
$discordNoticeKind = in_array(($discordNoticeKind ?? 'info'), ['success', 'info'], true) ? (string) ($discordNoticeKind ?? 'info') : 'info';
$googleAccount = is_array($googleAccount ?? null) ? $googleAccount : null;
$googleConfigured = !empty($googleConfigured);
$googleNotice = trim((string) ($googleNotice ?? ''));
$githubAccount = is_array($githubAccount ?? null) ? $githubAccount : null;
$githubConfigured = !empty($githubConfigured);
$githubNotice = trim((string) ($githubNotice ?? ''));
?>
<section class="content-shell profile-v4">
  <div class="container profile-v4__shell">
    <header class="profile-v4__heading">
      <div><h1>Profilim</h1><p>Hesap bilgilerini görüntüle ve ayarlarını yönet.</p></div>
      <a class="btn" href="/oyuncu/<?= rawurlencode($username) ?>">Profili Görüntüle <?= $this->render('components.ui.icon', ['name' => 'arrow-right']) ?></a>
    </header>

    <?php if ($error !== null): ?><?= $this->render('components.ui.feedback', ['kind'=>'alert','variant'=>'danger','title'=>'Profil güncellenemedi','message'=>(string)$error]) ?><?php endif; ?>
    <?php if ($message !== null): ?><?= $this->render('components.ui.feedback', ['kind'=>'alert','variant'=>'success','title'=>'Profil güncellendi','message'=>(string)$message]) ?><?php endif; ?>
    <?php if (!empty($discordNotice)): ?><?= $this->render('components.ui.feedback', ['kind'=>'alert','variant'=>(string)($discordNoticeKind??'info'),'title'=>'Discord bağlantısı','message'=>(string)$discordNotice]) ?><?php endif; ?>

    <div class="profile-v4__dashboard">
    <section class="profile-v4__identity" id="profile-overview" aria-label="Profil özeti">
      <img class="profile-v4__avatar" src="<?= htmlspecialchars($avatarUrl, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?> avatarı" width="88" height="88" loading="lazy" decoding="async" data-avatar-fallback="<?= htmlspecialchars($avatarFallback, ENT_QUOTES, 'UTF-8') ?>"<?= $skinUsername !== '' ? ' data-skin-fallback="' . htmlspecialchars('https://minotar.net/helm/' . rawurlencode($skinUsername) . '/256.png', ENT_QUOTES, 'UTF-8') . '"' : '' ?> onerror="if(this.dataset.skinFallback){this.src=this.dataset.skinFallback;this.dataset.skinFallback='';}else{this.onerror=null;this.src=this.dataset.avatarFallback;}">
      <div class="profile-v4__identity-copy">
        <div class="profile-v4__name-row"><h2><?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?></h2><?php if ($roles !== []): ?><span class="profile-v4__member-badge"><?= htmlspecialchars(trim($roles[0]), ENT_QUOTES, 'UTF-8') ?></span><?php else: ?><span class="profile-v4__member-badge">Üye</span><?php endif; ?></div>
        <p>@<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?></p>
        <span>Topluluğumuzun bir parçası</span>
      </div>
      <?php if (!empty($user['created_at'])): ?><div class="profile-v4__since"><small>ÜYELİK TARİHİ</small><strong><?= htmlspecialchars($this->formatDateTime($user['created_at'], true), ENT_QUOTES, 'UTF-8') ?></strong></div><?php endif; ?>
    </section>

    <div class="profile-v4__stats" aria-label="Hesap özeti">
      <a href="/siparisler"><strong><?= (int) ($summary['orders'] ?? 0) ?></strong><small>Sipariş</small></a>
      <a href="/envanter"><strong><?= (int) ($summary['inventory_available'] ?? 0) ?></strong><small>Envanter öğesi</small></a>
      <a href="#profile-panel-roles"><strong><?= count($roles) ?></strong><small>Rol</small></a>
    </div>
    </div>

    <div class="profile-v4__grid">
      <article class="profile-v4__card profile-v4__account">
        <header><div><div class="eyebrow">HESAP BİLGİLERİ</div><h2>Hesap Bilgileri</h2></div><a class="btn btn-small" href="/profile?settings=1#profile-panel-settings">Düzenle</a></header>
        <dl>
          <div><dt>E-posta adresi</dt><dd><?= htmlspecialchars((string) ($user['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd></div>
          <div><dt>Kullanıcı adı</dt><dd><?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?></dd></div>
          <div><dt>Hesap durumu</dt><dd><span class="profile-v3__account-state" data-state="<?= htmlspecialchars((string) ($user['status'] ?? 'unknown'), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) (($user['status'] ?? '') === 'active' ? 'Etkin' : 'Kontrol ediliyor'), ENT_QUOTES, 'UTF-8') ?></span></dd></div>
        </dl>
        <?php if (trim((string) ($user['bio'] ?? '')) !== ''): ?><p class="profile-v4__bio"><?= nl2br(htmlspecialchars((string) $user['bio'], ENT_QUOTES, 'UTF-8')) ?></p><?php endif; ?>
      </article>

      <article class="profile-v4__card profile-v4__minecraft" id="profile-panel-minecraft">
        <header><div><div class="eyebrow">MINECRAFT KİMLİĞİM</div><h2>Minecraft Hesabım</h2></div><?php if (trim((string) ($user['minecraft_username'] ?? '')) !== ''): ?><span class="profile-v4__minecraft-state" data-linked="true"><?= $this->render('components.ui.icon', ['name' => 'check']) ?> Kullanıcı adı kayıtlı</span><?php else: ?><span class="profile-v4__minecraft-state" data-linked="false"><?= $this->render('components.ui.icon', ['name' => 'info']) ?> Bağlantı gerekli</span><?php endif; ?></header>
        <div class="profile-v4__mc-row"><img src="<?= htmlspecialchars($avatarUrl, ENT_QUOTES, 'UTF-8') ?>" alt="" width="48" height="48" loading="lazy" decoding="async" data-avatar-fallback="<?= htmlspecialchars($avatarFallback, ENT_QUOTES, 'UTF-8') ?>"<?= $skinUsername !== '' ? ' data-skin-fallback="' . htmlspecialchars('https://minotar.net/helm/' . rawurlencode($skinUsername) . '/48.png', ENT_QUOTES, 'UTF-8') . '"' : '' ?> onerror="if(this.dataset.skinFallback){this.src=this.dataset.skinFallback;this.dataset.skinFallback='';}else{this.onerror=null;this.src=this.dataset.avatarFallback;}"><div><small>Minecraft kullanıcı adı</small><strong><?= htmlspecialchars((string) (($user['minecraft_username'] ?? '') ?: 'Henüz eklenmedi'), ENT_QUOTES, 'UTF-8') ?></strong></div></div>
        <?php if (trim((string) ($user['minecraft_username'] ?? '')) !== ''): ?><p>Bu kullanıcı adı mağaza siparişlerindeki oyun içi teslimatlarda kullanılır. Sipariş vermeden önce doğru hesabı kullandığını kontrol et.</p><?php else: ?><p>Mağaza siparişlerinin doğru oyuncuya teslim edilmesi için Minecraft kullanıcı adını ekle.</p><?php endif; ?>
        <a class="btn" href="#profile-minecraft">Minecraft adını düzenle <?= $this->render('components.ui.icon', ['name' => 'arrow-right']) ?></a>
      </article>

      <article class="profile-v4__card profile-v4__roles" id="profile-panel-roles"><header><div><div class="eyebrow">TOPLULUK</div><h2>Topluluk rollerim</h2></div><a </a></header><?php if ($roles !== []): ?><div class="profile-v4__role-list"><?php foreach ($roles as $role): ?><span><?= htmlspecialchars(trim($role), ENT_QUOTES, 'UTF-8') ?></span><?php endforeach; ?></div><?php else: ?><p>Henüz bir topluluk rolün yok. Sana bir rol atandığında burada görünür.</p><?php endif; ?></article>

      <article class="profile-v4__card profile-v4__security" id="profile-panel-security">
        <header><div><div class="eyebrow">HESAP KORUMASI</div><h2>Güvenlik</h2></div><span class="profile-v4__security-state"><?= $this->render('components.ui.icon', ['name' => 'shield']) ?> Hesap durumu: <?= htmlspecialchars((string) (($user['status'] ?? '') === 'active' ? 'Etkin' : 'Kontrol ediliyor'), ENT_QUOTES, 'UTF-8') ?></span></header>
        <p>Parolanı düzenli aralıklarla yenile, oturumlarını gözden geçir ve hesabına ait e-posta adresini güncel tut.</p>
        <a class="btn" href="/profile/tfa">İki aşamalı doğrulama ayarları <?= $this->render('components.ui.icon', ['name' => 'arrow-right']) ?></a>
        <a class="btn" href="/profile/sessions">Kalıcı oturumlarımı yönet <?= $this->render('components.ui.icon', ['name' => 'arrow-right']) ?></a>
        <a class="btn" href="/password/forgot">Parola sıfırlama bağlantısı al <?= $this->render('components.ui.icon', ['name' => 'arrow-right']) ?></a>
      </article>

      

      <details class="profile-v4__card profile-v4__settings" id="profile-panel-settings"<?= ($settingsOpen || $discordNotice !== '' || $googleNotice !== '' || $githubNotice !== '') ? ' open' : '' ?>>
        <summary class="profile-v4__settings-summary">
          <span class="profile-v4__settings-summary-copy"><span class="eyebrow">HESAP TERCİHLERİ</span><strong>Profil ayarları</strong></span>
          <span class="profile-v4__settings-summary-action">Düzenle <?= $this->render('components.ui.icon', ['name' => 'chevron-down']) ?></span>
        </summary>
        <div class="profile-v4__settings-content">
          <form class="profile-v2__form" method="post" action="/profile">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">
            <label for="profile-display-name">Görünen ad</label><input id="profile-display-name" name="display_name" maxlength="80" value="<?= htmlspecialchars((string) ($user['display_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            <label for="profile-bio">Hakkımda</label><textarea id="profile-bio" name="bio" maxlength="500" rows="4"><?= htmlspecialchars((string) ($user['bio'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
            <label for="profile-minecraft">Minecraft kullanıcı adı</label><input id="profile-minecraft" name="minecraft_username" maxlength="16" value="<?= htmlspecialchars((string) ($user['username'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" readonly><small>Bu ad giriş kullanıcı adınla aynıdır ve oyun içi teslimatlarda kullanılır.</small>
            <label class="inline"><input type="checkbox" name="profile_public" value="1" <?= (int) ($user['profile_public'] ?? 1) === 1 ? 'checked' : '' ?>> Profil herkese açık</label>
            <div class="actions"><button class="btn btn-primary" type="submit">Profili Kaydet</button></div>
          </form>
          <section class="profile-v4__connections" id="profile-cookie-preferences" aria-label="Çerez tercihleri">
            <header><div><div class="eyebrow">GİZLİLİK</div><h2>Çerez tercihleri</h2></div></header>
            <div class="profile-v4__connection-list"><div class="profile-v4__connection"><span class="profile-v4__connection-mark" aria-hidden="true"><?= $this->render('components.ui.icon', ['name' => 'shield']) ?></span><div class="profile-v4__connection-copy"><strong>Çerez kullanımını yönet</strong><small data-cookie-summary>Tercihlerin yükleniyor…</small></div><button class="btn" type="button" data-cookie-open>Tercihleri düzenle</button></div></div>
          </section>
          <section class="profile-v4__connections" id="profile-connected-accounts">
            <header><div><div class="eyebrow">SOSYAL HESAP</div><h2>Bağlı hesaplar</h2></div><span class="profile-v4__connections-count"><?= (int) ($discordAccount !== null) + (int) ($googleAccount !== null) + (int) ($githubAccount !== null) ?> / 3 bağlı</span></header>
            <div class="profile-v4__connection-list">
              <section class="profile-v4__connection" id="profile-discord" aria-label="Discord hesabı">
                <span class="profile-v4__connection-mark" aria-hidden="true">D</span>
                <div class="profile-v4__connection-copy"><strong>Discord</strong><small><?php if ($discordAccount !== null): ?><?= htmlspecialchars((string) ($discordAccount['discord_username'] ?? ''), ENT_QUOTES, 'UTF-8') ?> hesabı bağlı<?php elseif ($discordConfigured): ?>Güvenli bağlantıyla hesabını eşleştir<?php else: ?>Bağlantı şu anda kullanılamıyor<?php endif; ?></small></div>
                <?php if ($discordAccount !== null): ?><form method="post" action="/integrations/discord/unlink"><input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>"><button class="btn" type="submit">Bağlantıyı kaldır</button></form><?php elseif ($discordConfigured): ?><a class="btn btn-primary" href="/integrations/discord/start">Hesabı bağla</a><?php else: ?><span class="profile-v4__connection-state" data-available="false">Kullanılamıyor</span><?php endif; ?>
              </section>
              <section class="profile-v4__connection" id="profile-google" aria-label="Google hesabı">
                <span class="profile-v4__connection-mark profile-v4__connection-mark--google" aria-hidden="true">G</span>
                <div class="profile-v4__connection-copy"><strong>Google</strong><small><?php if ($googleAccount !== null): ?><?= htmlspecialchars((string) ($googleAccount['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?> hesabı bağlı<?php elseif ($googleConfigured): ?>Güvenli bağlantıyla hesabını eşleştir<?php else: ?>Bağlantı şu anda kullanılamıyor<?php endif; ?></small></div>
                <?php if ($googleAccount !== null): ?><form method="post" action="/integrations/google/unlink"><input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf, ENT_QUOTES, 'UTF-8') ?>"><button class="btn" type="submit">Bağlantıyı kaldır</button></form><?php elseif ($googleConfigured): ?><a class="btn btn-primary" href="/auth/google/start">Hesabı bağla</a><?php else: ?><span class="profile-v4__connection-state" data-available="false">Kullanılamıyor</span><?php endif; ?>
              </section>
              <section class="profile-v4__connection" id="profile-github" aria-label="GitHub hesabı">
                <span class="profile-v4__connection-mark" aria-hidden="true">GH</span>
                <div class="profile-v4__connection-copy"><strong>GitHub</strong><small><?php if ($githubAccount !== null): ?><?= htmlspecialchars((string) (($githubAccount['display_name'] ?? '') ?: ($githubAccount['email'] ?? '')), ENT_QUOTES, 'UTF-8') ?> hesabı bağlı<?php elseif ($githubConfigured): ?>Doğrulanmış e-postalı GitHub hesabını bağla<?php else: ?>Bağlantı şu anda kullanılamıyor<?php endif; ?></small></div>
                <?php if ($githubAccount !== null): ?><form method="post" action="/integrations/github/unlink"><input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf, ENT_QUOTES, 'UTF-8') ?>"><button class="btn" type="submit">Bağlantıyı kaldır</button></form><?php elseif ($githubConfigured): ?><a class="btn btn-primary" href="/auth/github/start">Hesabı bağla</a><?php else: ?><span class="profile-v4__connection-state" data-available="false">Kullanılamıyor</span><?php endif; ?>
              </section>
            </div>
            <?php if ($discordNotice !== ''): ?><p class="profile-v4__connection-notice" role="status" data-kind="<?= htmlspecialchars($discordNoticeKind, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($discordNotice, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
            <?php if (!empty($googleNotice)): ?><p class="profile-v4__connection-notice" role="status"><?= htmlspecialchars((string)$googleNotice, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
            <?php if (!empty($githubNotice)): ?><p class="profile-v4__connection-notice" role="status"><?= htmlspecialchars((string)$githubNotice, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
          </section>
        </div>
      </details>
    </div>
  </div>
</section>


