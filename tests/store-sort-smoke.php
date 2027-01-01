<?php
declare(strict_types=1);

$basePath = dirname(__DIR__);
require_once $basePath . '/bootstrap/autoload.php';

use Warext\MinecraftWeb\Services\Admin\AdminToastLogger;
use Warext\MinecraftWeb\Services\Store\StoreSortService;

$passed = 0;
$failed = 0;
$assert = static function (bool $cond, string $label) use (&$passed, &$failed): void {
    if ($cond) {
        $passed++;
    } else {
        $failed++;
        fwrite(STDERR, "FAIL: {$label}\n");
    }
};

$pdo = new PDO('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('CREATE TABLE store_products (id INTEGER PRIMARY KEY AUTOINCREMENT, category_id INTEGER NOT NULL, name TEXT NOT NULL, slug TEXT NOT NULL UNIQUE, sort_order INTEGER NOT NULL DEFAULT 0)');
$pdo->exec("INSERT INTO store_products (category_id, name, slug, sort_order) VALUES (1, 'A', 'urun-a', 0), (1, 'B', 'urun-b', 1), (1, 'C', 'urun-c', 2)");

$sorter = new StoreSortService($pdo);
$slug1 = $sorter->uniqueProductSlug('Kasa Anahtarı');
$pdo->exec("INSERT INTO store_products (category_id, name, slug, sort_order) VALUES (2, 'Kasa Anahtarı', '{$slug1}', 0)");
$slug2 = $sorter->uniqueProductSlug('Kasa Anahtarı');
$assert($slug1 === 'kasa-anahtari' && $slug2 === 'kasa-anahtari1', 'Free StoreSortService generates unique Turkish-safe slugs');

$sorter->reorderCategoryProducts(1, [3, 1, 2]);
$order = array_map('intval', $pdo->query('SELECT id FROM store_products WHERE category_id = 1 ORDER BY sort_order ASC')->fetchAll(PDO::FETCH_COLUMN));
$assert($order === [3, 1, 2], 'Free StoreSortService persists category product order');

$logger = new AdminToastLogger($basePath);
$err = $logger->fail('free.smoke', 'Test', ['token' => 'secret']);
$assert($err['ok'] === false && str_starts_with($err['error_code'], 'ERR-'), 'Free AdminToastLogger emits ERR- code');

echo "Free Store Sort smoke tests: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
