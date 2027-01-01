<?php
$sessions = is_array($rememberedSessions ?? null) ? $rememberedSessions : [];
$maskIp = static function (mixed $value): string {
    $ip = is_string($value) ? trim($value) : '';
    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        $parts = explode('.', $ip);
        $parts[3] = '•';
        return implode('.', $parts);
    }
    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
        return implode(':', array_slice(explode(':', $ip), 0, 4)) . ':…';
    }
    return 'Bilinmiyor';
};
?>
<section class="account-sessions ui-container" aria-labelledby="account-sessions-title">
  <header class="account-sessions__hero">
    <div><p class="eyebrow"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra3.tb674097f5036', 'HESAP GÜVENLİĞİ'), ENT_QUOTES, 'UTF-8') ?></p><h1 id="account-sessions-title"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra3.t095cb87c61e2', 'Kalıcı oturumlarım'), ENT_QUOTES, 'UTF-8') ?></h1><p>“Beni Hatırla” seçeneğiyle bu hesaba açık tutulan tarayıcı erişimlerini yönet.</p></div>
    <a class="btn" href="/profile"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra4.t423d398505e9', 'Profile dön'), ENT_QUOTES, 'UTF-8') ?></a>
  </header>
  <?php if (($sessionNotice ?? '') !== ''): ?><p class="account-sessions__notice" role="status"><?= htmlspecialchars((string) $sessionNotice, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
  <div class="account-sessions__toolbar"><p><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra3.t76bc74e91e7a', 'Listede yalnızca kalıcı oturumlar görünür. Normal giriş oturumları bu listede tutulmaz.'), ENT_QUOTES, 'UTF-8') ?></p><?php if ($sessions !== []): ?><form method="post" action="/profile/sessions/revoke-all"><input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) ($csrf ?? ''), ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-danger" type="submit" data-confirm="Bu cihaz dahil tüm Beni Hatırla erişimleri kapatılacak. Devam edilsin mi?"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra5.t8859ab2593eb', 'Tümünü kapat'), ENT_QUOTES, 'UTF-8') ?></button></form><?php endif; ?></div>
  <?php if ($sessions === []): ?>
    <div class="account-sessions__empty"><span aria-hidden="true">◷</span><h2><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra2.t276da5b02949', 'Etkin kalıcı oturum yok'), ENT_QUOTES, 'UTF-8') ?></h2><p>Giriş ekranında “Beni Hatırla” seçeneğiyle giriş yaptığında cihaz burada görünür.</p></div>
  <?php else: ?>
    <div class="account-sessions__list">
      <?php foreach ($sessions as $session): ?>
        <article class="account-sessions__item">
          <div class="account-sessions__device"><span class="account-sessions__icon" aria-hidden="true">⌘</span><div><h2><?= !empty($session['is_current']) ? 'Bu tarayıcı' : 'Hatırlanan tarayıcı' ?><?php if (!empty($session['is_current'])): ?><span><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra1.t75c27d359c37', 'Bu cihaz'), ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?></h2><p>IP: <?= htmlspecialchars($maskIp($session['ip_address'] ?? null), ENT_QUOTES, 'UTF-8') ?></p></div></div>
          <dl><div><dt>Son kullanım</dt><dd><?= htmlspecialchars((string) (($session['last_used_at'] ?? '') ?: 'Henüz kullanılmadı'), ENT_QUOTES, 'UTF-8') ?></dd></div><div><dt>Oluşturulma</dt><dd><?= htmlspecialchars((string) ($session['created_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd></div><div><dt>Bitiş</dt><dd><?= htmlspecialchars((string) ($session['expires_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd></div></dl>
          <form method="post" action="/profile/sessions/revoke"><input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) ($csrf ?? ''), ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="session_id" value="<?= (int) ($session['id'] ?? 0) ?>"><button class="btn btn-small" type="submit"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra1.t2c5297ac7b4a', 'Bu oturumu kapat'), ENT_QUOTES, 'UTF-8') ?></button></form>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
