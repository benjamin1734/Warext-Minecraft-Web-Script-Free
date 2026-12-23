<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string { return '20261101_000056_demo_catalog_category_refresh'; }

    public function up(PDO $pdo): void
    {
        $categories = [
            'rutbeler' => ['Rütbeler', 'Topluluk ve sunucu içi ayrıcalıklar.', 1],
            'kasalar' => ['Kasalar', 'Sunucu içi ödül ve sürpriz kasaları.', 2],
            'anahtarlar' => ['Anahtarlar', 'Özel kasa anahtarları.', 3],
            'coinler' => ['Coinler', 'Sunucu içi dijital para paketleri.', 4],
        ];
        $upsertCategory = $pdo->prepare(
            'INSERT INTO store_categories (name, slug, description, is_active, sort_order)
             VALUES (?, ?, ?, 1, ?)
             ON DUPLICATE KEY UPDATE slug = VALUES(slug)'
        );
        $findCategory = $pdo->prepare('SELECT id FROM store_categories WHERE slug = ? LIMIT 1');
        $categoryIds = [];
        foreach ($categories as $slug => [$name, $description, $sortOrder]) {
            $upsertCategory->execute([$name, $slug, $description, $sortOrder]);
            $findCategory->execute([$slug]);
            $categoryIds[$slug] = (int) $findCategory->fetchColumn();
        }

        $productCategories = [
            'WAREXT-DEMO-001' => 'rutbeler',
            'WAREXT-DEMO-002' => 'rutbeler',
            'WAREXT-DEMO-003' => 'kasalar',
            'WAREXT-DEMO-004' => 'anahtarlar',
            'WAREXT-DEMO-005' => 'coinler',
        ];
        $updateProduct = $pdo->prepare(
            'UPDATE store_products SET category_id = ? WHERE sku = ? AND sku LIKE \'WAREXT-DEMO-%\' AND (category_id IS NULL OR category_id IN (SELECT id FROM store_categories WHERE slug IN (\'rutbeler\', \'kasalar\', \'anahtarlar\', \'coinler\')))' 
        );
        foreach ($productCategories as $sku => $slug) {
            $categoryId = $categoryIds[$slug] ?? 0;
            if ($categoryId > 0) {
                $updateProduct->execute([$categoryId, $sku]);
            }
        }
    }
};
