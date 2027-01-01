<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;
use Warext\MinecraftWeb\Database\SchemaInspector;

return new class implements MigrationInterface {
    public function id(): string { return '20261231_000129_server_store_catalog'; }

    public function up(PDO $pdo): void
    {
        SchemaInspector::ensureColumn($pdo, 'store_categories', 'server_id', 'BIGINT UNSIGNED NULL');
        SchemaInspector::ensureColumn($pdo, 'store_products', 'sort_order', 'INT NOT NULL DEFAULT 0');
        SchemaInspector::ensureIndex($pdo, 'store_categories', 'idx_store_category_server', ['server_id', 'is_active', 'sort_order']);
        SchemaInspector::ensureIndex($pdo, 'store_products', 'idx_store_product_order', ['category_id', 'sort_order', 'id']);
    }
};
