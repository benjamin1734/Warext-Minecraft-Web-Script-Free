<?php
$title = is_string($title ?? null) ? trim($title) : '';
$subtitle = is_string($subtitle ?? null) ? trim($subtitle) : '';
$eyebrow = is_string($eyebrow ?? null) ? trim($eyebrow) : '';
$actionLabel = is_string($action_label ?? null) ? trim($action_label) : '';
$actionUrlValue = is_string($action_url ?? null) ? trim($action_url) : '';
$actionUrl = ($actionUrlValue !== '' && str_starts_with($actionUrlValue, '/') && !str_starts_with($actionUrlValue, '//'))
    ? $actionUrlValue
    : null;
?>
<?php if ($eyebrow !== '' || $title !== '' || $subtitle !== ''): ?>
<header class="home-section-heading">
  <div class="home-section-heading__copy">
    <?php if ($eyebrow !== ''): ?><div class="ui-surface__eyebrow"><?= htmlspecialchars($eyebrow, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <?php if ($title !== ''): ?><h2><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h2><?php endif; ?>
    <?php if ($subtitle !== ''): ?><p><?= htmlspecialchars($subtitle, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
  </div>
  <?php if ($actionLabel !== '' && $actionUrl !== null): ?><a class="home-section-heading__action" href="<?= htmlspecialchars($actionUrl, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($actionLabel, ENT_QUOTES, 'UTF-8') ?><?= $this->render('components.ui.icon', ['name' => 'arrow-right']) ?></a><?php endif; ?>
</header>
<?php endif; ?>
