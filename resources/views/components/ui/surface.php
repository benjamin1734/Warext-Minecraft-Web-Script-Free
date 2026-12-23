<?php
$variantValue = is_string($variant ?? null) ? $variant : 'default';
$variant = in_array($variantValue, ['default', 'raised', 'subtle', 'outlined'], true) ? $variantValue : 'default';
$kind = ($kind ?? 'card') === 'panel' ? 'panel' : 'card';
$eyebrow = is_string($eyebrow ?? null) ? trim($eyebrow) : '';
$title = is_string($title ?? null) ? trim($title) : '';
$body = is_string($body ?? null) ? trim($body) : '';
$contentHtml = is_string($contentHtml ?? null) ? $contentHtml : '';
$footerHtml = is_string($footerHtml ?? null) ? $footerHtml : '';
$class = 'ui-surface ui-surface--' . $kind . ($variant !== 'default' ? ' ui-surface--' . $variant : '');
?>
<article class="<?= $class ?>" data-ui-variant="<?= htmlspecialchars($variant, ENT_QUOTES, 'UTF-8') ?>">
  <?php if ($eyebrow !== ''): ?><div class="ui-surface__eyebrow"><?= htmlspecialchars($eyebrow, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
  <?php if ($title !== ''): ?><h2 class="ui-surface__title ui-long-text"><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h2><?php endif; ?>
  <?php if ($body !== ''): ?><div class="ui-surface__body"><?= htmlspecialchars($body, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
  <?php if ($contentHtml !== ''): ?><div class="ui-surface__content"><?= $contentHtml ?></div><?php endif; ?>
  <?php if ($footerHtml !== ''): ?><div class="ui-surface__footer"><?= $footerHtml ?></div><?php endif; ?>
</article>
