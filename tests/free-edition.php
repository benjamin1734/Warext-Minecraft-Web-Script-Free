<?php
declare(strict_types=1);

$basePath = dirname(__DIR__);
require_once $basePath . '/bootstrap/autoload.php';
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
$assert(!str_contains($adminRoutes, "'/extensions/package/install'"), 'Free edition has no extension-package install endpoint');
$assert(!is_dir($basePath . '/app/Extensions'), 'Free edition ships no extension runtime loader');
$assert(!str_contains($themePage, 'action="/admin/themes/package/install"'), 'Free edition exposes no theme-install upload form');
$assert(str_contains($themePage, 'Yeni tema paketi ekleme bu sürümde kapalıdır'), 'Theme limit is explained in the admin panel');
$languageDirectory = $basePath . '/resources/lang';
$builtInLanguages = is_dir($languageDirectory)
    ? array_values(array_map('basename', glob($languageDirectory . '/*.php') ?: []))
    : [];
sort($builtInLanguages);
$assert(
    $builtInLanguages === ['en-client.php', 'en-completion.php', 'en.php', 'tr.php'],
    'Free edition includes only Turkish and English built-in language catalogues'
);

$freePermissions = array_keys(\Warext\MinecraftWeb\Services\PermissionCatalog::all());
$paidPermissionPrefixes = [
    'applications.', 'forum.', 'support.', 'vote.', 'gamification.',
    'store.coupons.', 'gift_cards.', 'integrations.authme.', 'integrations.luckperms.',
    'minecraft.commands.',
];
foreach ($paidPermissionPrefixes as $prefix) {
    $assert(
        count(array_filter($freePermissions, static fn (string $permission): bool => str_starts_with($permission, $prefix))) === 0,
        "Free permission catalog excludes Pro-only {$prefix} permissions"
    );
}
$assert(!in_array('wallet.bonus.grant', $freePermissions, true), 'Free permission catalog excludes Pro-only bonus wallet administration');
$assert(
    count(array_filter($freePermissions, static fn (string $permission): bool => str_starts_with($permission, 'extensions.'))) === 0,
    'Free permission catalog has no extension-management permissions'
);
$proFeatures = \Warext\MinecraftWeb\Services\ProFeatureCatalog::all();
$assert(count($proFeatures) === 15, 'Pro page lists all 15 requested feature groups');
foreach (['applications', 'forum', 'support', 'rewards', 'coupons', 'gift-cards', 'wallet-transfers', 'player-activity', 'command-templates', 'authme', 'luckperms', 'advanced-support', 'payments', 'languages', 'themes'] as $featureKey) {
    $assert(isset($proFeatures[$featureKey]), "Pro feature page includes {$featureKey}");
}
$assert(\Warext\MinecraftWeb\Services\ProFeatureCatalog::selectedName('daily-rewards') === 'Ödül ve oyun sistemi', 'Legacy daily reward links select the consolidated reward section');
$assert(\Warext\MinecraftWeb\Services\ProFeatureCatalog::selectedName('advanced-support-tools') === 'Gelişmiş destek araçları', 'Advanced support aliases select the correct section');
$freeEdition = new \Warext\MinecraftWeb\Http\Middleware\FreeEditionMiddleware();
$commandsResponse = $freeEdition->process(
    new \Warext\MinecraftWeb\Http\Request('GET', '/admin/minecraft/commands'),
    static fn (): \Warext\MinecraftWeb\Http\Response => \Warext\MinecraftWeb\Http\Response::html('unexpected free access')
);
$assert($commandsResponse->status() === 302, 'Free command-template route remains gated');
$assert(($commandsResponse->headers()['Location'] ?? null) === '/pro?feature=command-templates', 'Free command-template route points to the matching Pro feature');

printf("Free edition: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
