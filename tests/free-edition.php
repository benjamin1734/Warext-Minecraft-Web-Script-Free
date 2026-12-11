<?php
declare(strict_types=1);

$basePath = dirname(__DIR__);
$passed = 0;
$failed = 0;
$assert = static function (bool $condition, string $message) use (&$passed, &$failed): void {
    if ($condition) {
        $passed++;
        return;
    }
    $failed++;
    fwrite(STDERR, "FAIL: {$message}\n");
};

$themeDirs = array_map(
    static fn (string $path): string => basename($path),
    glob($basePath . '/themes/*', GLOB_ONLYDIR) ?: []
);
sort($themeDirs);
$assert($themeDirs === ['default', 'nameless-revamp'], 'Free edition ships only Default and Moderna themes');
$adminRoutes = file_get_contents($basePath . '/routes/admin.php') ?: '';
$themePage = file_get_contents($basePath . '/resources/views/admin/system/themes.php') ?: '';
$assert(!str_contains($adminRoutes, "'/themes/package/install'"), 'Free edition has no theme-install endpoint');
$assert(!str_contains($themePage, 'action="/admin/themes/package/install"'), 'Free edition exposes no theme-install upload form');
$assert(str_contains($themePage, 'Yeni tema paketi ekleme bu sürümde kapalıdır'), 'Theme limit is explained in the admin panel');
$assert(!is_dir($basePath . '/resources/lang'), 'Free edition does not include multilingual resources');

printf("Free edition: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
