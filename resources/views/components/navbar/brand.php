<?php
$brandLogoLight = is_string($brandLogoLight ?? null) && trim($brandLogoLight) !== ''
    ? trim($brandLogoLight) : null;
$brandLogoDark = is_string($brandLogoDark ?? null) && trim($brandLogoDark) !== ''
    ? trim($brandLogoDark) : null;
$logoVariant = in_array(($logoVariant ?? 'auto'), ['auto', 'light', 'dark', 'text'], true)
    ? (string) $logoVariant : 'auto';
// Avoid an invisible brand when a single logo file exists, or an admin selects
// the opposite variant. Never render <img src="">.
if ($logoVariant === 'light' && $brandLogoLight === null && $brandLogoDark !== null) {
    $logoVariant = 'dark';
} elseif ($logoVariant === 'dark' && $brandLogoDark === null && $brandLogoLight !== null) {
    $logoVariant = 'light';
}
$brandNameForMark = trim((string) ($brandShort ?? $siteName ?? ''));
$brandMark = $brandNameForMark !== '' ? mb_strtoupper(mb_substr($brandNameForMark, 0, 1, 'UTF-8'), 'UTF-8') : 'W';
$brandClass = is_string($brandClass ?? null) && trim($brandClass) !== '' ? trim($brandClass) : 'site-brand';
$brandMarkClass = is_string($brandMarkClass ?? null) && trim($brandMarkClass) !== '' ? trim($brandMarkClass) : 'brand-mark';
$brandTextClass = is_string($brandTextClass ?? null) && trim($brandTextClass) !== '' ? trim($brandTextClass) : 'site-brand__text';
$brandLogoDefault = is_string($brandLogoDefault ?? null) && trim($brandLogoDefault) !== ''
    ? trim($brandLogoDefault) : '/assets/brand/warext-server-logo-v1.png';
?>
<a class="<?= htmlspecialchars($brandClass, ENT_QUOTES, 'UTF-8') ?>" href="/" aria-label="<?= htmlspecialchars((string) $siteName, ENT_QUOTES, 'UTF-8') ?> ana sayfa" data-logo-variant="<?= htmlspecialchars($logoVariant, ENT_QUOTES, 'UTF-8') ?>">
  <?php if ($logoVariant !== 'text' && ($brandLogoLight !== null || $brandLogoDark !== null)): ?>
    <span class="brand-logo-pair" aria-hidden="true">
      <?php if ($brandLogoLight !== null): ?><img class="brand-logo brand-logo--light" src="<?= htmlspecialchars($brandLogoLight, ENT_QUOTES, 'UTF-8') ?>" alt="" width="150" height="40"><?php endif; ?>
      <?php if ($brandLogoDark !== null): ?><img class="brand-logo brand-logo--dark" src="<?= htmlspecialchars($brandLogoDark, ENT_QUOTES, 'UTF-8') ?>" alt="" width="150" height="40"><?php endif; ?>
    </span>
  <?php else: ?>
    <span class="<?= htmlspecialchars($brandMarkClass, ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"><img class="brand-mark-image" src="<?= htmlspecialchars($brandLogoDefault, ENT_QUOTES, 'UTF-8') ?>" alt="" width="38" height="38"></span>
  <?php endif; ?>
  <span class="<?= htmlspecialchars($brandTextClass, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $brandShort, ENT_QUOTES, 'UTF-8') ?></span>
</a>
