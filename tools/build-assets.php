<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Support\CssMinifier;

$basePath = dirname(__DIR__);
require_once $basePath . '/bootstrap/autoload.php';

$checkOnly = in_array('--check', $argv, true);
$files = ['app.css', 'public-showcase-design.css'];
$hasError = false;

foreach ($files as $filename) {
    $sourcePath = $basePath . '/resources/styles/' . $filename;
    $outputPath = $basePath . '/public/assets/' . $filename;
    if (!is_file($sourcePath) || ($checkOnly && !is_file($outputPath))) {
        fwrite(STDERR, "Missing CSS source or built asset: {$filename}\n");
        $hasError = true;
        continue;
    }

    $source = file_get_contents($sourcePath);
    if ($source === false) {
        fwrite(STDERR, "Unable to read CSS source: {$filename}\n");
        $hasError = true;
        continue;
    }
    $built = CssMinifier::minify($source) . "\n";

    if ($checkOnly) {
        $current = file_get_contents($outputPath);
        if ($current !== $built) {
            fwrite(STDERR, "Built CSS is stale: {$filename}; run composer assets:build.\n");
            $hasError = true;
            continue;
        }
    } else {
        if (!is_dir(dirname($outputPath)) && !mkdir(dirname($outputPath), 0775, true) && !is_dir(dirname($outputPath))) {
            fwrite(STDERR, "Unable to create CSS output directory for {$filename}\n");
            $hasError = true;
            continue;
        }
        $temporaryPath = $outputPath . '.tmp-' . bin2hex(random_bytes(5));
        if (file_put_contents($temporaryPath, $built, LOCK_EX) === false || !rename($temporaryPath, $outputPath)) {
            @unlink($temporaryPath);
            fwrite(STDERR, "Unable to write built CSS: {$filename}\n");
            $hasError = true;
            continue;
        }
    }

    $before = strlen($source);
    $after = strlen($built);
    $reduction = $before > 0 ? (1 - ($after / $before)) * 100 : 0;
    printf("%s: %s bytes -> %s bytes (%.1f%% smaller)\n", $checkOnly ? 'OK' : 'Built', $filename, number_format($after), $reduction);
}

exit($hasError ? 1 : 0);
