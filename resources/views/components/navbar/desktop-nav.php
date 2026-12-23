<?php
$isActive = static function (string $path, array $item): bool {
    $href = (string) ($item['href'] ?? '');
    $prefixes = array_merge([$href], is_array($item['active_prefixes'] ?? null) ? $item['active_prefixes'] : []);
    foreach ($prefixes as $prefix) {
        $prefix = (string) $prefix;
        if ($prefix === '/' ? $path === '/' : ($path === $prefix || str_starts_with($path, rtrim($prefix, '/') . '/'))) {
            return true;
        }
    }
    return false;
};
$moreActive = false;
foreach ($moreNav as $item) {
    if ($isActive($currentPath, $item)) {
        $moreActive = true;
        break;
    }
}
?>
<nav class="header-primary-nav" aria-label="Ana navigasyon">
  <?php foreach ($primaryNav as $item): $active = $isActive($currentPath, $item); ?>
    <a class="header-nav-link<?= $active ? ' is-active' : '' ?>" href="<?= htmlspecialchars((string) $item['href'], ENT_QUOTES, 'UTF-8') ?>"<?= $active ? ' aria-current="page"' : '' ?>><?= htmlspecialchars((string) $item['label'], ENT_QUOTES, 'UTF-8') ?></a>
  <?php endforeach; ?>
  <?php if ($moreNav !== []): ?>
    <details class="header-popover header-more-menu<?= !empty($megaMenu) ? ' header-more-menu--mega' : '' ?>" data-header-popover>
      <summary class="header-nav-link<?= $moreActive ? ' is-active' : '' ?>" aria-expanded="false"<?= $moreActive ? ' aria-current="page"' : '' ?>>Daha Fazla <?= $this->render('components.ui.icon', ['name' => 'chevron-down']) ?></summary>
      <div class="header-popover-panel header-more-panel" role="menu">
        <?php foreach ($moreNav as $item): $active = $isActive($currentPath, $item); ?>
          <a role="menuitem" class="<?= $active ? 'is-active' : '' ?>" href="<?= htmlspecialchars((string) $item['href'], ENT_QUOTES, 'UTF-8') ?>"<?= $active ? ' aria-current="page"' : '' ?>><?= htmlspecialchars((string) $item['label'], ENT_QUOTES, 'UTF-8') ?></a>
        <?php endforeach; ?>
      </div>
    </details>
  <?php endif; ?>
</nav>
