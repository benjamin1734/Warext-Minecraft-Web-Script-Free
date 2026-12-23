<?php
$label = is_string($label ?? null) ? trim($label) : '';
$variantValue = is_string($variant ?? null) ? $variant : 'secondary';
$variant = in_array($variantValue, ['primary', 'secondary', 'ghost', 'danger'], true) ? $variantValue : 'secondary';
$sizeValue = is_string($size ?? null) ? $size : 'md';
$size = in_array($sizeValue, ['sm', 'md', 'lg'], true) ? $sizeValue : 'md';
$icon = is_string($icon ?? null) ? $icon : '';
$loading = !empty($loading);
$disabled = !empty($disabled) || $loading;
$pressed = isset($pressed) && is_bool($pressed) ? $pressed : null;
$typeValue = is_string($type ?? null) ? $type : 'button';
$type = in_array($typeValue, ['button', 'submit', 'reset'], true) ? $typeValue : 'button';
$hrefValue = is_string($href ?? null) ? trim($href) : '';
$safeHref = null;
if (
    $hrefValue !== ''
    && (
        (str_starts_with($hrefValue, '/') && !str_starts_with($hrefValue, '//'))
        || str_starts_with($hrefValue, '#')
        || preg_match('#^https?://#i', $hrefValue) === 1
    )
) {
    $safeHref = $hrefValue;
}
$class = 'ui-button ui-button--' . $variant . ($size !== 'md' ? ' ui-button--' . $size : '');
?>
<?php if ($safeHref !== null && !$disabled): ?>
<a class="<?= $class ?>" href="<?= htmlspecialchars($safeHref, ENT_QUOTES, 'UTF-8') ?>"<?= $pressed !== null ? ' aria-pressed="' . ($pressed ? 'true' : 'false') . '"' : '' ?>>
  <?php if ($icon !== ''): ?><?= $this->render('components.ui.icon', ['name' => $icon]) ?><?php endif; ?>
  <span><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
</a>
<?php elseif ($safeHref !== null): ?>
<span class="<?= $class ?>" role="link" aria-disabled="true">
  <?php if ($loading): ?><span class="ui-spinner" aria-hidden="true"></span><?php elseif ($icon !== ''): ?><?= $this->render('components.ui.icon', ['name' => $icon]) ?><?php endif; ?>
  <span><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
</span>
<?php else: ?>
<button class="<?= $class ?>" type="<?= $type ?>"<?= $disabled ? ' disabled aria-disabled="true"' : '' ?><?= $loading ? ' aria-busy="true"' : '' ?><?= $pressed !== null ? ' aria-pressed="' . ($pressed ? 'true' : 'false') . '"' : '' ?>>
  <?php if ($loading): ?><span class="ui-spinner" aria-hidden="true"></span><?php elseif ($icon !== ''): ?><?= $this->render('components.ui.icon', ['name' => $icon]) ?><?php endif; ?>
  <span><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
</button>
<?php endif; ?>
