<?php
$title = is_string($title ?? null) ? trim($title) : '';
$items = is_array($items ?? null) ? $items : [];
$currentValue = is_string($current ?? null) ? $current : '';
?>
<aside class="shell-sidebar" aria-label="<?= htmlspecialchars($title !== '' ? $title : 'Yan navigasyon', ENT_QUOTES, 'UTF-8') ?>">
  <?php if ($title !== ''): ?><h2 class="shell-sidebar__title"><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h2><?php endif; ?>
  <nav class="shell-sidebar__nav">
    <?php foreach ($items as $item):
      if (!is_array($item)) continue;
      $label = trim((string) ($item['label'] ?? ''));
      $href = trim((string) ($item['href'] ?? ''));
      if ($label === '' || $href === '' || !str_starts_with($href, '/') || str_starts_with($href, '//')) continue;
      $key = (string) ($item['key'] ?? $href);
      $active = $key === $currentValue || !empty($item['active']);
    ?>
      <a class="<?= $active ? 'is-active' : '' ?>" href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>"<?= $active ? ' aria-current="page"' : '' ?>>
        <span><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
        <?php if (!empty($item['meta'])): ?><small><?= htmlspecialchars((string) $item['meta'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
      </a>
    <?php endforeach; ?>
  </nav>
</aside>
