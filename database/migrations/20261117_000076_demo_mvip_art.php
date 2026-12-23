<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20261117_000076_demo_mvip_art';
    }

    public function up(PDO $pdo): void
    {
        $update = $pdo->prepare(
            'UPDATE store_product_images AS i
             INNER JOIN store_products AS p ON p.id = i.product_id
             SET i.image_url = ?
             WHERE p.sku = ? AND i.image_url = ?'
        );
        $update->execute([
            '/assets/illustrations/rank-mvip-v1.png',
            'WAREXT-DEMO-006',
            '/assets/illustrations/rank-mvp-v4.webp',
        ]);
    }
};
