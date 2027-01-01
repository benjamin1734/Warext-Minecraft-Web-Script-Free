<?php
$kindValue = is_string($kind ?? null) ? $kind : 'alert';
$kind = in_array($kindValue, ['alert', 'empty', 'skeleton'], true) ? $kindValue : 'alert';
$variantValue = is_string($variant ?? null) ? $variant : 'info';
$variant = in_array($variantValue, ['info', 'success', 'warning', 'danger'], true) ? $variantValue : 'info';
$title = is_string($title ?? null) ? trim($title) : '';
$message = is_string($message ?? null) ? trim($message) : '';
$rows = max(1, min(8, (int) ($rows ?? 1)));
$actionLabel = is_string($action_label ?? null) ? trim($action_label) : '';
$actionUrlValue = is_string($action_url ?? null) ? trim($action_url) : '';
$actionUrl = ($actionUrlValue !== '' && str_starts_with($actionUrlValue, '/') && !str_starts_with($actionUrlValue, '//'))
    ? $actionUrlValue
    : null;
?>
<?php if ($kind === 'skeleton'): ?>
<div aria-hidden="true"><?php for ($i = 0; $i < $rows; $i++): ?><span class="ui-skeleton" style="height:<?= $i === 0 ? '1.25rem' : '.9rem' ?>;margin-top:<?= $i === 0 ? '0' : '.65rem' ?>"></span><?php endfor; ?></div>
<?php elseif ($kind === 'empty'): ?>
<section class="ui-empty-state">
  <div class="ui-empty-state__icon" aria-hidden="true"><?= $this->render('components.ui.icon', ['name' => 'info']) ?></div>
  <?php if ($title !== ''): ?><h2><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h2><?php endif; ?>
  <?php if ($message !== ''): ?><p class="ui-text-muted"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
  <?php if ($actionLabel !== '' && $actionUrl !== null): ?><div class="ui-empty-state__action"><?= $this->render('components.ui.button', ['label' => $actionLabel, 'href' => $actionUrl, 'variant' => 'primary', 'icon' => 'arrow-right']) ?></div><?php endif; ?>
</section>
<?php else: ?>
<div class="ui-alert ui-alert--<?= $variant ?>" data-variant="<?= $variant ?>" role="<?= $variant === 'danger' ? 'alert' : 'status' ?>">
  <?= $this->render('components.ui.icon', ['name' => $variant === 'warning' || $variant === 'danger' ? 'warning' : ($variant === 'success' ? 'check' : 'info')]) ?>
  <div><?php if ($title !== ''): ?><strong><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></strong><?php endif; ?><?php if ($message !== ''): ?><div><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?></div>
</div>
<?php endif; ?>
