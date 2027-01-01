<?php
$onlinePlayers = isset($serverStatus['online_players']) && is_numeric($serverStatus['online_players'])
    ? max(0, (int) $serverStatus['online_players'])
    : null;
$maxPlayers = isset($serverStatus['max_players']) && is_numeric($serverStatus['max_players'])
    ? max(0, (int) $serverStatus['max_players'])
    : null;
?>
<aside class="ui-surface ui-surface--card server-status-card" aria-label="Minecraft sunucu durumu">
  <div class="ui-surface__eyebrow"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copy.t1236ddd68538', 'Sunucu Durumu'), ENT_QUOTES, 'UTF-8') ?></div>
  <h2 class="ui-surface__title ui-long-text"><?= htmlspecialchars((string) ($serverStatus['name'] ?? 'Minecraft'), ENT_QUOTES, 'UTF-8') ?></h2>
  <div class="server-status-card__badges">
    <?= $this->render('components.ui.server-badge', ['state' => (($serverStatus['state'] ?? '') === 'online') ? 'online' : (($serverStatus['state'] ?? '') === 'offline' ? 'offline' : 'unknown'), 'label' => (string) ($serverStatus['label'] ?? 'Durum bilinmiyor')]) ?>
    <?php if ($onlinePlayers !== null): ?>
      <span class="server-player-badge" aria-label="<?= $maxPlayers !== null && $maxPlayers > 0 ? $onlinePlayers . ' / ' . $maxPlayers . ' oyuncu çevrimiçi' : $onlinePlayers . ' oyuncu çevrimiçi' ?>">
        <span class="server-player-badge__dot" aria-hidden="true"></span>
        <strong><?= $onlinePlayers ?></strong><?php if ($maxPlayers !== null && $maxPlayers > 0): ?><span>/ <?= $maxPlayers ?></span><?php endif; ?><small>oyuncu</small>
      </span>
    <?php endif; ?>
  </div>
  <?php if (($serverStatus['latency_ms'] ?? null) !== null): ?><p class="ui-text-muted"><?= (int) $serverStatus['latency_ms'] ?> ms · son kontrol <?= htmlspecialchars((string) ($serverStatus['checked_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?> UTC</p><?php else: ?><p class="ui-text-muted"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra1.td49af3d41595', 'Canlı bağlantı ölçümü henüz alınmadı.'), ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
</aside>
