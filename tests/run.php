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

$mappedAssets = [
    '/assets/illustrations/rank-mvp-v3.png' => '/assets/illustrations/rank-mvp-v3.jpg',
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
    Artwork::optimizedUrl('/assets/illustrations/rank-mvp-v3.png?v=4') === '/assets/illustrations/rank-mvp-v3.jpg?v=4',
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
    str_contains(Artwork::responsiveImage('/assets/illustrations/rank-mvp-v3.png', 'MVP'), 'src="/assets/illustrations/rank-mvp-v3.jpg"'),
    'Responsive artwork renders the optimized source directly'
);

printf("Tests: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
