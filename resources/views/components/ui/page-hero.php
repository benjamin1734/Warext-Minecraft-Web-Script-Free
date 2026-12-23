<?php
$eyebrow = is_string($eyebrow ?? null) ? trim($eyebrow) : '';
$title = is_string($title ?? null) ? trim($title) : '';
$description = is_string($description ?? null) ? trim($description) : '';
$variantValue = is_string($variant ?? null) ? $variant : 'page';
$variant = in_array($variantValue, ['page', 'compact', 'hero'], true) ? $variantValue : 'page';
$primaryLabel = is_string($primaryLabel ?? null) ? trim($primaryLabel) : '';
$secondaryLabel = is_string($secondaryLabel ?? null) ? trim($secondaryLabel) : '';
$safeUrl = static function (mixed $value): ?string {
    if (!is_string($value)) return null;
    $value = trim($value);
    if ($value === '') return null;
    if ((str_starts_with($value, '/') && !str_starts_with($value, '//')) || str_starts_with($value, '#')) return $value;
    return preg_match('#^https?://#i', $value) === 1 ? $value : null;
};
$primaryUrl = $safeUrl($primaryUrl ?? null);
$secondaryUrl = $safeUrl($secondaryUrl ?? null);
?>
<section class="shell-page-hero shell-page-hero--<?= htmlspecialchars($variant, ENT_QUOTES, 'UTF-8') ?>">
  <div class="ui-container shell-page-hero__inner">
    <div class="shell-page-hero__copy">
      <?php if ($eyebrow !== ''): ?><div class="ui-surface__eyebrow"><?= htmlspecialchars($eyebrow, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
      <?php if ($title !== ''): ?><h1><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1><?php endif; ?>
      <?php if ($description !== ''): ?><p><?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
    </div>
    <?php if (($primaryLabel !== '' && $primaryUrl !== null) || ($secondaryLabel !== '' && $secondaryUrl !== null)): ?>
      <div class="ui-cluster shell-page-hero__actions">
        <?php if ($primaryLabel !== '' && $primaryUrl !== null): ?><?= $this->render('components.ui.button', ['label' => $primaryLabel, 'href' => $primaryUrl, 'variant' => 'primary', 'icon' => 'arrow-right']) ?><?php endif; ?>
        <?php if ($secondaryLabel !== '' && $secondaryUrl !== null): ?><?= $this->render('components.ui.button', ['label' => $secondaryLabel, 'href' => $secondaryUrl, 'variant' => 'secondary']) ?><?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
