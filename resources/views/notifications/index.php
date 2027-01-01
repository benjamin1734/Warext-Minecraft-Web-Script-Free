<?php
$manifest = is_array($theme['manifest'] ?? null) ? $theme['manifest'] : [];
$notificationUi = is_array($manifest['notifications'] ?? null) ? $manifest['notifications'] : [];
$layout = in_array(($notificationUi['layout'] ?? null), ['split','single'], true) ? (string) $notificationUi['layout'] : 'split';
$groupByDate = ($notificationUi['group_by_date'] ?? true) === true;
$eventTypeLabels = [
    'announcement' => 'Duyuru',
    'ticket.created' => 'Yeni destek talebi',
    'ticket.user_reply' => 'Kullanıcı yanıtı',
    'ticket.staff_reply' => 'Destek yanıtı',
    'ticket.assigned' => 'Yetkili ataması',
    'ticket.assignment_changed' => 'Atama güncellemesi',
    'ticket.status_changed' => 'Durum güncellemesi',
];
$safeActionUrl = static function (mixed $value): ?string {
    if (!is_string($value)) return null;
    $value = trim($value);
    return $value !== '' && str_starts_with($value, '/') && !str_starts_with($value, '//')
        ? $value
        : null;
};
$groups = [];
$groupLabels = [];
foreach ($notifications as $notification) {
    $raw = (string) ($notification['created_at'] ?? '');
    $localDateTime = $this->dateTimeAttribute($raw);
    $day = $groupByDate && strlen($localDateTime) >= 10 ? substr($localDateTime, 0, 10) : 'all';
    $groups[$day][] = $notification;
    $groupLabels[$day] ??= $day === 'all' ? 'Tüm tarihler' : $this->formatDateTime($raw, true);
}
?>
<section class="content-shell notifications-v2 notifications-v3" data-notification-layout="<?= htmlspecialchars($layout, ENT_QUOTES, 'UTF-8') ?>">
  <div class="container notifications-v2__shell">
    <header class="notifications-v2__head">
      <div><div class="eyebrow"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra3.tc9948748960a', 'Hesabım'), ENT_QUOTES, 'UTF-8') ?></div><h1><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra1.tf84e90a885f4', 'Bildirim Merkezi'), ENT_QUOTES, 'UTF-8') ?></h1><p><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra3.t662766724205', 'Hesap, mağaza ve topluluk hareketlerini tek yerde takip et.'), ENT_QUOTES, 'UTF-8') ?></p></div>
      <?php if ((int) $unreadCount > 0): ?><form method="post" action="/bildirimler/tumunu-oku"><input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>"><button class="btn" type="submit">Tümünü okundu işaretle <span class="badge-label"><?= (int) $unreadCount ?></span></button></form><?php endif; ?>
    </header>
    <div class="notifications-v2__grid">
      <section class="notifications-v2__feed" aria-labelledby="notification-feed-title">
        <div class="notifications-v2__section-head"><h2 id="notification-feed-title"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra4.t1251c23acf70', 'Son Bildirimler'), ENT_QUOTES, 'UTF-8') ?></h2><span><?= count($notifications) ?> kayıt</span></div>
        <?php if ($notifications === []): ?>
          <?= $this->render('components.ui.feedback', ['kind'=>'empty','title'=>'Henüz bildirimin yok','message'=>'Hesabınla ilgili yeni bir hareket olduğunda burada görünecek.','action_label'=>'Profile Dön','action_url'=>'/profile']) ?>
        <?php else: ?>
          <?php foreach ($groups as $day => $items): ?>
            <div class="notifications-v2__group">
              <?php if ($groupByDate): ?><h3><?= htmlspecialchars($groupLabels[$day] ?? 'Tüm tarihler', ENT_QUOTES, 'UTF-8') ?></h3><?php endif; ?>
              <div class="notifications-v2__list">
                <?php foreach ($items as $notification): $unread = ($notification['read_at'] ?? null) === null; $actionUrl=$safeActionUrl($notification['action_url'] ?? null); $eventType=strtolower(trim((string)($notification['event_type']??''))); $eventLabel=$eventTypeLabels[$eventType]??(str_starts_with($eventType,'ticket.')?'Destek bildirimi':'Bildirim'); ?>
                  <article class="notification-v2<?= $unread ? ' is-unread' : '' ?>">
                    <span class="notification-v2__state" aria-hidden="true"></span>
                    <div class="notification-v2__body"><div class="notification-v2__meta"><span><?= htmlspecialchars($eventLabel, ENT_QUOTES, 'UTF-8') ?></span><time datetime="<?= htmlspecialchars($this->dateTimeAttribute($notification['created_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($this->formatDateTime($notification['created_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?></time></div><h4><?= htmlspecialchars((string) ($notification['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?></h4><p><?= htmlspecialchars((string) ($notification['message'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p></div>
                    <div class="notification-v2__actions">
                      <?php if ($actionUrl !== null): ?><a class="btn" href="<?= htmlspecialchars($actionUrl, ENT_QUOTES, 'UTF-8') ?>">Aç <?= $this->render('components.ui.icon',['name'=>'arrow-right']) ?></a><?php endif; ?>
                      <?php if ($unread): ?><form method="post" action="/bildirimler/<?= (int) $notification['id'] ?>/oku"><input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>"><button class="btn" type="submit"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra4.tc162125b89a8', 'Okundu'), ENT_QUOTES, 'UTF-8') ?></button></form><?php else: ?><span class="chip"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra4.tc162125b89a8', 'Okundu'), ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                    </div>
                  </article>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </section>
      <aside class="notifications-v2__preferences">
        <div class="eyebrow">Tercihler</div><h2><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra1.t8f09b020facd', 'Bildirim kanalları'), ENT_QUOTES, 'UTF-8') ?></h2><p><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra3.tf61090b23f29', 'Hangi kanallardan bilgilendirilmek istediğini seç.'), ENT_QUOTES, 'UTF-8') ?></p>
        <form method="post" action="/bildirimler/tercihler">
          <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">
          <label class="notifications-v2__toggle"><span><strong>Site içi</strong><small>Bildirim merkezinde göster</small></span><input type="checkbox" name="in_app" value="1" <?= !empty($preferences['in_app']) ? 'checked' : '' ?>></label>
          <label class="notifications-v2__toggle"><span><strong>E-posta</strong><small>Desteklenen olaylarda e-posta gönder</small></span><input type="checkbox" name="email" value="1" <?= !empty($preferences['email']) ? 'checked' : '' ?>></label>
          <button class="btn btn-primary" type="submit"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra5.t0c2c51e4661f', 'Tercihleri Kaydet'), ENT_QUOTES, 'UTF-8') ?></button>
        </form>
      </aside>
    </div>
  </div>
</section>
