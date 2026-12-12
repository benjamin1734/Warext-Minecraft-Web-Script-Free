<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Support\CssMinifier;

$basePath = dirname(__DIR__);
require_once $basePath . '/bootstrap/autoload.php';

$cssScopes = [
    'home' => ['home', 'homepage'],
    'commerce' => ['store', 'cart', 'order', 'orders', 'wallet', 'inventory', 'commerce', 'economy', 'marketplace', 'product', 'products', 'category', 'categories'],
    'community' => ['forum', 'support', 'help', 'suggest', 'suggestion', 'suggestions', 'proposal', 'proposals', 'reward', 'rewards', 'vote', 'votes', 'voting', 'game', 'games', 'news', 'article', 'announcement', 'announcements', 'application', 'applications'],
    'account' => ['profile', 'auth', 'notification', 'notifications', 'message', 'messages', 'login', 'register'],
    'servers' => ['server', 'servers', 'player', 'players', 'activity'],
];
$bundleNames = ['admin', ...array_keys($cssScopes)];

/** Return the scoped page bundle for a selector list, or null for shared rules. */
function cssScopeForSelector(string $selectorList, array $scopes): ?string
{
    $selectors = explode(',', $selectorList);
    $foundScope = null;
    foreach ($selectors as $selector) {
        $selectorScopes = [];
        if (preg_match('/\.admin(?:[-_][a-zA-Z0-9_-]*|\b)/', $selector) === 1) {
            $selectorScopes[] = 'admin';
        }
        foreach ($scopes as $scope => $prefixes) {
            foreach ($prefixes as $prefix) {
                if (preg_match('/\.' . preg_quote($prefix, '/') . '(?:[-_][a-zA-Z0-9_-]*|\b)/i', $selector) === 1) {
                    $selectorScopes[] = $scope;
                    break;
                }
            }
        }
        $selectorScopes = array_values(array_unique($selectorScopes));
        if (count($selectorScopes) !== 1) { return null; }
        if ($foundScope !== null && $foundScope !== $selectorScopes[0]) { return null; }
        $foundScope = $selectorScopes[0];
    }
    return $foundScope;
}

/** Build a shared fallback and complete route bundles while retaining source cascade order. */
function splitCssByScope(string $css, array $scopes, array $bundleNames): array
{
    $shared = '';
    $bundles = array_fill_keys($bundleNames, '');
    $length = strlen($css);
    $position = 0;

    while ($position < $length) {
        $start = $position;
        $opening = null;
        $semicolon = null;
        $quote = null;
        for ($index = $position; $index < $length; $index++) {
            $char = $css[$index];
            $next = $css[$index + 1] ?? '';
            if ($quote !== null) {
                if ($char === '\\') { $index++; continue; }
                if ($char === $quote) { $quote = null; }
                continue;
            }
            if ($char === '/' && $next === '*') {
                $endComment = strpos($css, '*/', $index + 2);
                $index = $endComment === false ? $length : $endComment + 1;
                continue;
            }
            if ($char === '"' || $char === "'") { $quote = $char; continue; }
            if ($char === '{') { $opening = $index; break; }
            if ($char === ';') { $semicolon = $index; break; }
        }
        if ($semicolon !== null && ($opening === null || $semicolon < $opening)) {
            $statement = substr($css, $start, $semicolon - $start + 1);
            $shared .= $statement;
            foreach ($bundles as &$bundle) { $bundle .= $statement; }
            unset($bundle);
            $position = $semicolon + 1;
            continue;
        }
        if ($opening === null) {
            $tail = substr($css, $start);
            $shared .= $tail;
            foreach ($bundles as &$bundle) { $bundle .= $tail; }
            unset($bundle);
            break;
        }

        $depth = 1;
        $quote = null;
        $closing = null;
        for ($index = $opening + 1; $index < $length; $index++) {
            $char = $css[$index];
            $next = $css[$index + 1] ?? '';
            if ($quote !== null) {
                if ($char === '\\') { $index++; continue; }
                if ($char === $quote) { $quote = null; }
                continue;
            }
            if ($char === '/' && $next === '*') {
                $endComment = strpos($css, '*/', $index + 2);
                $index = $endComment === false ? $length : $endComment + 1;
                continue;
            }
            if ($char === '"' || $char === "'") { $quote = $char; continue; }
            if ($char === '{') { $depth++; continue; }
            if ($char === '}' && --$depth === 0) { $closing = $index; break; }
        }
        if ($closing === null) {
            $tail = substr($css, $start);
            $shared .= $tail;
            foreach ($bundles as &$bundle) { $bundle .= $tail; }
            unset($bundle);
            break;
        }

        $prelude = substr($css, $start, $opening - $start);
        $header = trim($prelude);
        $body = substr($css, $opening + 1, $closing - $opening - 1);
        $rule = substr($css, $start, $closing - $start + 1);
        if (preg_match('/^@(media|supports|container|layer|document|starting-style)\b/i', $header) === 1) {
            [$nestedShared, $nestedBundles] = splitCssByScope($body, $scopes, $bundleNames);
            if ($nestedShared !== '') { $shared .= $prelude . '{' . $nestedShared . '}'; }
            foreach ($bundles as $name => &$bundle) {
                if (($nestedBundles[$name] ?? '') !== '') { $bundle .= $prelude . '{' . $nestedBundles[$name] . '}'; }
            }
            unset($bundle);
        } elseif (str_starts_with($header, '@')) {
            $shared .= $rule;
            foreach ($bundles as &$bundle) { $bundle .= $rule; }
            unset($bundle);
        } else {
            $scope = cssScopeForSelector($header, $scopes);
            if ($scope === null) {
                $shared .= $rule;
                foreach ($bundles as &$bundle) { $bundle .= $rule; }
                unset($bundle);
            } else {
                $bundles[$scope] .= $rule;
            }
        }
        $position = $closing + 1;
    }

    return [$shared, $bundles];
}

$checkOnly = in_array('--check', $argv, true);
$hasError = false;
$jobs = [];
foreach ([
    ['source' => 'app.css', 'prefix' => 'app'],
    ['source' => 'public-showcase-design.css', 'prefix' => 'public-showcase'],
] as $asset) {
    $sourcePath = $basePath . '/resources/styles/' . $asset['source'];
    if (!is_file($sourcePath)) {
        fwrite(STDERR, "Missing CSS source: {$asset['source']}\n");
        $hasError = true;
        continue;
    }
    $source = file_get_contents($sourcePath);
    if ($source === false) {
        fwrite(STDERR, "Unable to read CSS source: {$asset['source']}\n");
        $hasError = true;
        continue;
    }
    [$shared, $bundles] = splitCssByScope($source, $cssScopes, $bundleNames);
    $jobs[] = [$asset['source'], CssMinifier::minify($shared) . "\n", strlen($source)];
    foreach ($bundles as $scope => $bundle) {
        if ($asset['prefix'] === 'public-showcase' && !in_array($scope, ['home', 'commerce', 'community'], true)) { continue; }
        $name = $scope === 'admin' && $asset['prefix'] === 'app'
            ? 'app-admin.css'
            : $asset['prefix'] . '-' . $scope . '.css';
        $jobs[] = [$name, CssMinifier::minify($bundle) . "\n", strlen($bundle)];
    }
}

foreach ($jobs as [$filename, $built, $before]) {
    $outputPath = $basePath . '/public/assets/' . $filename;
    if ($checkOnly) {
        $current = is_file($outputPath) ? file_get_contents($outputPath) : false;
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
    $after = strlen($built);
    $reduction = $before > 0 ? (1 - ($after / $before)) * 100 : 0;
    printf("%s: %s bytes -> %s bytes (%.1f%% smaller)\n", $checkOnly ? 'OK' : 'Built', $filename, number_format($after), $reduction);
}

exit($hasError ? 1 : 0);
