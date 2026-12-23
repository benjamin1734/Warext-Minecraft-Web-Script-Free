<?php
$stateValue = is_string($state ?? null) ? $state : 'unknown';
$state = in_array($stateValue, ['online', 'offline', 'unknown'], true) ? $stateValue : 'unknown';
$label = is_string($label ?? null) ? trim($label) : 'Durum bilinmiyor';
?>
<span class="ui-server-badge" data-state="<?= $state ?>"><span class="ui-server-dot" aria-hidden="true"></span><strong><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></strong></span>
