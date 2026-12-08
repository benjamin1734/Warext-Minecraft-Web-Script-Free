<?php
$avatarFallback = (string) (($theme['manifest']['site_images']['avatar'] ?? null) ?: '/assets/illustrations/minecraft-avatar-default.svg');

$profile = is_array($publicProfile ?? null) ? $publicProfile : [];
$username = (string) ($profile['username'] ?? 'Oyuncu');
$displayName = trim((string) ($profile['display_name'] ?? '')) ?: $username;
$avatarUrl = trim((string) ($profile['avatar_url'] ?? ''));
$avatarUrl = ((str_starts_with($avatarUrl, '/') && !str_starts_with($avatarUrl, '//')) || preg_match('#^https://#i', $avatarUrl) === 1)
    ? $avatarUrl
    : $avatarFallback;
$minecraftUsername = trim((string) ($profile['minecraft_username'] ?? ''));
$skinUsername = preg_match('/^[A-Za-z0-9_]{3,16}$/', $minecraftUsername) === 1
    ? $minecraftUsername
    : (preg_match('/^[A-Za-z0-9_]{3,16}$/', $username) === 1 ? $username : '');
if ($skinUsername !== '') {
    $avatarUrl = 'https://mc-heads.net/avatar/' . rawurlencode($skinUsername) . '/256';
}
$roles = array_values(array_filter(explode('||', (string) ($profile['role_names'] ?? '')), static fn(string $role): bool => trim($role) !== ''));
$bio = trim((string) ($profile['bio'] ?? ''));
$bannerUrl = trim((string) ($profile['banner_url'] ?? ''));
$bannerUrl = ((str_starts_with($bannerUrl, '/') && !str_starts_with($bannerUrl, '//')) || preg_match('#^https://#i', $bannerUrl) === 1)
    ? $bannerUrl
    : '';
?>
<section class="content-shell profile-v4 public-profile-v1">
  <div class="container profile-v4__shell">
    <header class="profile-v4__heading">
      <div><div class="eyebrow">TOPLULUK ÜYESİ</div><h1>Oyuncu Profili</h1><p><?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?> hakkındaki herkese açık bilgiler.</p></div>
      <?php if (!empty($isProfileOwner)): ?><a class="btn" href="/profile">Profil ayarları <?= $this->render('components.ui.icon', ['name' => 'arrow-right']) ?></a><?php else: ?><a class="btn" href="/">Ana sayfaya dön <?= $this->render('components.ui.icon', ['name' => 'arrow-right']) ?></a><?php endif; ?>
    </header>

    <div class="nameless-profile-banner" aria-label="<?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?> profil kapağı">
      <?php if ($bannerUrl !== ''): ?><img src="<?= htmlspecialchars($bannerUrl, ENT_QUOTES, 'UTF-8') ?>" alt="" width="1600" height="420" fetchpriority="high" decoding="async"><?php endif; ?>
    </div>
    <section class="profile-v4__identity" aria-label="Oyuncu kimliği">
      <img class="profile-v4__avatar" src="<?= htmlspecialchars($avatarUrl, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?> avatarı" width="88" height="88" decoding="async">
      <div class="profile-v4__identity-copy"><div class="profile-v4__name-row"><h2><?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?></h2><span class="profile-v4__member-badge">Üye</span></div><p>@<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?></p><span>Warext Minecraft topluluğu üyesi</span><?php if ($roles !== []): ?><div class="nameless-profile-roles" aria-label="Topluluk rolleri"><?php foreach ($roles as $role): ?><span><?= htmlspecialchars(trim($role), ENT_QUOTES, 'UTF-8') ?></span><?php endforeach; ?></div><?php endif; ?></div>
      <?php if (!empty($profile['created_at'])): ?><div class="profile-v4__since"><small>ÜYELİK TARİHİ</small><strong><?= htmlspecialchars($this->formatDateTime($profile['created_at'], true), ENT_QUOTES, 'UTF-8') ?></strong></div><?php endif; ?>
    </section>

    <div class="profile-v4__grid">
      <article class="profile-v4__card profile-v4__account">
        <header><div><div class="eyebrow">HAKKIMDA</div><h2>Oyuncu bilgileri</h2></div></header>
        <?php if ($bio !== ''): ?><p class="profile-v4__bio"><?= nl2br(htmlspecialchars($bio, ENT_QUOTES, 'UTF-8')) ?></p><?php else: ?><p>Bu oyuncu henüz kendisi hakkında bilgi eklememiş.</p><?php endif; ?>
      </article>

      <article class="profile-v4__card profile-v4__minecraft">
        <header><div><div class="eyebrow">MINECRAFT KİMLİĞİ</div><h2>Oyuncu hesabı</h2></div><span class="profile-v4__minecraft-state" data-linked="<?= $minecraftUsername !== '' ? 'true' : 'false' ?>"><?= $minecraftUsername !== '' ? $this->render('components.ui.icon', ['name' => 'check']) . ' Bağlı' : 'Belirtilmemiş' ?></span></header>
        <?php if ($minecraftUsername !== ''): ?><div class="profile-v4__mc-row"><img src="<?= htmlspecialchars($avatarUrl, ENT_QUOTES, 'UTF-8') ?>" alt="" width="48" height="48" loading="lazy" decoding="async"><div><small>Minecraft kullanıcı adı</small><strong><?= htmlspecialchars($minecraftUsername, ENT_QUOTES, 'UTF-8') ?></strong></div></div><?php else: ?><p>Bu oyuncu Minecraft kullanıcı adını herkese açık profilinde paylaşmamış.</p><?php endif; ?>
      </article>

      <article class="profile-v4__card profile-v4__roles" id="profile-panel-roles"><header><div><div class="eyebrow">TOPLULUK</div><h2>Topluluk rozetleri</h2></div></header><?php if ($roles !== []): ?><div class="profile-v4__role-list"><?php foreach ($roles as $role): ?><span><?= htmlspecialchars(trim($role), ENT_QUOTES, 'UTF-8') ?></span><?php endforeach; ?></div><?php else: ?><p>Henüz görüntülenecek bir topluluk rozeti yok.</p><?php endif; ?></article>

      
    </div>
  </div>
</section>

