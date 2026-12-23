<?php
$variantValue = is_string($variant ?? null) ? $variant : 'info';
$variant = in_array($variantValue, ['neutral','info','success','warning','danger'], true) ? $variantValue : 'info';
$title = is_string($title ?? null) ? trim($title) : '';
$message = is_string($message ?? null) ? trim($message) : '';
$actionLabel = is_string($actionLabel ?? null) ? trim($actionLabel) : '';
$actionUrlValue = is_string($actionUrl ?? null) ? trim($actionUrl) : '';
$actionUrl = ($actionUrlValue !== '' && ((str_starts_with($actionUrlValue, '/') && !str_starts_with($actionUrlValue, '//')) || preg_match('#^https?://#i', $actionUrlValue) === 1)) ? $actionUrlValue : null;
$icon = $variant === 'success' ? 'check' : (in_array($variant, ['warning','danger'], true) ? 'warning' : 'info');
?>
<aside class="shell-callout shell-callout--<?= htmlspecialchars($variant, ENT_QUOTES, 'UTF-8') ?>">
  <div class="shell-callout__icon" aria-hidden="true"><?= $this->render('components.ui.icon', ['name' => $icon]) ?></div>
  <div class="shell-callout__copy">
    <?php if ($title !== ''): ?><strong><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></strong><?php endif; ?>
    <?php if ($message !== ''): ?><p><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
  </div>
  <?php if ($actionLabel !== '' && $actionUrl !== null): ?><a class="shell-callout__action" href="<?= htmlspecialchars($actionUrl, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($actionLabel, ENT_QUOTES, 'UTF-8') ?><?= $this->render('components.ui.icon', ['name' => 'arrow-right']) ?></a><?php endif; ?>
</aside>
