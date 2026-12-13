<?php
declare(strict_types=1);

$basePath = dirname(__DIR__);
require_once $basePath . '/bootstrap/autoload.php';

use Warext\MinecraftWeb\Support\CssMinifier;
use Warext\MinecraftWeb\View\Media\Artwork;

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

$assert(
    CssMinifier::minify(".card { color: blue; }\n.card > span { margin: 0; }") === '.card{color:blue;}.card>span{margin:0;}',
    'CSS whitespace and safe punctuation are minified'
);
$assert(
    CssMinifier::minify('.box { width: calc(100% - 2rem); }') === '.box{width:calc(100% - 2rem);}',
    'calc() operator whitespace is preserved'
);
$assert(
    CssMinifier::minify('.box::after { content: "a  b"; }') === '.box::after{content:"a  b";}',
    'quoted CSS strings are preserved'
);
$assert(
    CssMinifier::minify('/* remove */ .box { color: red; }') === '.box{color:red;}',
    'ordinary comments are removed'
);
$translator = new \Warext\MinecraftWeb\Services\Localization\Translator('en');
$assert($translator->translate('Foruma Git') === 'Go to the forum', 'English catalogue translates capitalized forum links');
$assert($translator->translate('0 yorum') === '0 comments', 'English catalogue translates zero comment counts');
$assert($translator->translate('1 yorum') === '1 comment', 'English catalogue uses the singular comment count');
$assert($translator->translate('8 yorum') === '8 comments', 'English catalogue translates variable comment counts');
$assert($translator->translate('0 tepki') === '0 reactions', 'English catalogue translates zero reaction counts');
$assert($translator->translate('1 tepki') === '1 reaction', 'English catalogue uses the singular reaction count');
$assert($translator->translate('8 tepki') === '8 reactions', 'English catalogue translates variable reaction counts');

$mappedAssets = [
    '/assets/illustrations/rank-mvp-v3.png' => '/assets/illustrations/rank-mvp-v3.webp',
    '/assets/illustrations/hero-modern.jpg' => '/assets/illustrations/hero-modern.webp',
    '/assets/illustrations/news-season.jpg' => '/assets/illustrations/news-season.webp',
    '/assets/illustrations/announcement-community.jpg' => '/assets/illustrations/announcement-community.webp',
    '/assets/illustrations/rank-mvp-v3.jpg' => '/assets/illustrations/rank-mvp-v3.webp',
    '/assets/illustrations/rank-mvp-v4.png' => '/assets/illustrations/rank-mvp-v4.webp',
    '/assets/illustrations/rank-vip-v3.png' => '/assets/illustrations/rank-vip-v3.webp',
    '/assets/illustrations/crate-legendary-v3.png' => '/assets/illustrations/crate-legendary-v3.webp',
    '/assets/illustrations/key-legendary-v3.png' => '/assets/illustrations/key-legendary-v3.webp',
    '/assets/illustrations/coin-stack-v3.png' => '/assets/illustrations/coin-stack-v3.webp',
];
foreach ($mappedAssets as $source => $optimized) {
    $assert(Artwork::optimizedUrl($source) === $optimized, "Known starter art maps to {$optimized}");
    $localPath = $basePath . '/public' . str_replace('/', DIRECTORY_SEPARATOR, $optimized);
    $assert(is_file($localPath), "Optimized artwork exists: {$optimized}");
    $assert(!is_file($basePath . '/public' . str_replace('/', DIRECTORY_SEPARATOR, $source)), "Oversized source is absent: {$source}");
}
$assert(
    Artwork::optimizedUrl('/assets/illustrations/rank-mvp-v3.png?v=4') === '/assets/illustrations/rank-mvp-v3.webp?v=4',
    'Artwork URL query strings are preserved'
);
$assert(
    Artwork::optimizedUrl('/uploads/custom-image.png') === '/uploads/custom-image.png',
    'User-uploaded URLs are not rewritten'
);
$assert(
    Artwork::optimizedUrl('https://cdn.example.test/image.png') === 'https://cdn.example.test/image.png',
    'External URLs are not rewritten'
);
$assert(
    str_contains(Artwork::responsiveImage('/assets/illustrations/rank-mvp-v3.png', 'MVP'), 'src="/assets/illustrations/rank-mvp-v3.webp"'),
    'Responsive artwork renders the optimized source directly'
);

$pwaManifestPath = $basePath . '/public/manifest.webmanifest';
$pwaWorkerPath = $basePath . '/public/sw.js';
$publicLayout = file_get_contents($basePath . '/resources/views/layouts/public.php');
$pwaManifest = is_file($pwaManifestPath)
    ? json_decode((string) file_get_contents($pwaManifestPath), true)
    : null;
$pwaWorker = is_file($pwaWorkerPath) ? (string) file_get_contents($pwaWorkerPath) : '';
$assert(is_array($pwaManifest) && ($pwaManifest['display'] ?? null) === 'standalone', 'PWA manifest enables standalone installation');
$assert(is_array($pwaManifest) && ($pwaManifest['icons'][0]['src'] ?? null) === '/assets/brand/warext-server-logo-v1.png', 'PWA manifest uses the site logo');
$assert(is_string($publicLayout) && str_contains($publicLayout, 'rel="manifest"'), 'Public layout links the PWA manifest');
$appCoreCss = (string) @file_get_contents($basePath . '/public/assets/app.css');
$adminCss = (string) @file_get_contents($basePath . '/public/assets/app-admin.css');
$homeCss = (string) @file_get_contents($basePath . '/public/assets/app-home.css');
$assert($appCoreCss !== '' && $adminCss !== '' && $homeCss !== '', 'Shared, admin, and homepage CSS bundles are built');
$assert(!str_contains($appCoreCss, '.admin-sidebar') && str_contains($adminCss, '.admin-sidebar'), 'Admin-only styles are kept out of the shared bundle');
$assert(str_contains($homeCss, '.home-hero'), 'Homepage bundle includes homepage-scoped styles');
$assert(is_string($publicLayout) && str_contains($publicLayout, "'assets/app-' . \$cssRoute"), 'Public routes select their page CSS bundle');
$assert(is_string($publicLayout) && str_contains($publicLayout, "register('/sw.js')"), 'Public layout registers the service worker');
$assert(str_contains($pwaWorker, "request.mode === 'navigate'") && str_contains($pwaWorker, "caches.match('/offline.html')"), 'Service worker provides an offline navigation fallback');
$assert(!preg_match('/caches\.match\([^)]*(?:request|url)[^)]*\).*navigation/i', $pwaWorker), 'Service worker does not serve cached private pages');
$assert(is_file($basePath . '/public/offline.html'), 'Offline fallback document exists');

printf("Tests: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
