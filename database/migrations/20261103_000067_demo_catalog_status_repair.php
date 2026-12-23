<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20261103_000067_demo_catalog_status_repair';
    }

    public function up(PDO $pdo): void
    {
        $pdo->exec(
            "UPDATE store_products
             SET status = 'active',
                 published_at = CASE
                     WHEN published_at IS NULL OR published_at > UTC_TIMESTAMP()
                     THEN UTC_TIMESTAMP()
                     ELSE published_at
                 END
             WHERE sku LIKE 'WAREXT-DEMO-%'
               AND (status = 'published' OR published_at > UTC_TIMESTAMP())"
        );
    }
};
