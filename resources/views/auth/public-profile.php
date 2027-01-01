<?php
$avatarFallback = (string) (($theme['manifest']['site_images']['avatar'] ?? null) ?: '/assets/illustrations/minecraft-avatar-default.svg');

$profile = is_array($publicProfile ?? null) ? $publicProfile : [];
$username = (string) ($profile['username'] ?? 'Oyuncu');
$displayName = $username;
$avatarUrl = trim((string) ($profile['avatar_url'] ?? ''));
$avatarUrl = ((str_starts_with($avatarUrl, '/') && !str_starts_with($avatarUrl, '//')) || preg_match('#^https://#i', $avatarUrl) === 1)
    ? $avatarUrl
    : $avatarFallback;
$minecraftUsername = trim((string) ($profile['username'] ?? ''));
$skinUsername = preg_match('/^[A-Za-z0-9_]{3,16}$/', $minecraftUsername) === 1
    ? $minecraftUsername
    : (preg_match('/^[A-Za-z0-9_]{3,16}$/', $username) === 1 ? $username : '');
if ($skinUsername !== '') {
    $avatarUrl = 'https://mc-heads.net/avatar/' . rawurlencode($skinUsername) . '/256';
}
$avatarSkinFallback = $skinUsername !== '' ? 'https://minotar.net/helm/' . rawurlencode($skinUsername) . '/256.png' : '';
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
      <div><div class="eyebrow">TOPLULUK ÜYESİ</div><h1><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra4.t490371d6ac7b', 'Oyuncu Profili'), ENT_QUOTES, 'UTF-8') ?></h1><p><?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?> hakkındaki herkese açık bilgiler.</p></div>
      <?php if (!empty($isProfileOwner)): ?><a class="btn" href="/profile">Profil ayarları <?= $this->render('components.ui.icon', ['name' => 'arrow-right']) ?></a><?php else: ?><a class="btn" href="/">Ana sayfaya dön <?= $this->render('components.ui.icon', ['name' => 'arrow-right']) ?></a><?php endif; ?>
    </header>

    <div class="nameless-profile-banner" aria-label="<?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?> profil kapağı">
      <?php if ($bannerUrl !== ''): ?><img src="<?= htmlspecialchars($bannerUrl, ENT_QUOTES, 'UTF-8') ?>" alt="" width="1600" height="420" fetchpriority="high" decoding="async"><?php endif; ?>
    </div>
    <section class="profile-v4__identity" aria-label="Oyuncu kimliği">
      <img class="profile-v4__avatar" src="<?= htmlspecialchars($avatarUrl, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?> avatarı" width="88" height="88" decoding="async" data-avatar-fallback="<?= htmlspecialchars($avatarFallback, ENT_QUOTES, 'UTF-8') ?>"<?= $avatarSkinFallback !== '' ? ' data-skin-fallback="' . htmlspecialchars($avatarSkinFallback, ENT_QUOTES, 'UTF-8') . '"' : '' ?> onerror="if(this.dataset.skinFallback){this.src=this.dataset.skinFallback;this.dataset.skinFallback='';}else{this.onerror=null;this.src=this.dataset.avatarFallback;}">
      <div class="profile-v4__identity-copy"><div class="profile-v4__name-row"><h2><?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?></h2><span class="profile-v4__member-badge"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra6.t87a76d3a2f52', 'Üye'), ENT_QUOTES, 'UTF-8') ?></span></div><p>@<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?></p><span><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra5.t8ea394a15dd4', 'Warext Minecraft topluluğu üyesi'), ENT_QUOTES, 'UTF-8') ?></span><?php if ($roles !== []): ?><div class="nameless-profile-roles" aria-label="Topluluk rolleri"><?php foreach ($roles as $role): ?><span><?= htmlspecialchars(trim($role), ENT_QUOTES, 'UTF-8') ?></span><?php endforeach; ?></div><?php endif; ?></div>
      <?php if (!empty($profile['created_at'])): ?><div class="profile-v4__since"><small>ÜYELİK TARİHİ</small><strong><?= htmlspecialchars($this->formatDateTime($profile['created_at'], true), ENT_QUOTES, 'UTF-8') ?></strong></div><?php endif; ?>
    </section>

    <div class="profile-v4__grid">
      <article class="profile-v4__card profile-v4__account">
        <header><div><div class="eyebrow">HAKKIMDA</div><h2><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra4.te43e00abc1b2', 'Oyuncu bilgileri'), ENT_QUOTES, 'UTF-8') ?></h2></div></header>
        <?php if ($bio !== ''): ?><p class="profile-v4__bio"><?= nl2br(htmlspecialchars($bio, ENT_QUOTES, 'UTF-8')) ?></p><?php else: ?><p><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra1.tf2db4da1853b', 'Bu oyuncu henüz kendisi hakkında bilgi eklememiş.'), ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
      </article><article class="profile-v4__card profile-v4__roles" id="profile-panel-roles"><header><div><div class="eyebrow"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra5.t1c1e05251805', 'TOPLULUK'), ENT_QUOTES, 'UTF-8') ?></div><h2><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra5.t0555c261590f', 'Topluluk rozetleri'), ENT_QUOTES, 'UTF-8') ?></h2></div></header><?php if ($roles !== []): ?><div class="profile-v4__role-list"><?php foreach ($roles as $role): ?><span><?= htmlspecialchars(trim($role), ENT_QUOTES, 'UTF-8') ?></span><?php endforeach; ?></div><?php else: ?><p><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra3.t364efc9d30e8', 'Henüz görüntülenecek bir topluluk rozeti yok.'), ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?></article>

      
    </div>
  </div>
</section>

