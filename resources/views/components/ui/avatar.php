<?php
$name = is_string($name ?? null) ? trim($name) : '';
$minecraftUsername = is_string($minecraftUsername ?? null) ? trim($minecraftUsername) : '';
$skinUsername = preg_match('/^[A-Za-z0-9_]{3,16}$/', $minecraftUsername) === 1
    ? $minecraftUsername
    : (preg_match('/^[A-Za-z0-9_]{3,16}$/', $name) === 1 ? $name : '');
$srcValue = is_string($src ?? null) ? trim($src) : '';
$safeSrc = null;
if ($srcValue !== '' && ((str_starts_with($srcValue, '/') && !str_starts_with($srcValue, '//')) || preg_match('#^https://#i', $srcValue) === 1)) {
    $safeSrc = $srcValue;
}
$themeManifest = is_array($theme['manifest'] ?? null) ? $theme['manifest'] : [];
$themeSiteImages = is_array($themeManifest['site_images'] ?? null) ? $themeManifest['site_images'] : [];
$defaultAvatar = '/assets/illustrations/minecraft-avatar-default.svg';
$safeSrc ??= (string) ($themeSiteImages['avatar'] ?? $defaultAvatar);
if ($skinUsername !== '') {
    $safeSrc = 'https://mc-heads.net/avatar/' . rawurlencode($skinUsername) . '/128';
}
$requestedSize = is_string($size ?? null) ? $size : 'md';
$size = in_array($requestedSize, ['sm', 'md', 'lg'], true) ? $requestedSize : 'md';
$shape = ($shape ?? 'round') === 'square' ? 'square' : 'round';
$extraClass = is_string($className ?? null) ? trim($className) : '';
$class = 'ui-avatar' . ($size !== 'md' ? ' ui-avatar--' . $size : '') . ($shape === 'square' ? ' ui-avatar--square' : '') . ($extraClass !== '' ? ' ' . htmlspecialchars($extraClass, ENT_QUOTES, 'UTF-8') : '');
?>
<span class="<?= $class ?>" role="img" aria-label="<?= htmlspecialchars($name !== '' ? $name : 'Kullanıcı', ENT_QUOTES, 'UTF-8') ?>"><img src="<?= htmlspecialchars($safeSrc, ENT_QUOTES, 'UTF-8') ?>" alt="" loading="lazy" decoding="async" data-avatar-default="<?= $defaultAvatar ?>"<?= $skinUsername !== '' ? ' data-skin-fallback="' . htmlspecialchars('https://minotar.net/helm/' . rawurlencode($skinUsername) . '/128.png', ENT_QUOTES, 'UTF-8') . '"' : '' ?> onerror="if(this.dataset.skinFallback){this.src=this.dataset.skinFallback;this.dataset.skinFallback='';}else{this.onerror=null;this.src=this.dataset.avatarDefault;}"></span>
