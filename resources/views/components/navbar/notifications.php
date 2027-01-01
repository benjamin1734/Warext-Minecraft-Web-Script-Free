<?php
$notificationsList = is_array($shellNotifications ?? null) ? $shellNotifications : [];
$unread = max(0, (int) ($notificationCount ?? 0));
?>
<details class="header-popover header-notifications<?= !empty($isNotificationsActive) ? ' is-active' : '' ?>" data-header-popover>
  <summary class="header-icon-action" aria-label="Bildirimler<?= $unread > 0 ? ' — ' . $unread . ' okunmamış' : '' ?>" aria-expanded="false">
    <?= $this->render('components.ui.icon', ['name' => 'bell']) ?>
    <?php if ($unread > 0): ?><span class="header-count-badge"><?= min(99, $unread) ?><?= $unread > 99 ? '+' : '' ?></span><?php endif; ?>
  </summary>
  <div class="header-popover-panel notification-panel">
    <div class="header-panel-title"><strong><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copy.tfc2cbca9acbe', 'Bildirimler'), ENT_QUOTES, 'UTF-8') ?></strong><?php if ($unread > 0): ?><span><?= $unread ?> okunmamış</span><?php endif; ?></div>
    <?php if ($notificationsList === []): ?>
      <div class="header-empty-state">Henüz bildirim yok.</div>
    <?php else: ?>
      <div class="notification-list">
        <?php foreach ($notificationsList as $notification):
            if (!is_array($notification)) continue;
            $action = is_string($notification['action_url'] ?? null) ? trim((string) $notification['action_url']) : '';
            if ($action === '' || !str_starts_with($action, '/') || str_starts_with($action, '//')) {
                $action = '/bildirimler';
            }
        ?>
          <a class="notification-item<?= empty($notification['read_at']) ? ' is-unread' : '' ?>" href="<?= htmlspecialchars($action, ENT_QUOTES, 'UTF-8') ?>">
            <strong><?= htmlspecialchars((string) ($notification['title'] ?? 'Bildirim'), ENT_QUOTES, 'UTF-8') ?></strong>
            <span><?= htmlspecialchars((string) ($notification['message'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    <a class="header-panel-footer" href="/bildirimler"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra5.ta6811eb03a20', 'Tüm bildirimleri gör'), ENT_QUOTES, 'UTF-8') ?></a>
  </div>
</details>
