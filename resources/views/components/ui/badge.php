<?php
$label = is_string($label ?? null) ? trim($label) : '';
$variantValue = is_string($variant ?? null) ? $variant : 'neutral';
$variant = in_array($variantValue, ['neutral', 'success', 'warning', 'danger', 'info'], true) ? $variantValue : 'neutral';
$kind = ($kind ?? 'badge') === 'pill' ? 'pill' : 'badge';
$class = 'ui-' . $kind . ($variant !== 'neutral' ? ' ui-badge--' . $variant : '');
?>
<span class="<?= $class ?>"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
