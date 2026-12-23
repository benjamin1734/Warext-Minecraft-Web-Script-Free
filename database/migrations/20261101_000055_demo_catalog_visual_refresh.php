<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string { return '20261101_000055_demo_catalog_visual_refresh'; }

    public function up(PDO $pdo): void
    {
        $category = $pdo->prepare(
            'UPDATE store_categories SET name = ?, description = ? WHERE slug = ? AND name IN (?, ?)'
        );
        $category->execute([
            'Rütbeler',
            'Topluluk ve sunucu içi ayrıcalıklar.',
            'rutbeler',
            'RÃ¼tbeler',
            'RÃƒÂ¼tbeler',
        ]);

        $productCopy = $pdo->prepare(
            'UPDATE store_products SET short_description = ? WHERE sku LIKE ? AND short_description IN (?, ?)'
        );
        $productCopy->execute([
            'Sunucu içi dijital ayrıcalık.',
            'WAREXT-DEMO-%',
            'Sunucu iÃ§i dijital ayrÄ±calÄ±k.',
            'Sunucu iÃƒÂ§i dijital ayrÃ„Â±calÃ„Â±k.',
        ]);

        $visuals = [
            'WAREXT-DEMO-001' => '/assets/illustrations/rank-vip.svg',
            'WAREXT-DEMO-002' => '/assets/illustrations/rank-mvp.svg',
            'WAREXT-DEMO-003' => '/assets/illustrations/crate-legendary.svg',
            'WAREXT-DEMO-004' => '/assets/illustrations/key-legendary.svg',
            'WAREXT-DEMO-005' => '/assets/illustrations/coin-stack.svg',
        ];
        $image = $pdo->prepare(
            'UPDATE store_product_images i
             INNER JOIN store_products p ON p.id = i.product_id
             SET i.image_url = ?, i.alt_text = p.name
             WHERE p.sku = ? AND p.sku LIKE \'WAREXT-DEMO-%\' AND i.sort_order = 0
               AND i.image_url IN (?, ?, ?)'
        );
        foreach ($visuals as $sku => $url) {
            $image->execute([
                $url,
                $sku,
                '/assets/illustrations/crates.svg',
                '/assets/illustrations/ranks.svg',
                '/assets/illustrations/coins.svg',
            ]);
        }
    }
};
