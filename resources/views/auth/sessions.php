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
    <div><p class="eyebrow">HESAP GÜVENLİĞİ</p><h1 id="account-sessions-title">Kalıcı oturumlarım</h1><p>“Beni Hatırla” seçeneğiyle bu hesaba açık tutulan tarayıcı erişimlerini yönet.</p></div>
    <a class="btn" href="/profile">Profile dön</a>
  </header>
  <?php if (($sessionNotice ?? '') !== ''): ?><p class="account-sessions__notice" role="status"><?= htmlspecialchars((string) $sessionNotice, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
  <div class="account-sessions__toolbar"><p>Listede yalnızca kalıcı oturumlar görünür. Normal giriş oturumları bu listede tutulmaz.</p><?php if ($sessions !== []): ?><form method="post" action="/profile/sessions/revoke-all"><input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) ($csrf ?? ''), ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-danger" type="submit" data-confirm="Bu cihaz dahil tüm Beni Hatırla erişimleri kapatılacak. Devam edilsin mi?">Tümünü kapat</button></form><?php endif; ?></div>
  <?php if ($sessions === []): ?>
    <div class="account-sessions__empty"><span aria-hidden="true">◷</span><h2>Etkin kalıcı oturum yok</h2><p>Giriş ekranında “Beni Hatırla” seçeneğiyle giriş yaptığında cihaz burada görünür.</p></div>
  <?php else: ?>
    <div class="account-sessions__list">
      <?php foreach ($sessions as $session): ?>
        <article class="account-sessions__item">
          <div class="account-sessions__device"><span class="account-sessions__icon" aria-hidden="true">⌘</span><div><h2><?= !empty($session['is_current']) ? 'Bu tarayıcı' : 'Hatırlanan tarayıcı' ?><?php if (!empty($session['is_current'])): ?><span>Bu cihaz</span><?php endif; ?></h2><p>IP: <?= htmlspecialchars($maskIp($session['ip_address'] ?? null), ENT_QUOTES, 'UTF-8') ?></p></div></div>
          <dl><div><dt>Son kullanım</dt><dd><?= htmlspecialchars((string) (($session['last_used_at'] ?? '') ?: 'Henüz kullanılmadı'), ENT_QUOTES, 'UTF-8') ?></dd></div><div><dt>Oluşturulma</dt><dd><?= htmlspecialchars((string) ($session['created_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd></div><div><dt>Bitiş</dt><dd><?= htmlspecialchars((string) ($session['expires_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd></div></dl>
          <form method="post" action="/profile/sessions/revoke"><input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) ($csrf ?? ''), ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="session_id" value="<?= (int) ($session['id'] ?? 0) ?>"><button class="btn btn-small" type="submit">Bu oturumu kapat</button></form>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
