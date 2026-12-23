<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;
use Warext\MinecraftWeb\Database\SchemaInspector;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20261120_000081_inventory_upgrade_compatibility';
    }

    public function up(PDO $pdo): void
    {
        if (!SchemaInspector::hasTable($pdo, 'user_inventory_items')) {
            $inventoryMigration = require __DIR__ . '/20260925_000009_delivery_inventory.php';
            $inventoryMigration->up($pdo);
        }
        if (!SchemaInspector::hasTable($pdo, 'user_inventory_items')) {
            throw new \RuntimeException('The user inventory table could not be created safely.');
        }

        foreach ([
            ['order_id', 'BIGINT UNSIGNED NULL'],
            ['order_item_id', 'BIGINT UNSIGNED NULL'],
            ['source_type', "VARCHAR(32) NOT NULL DEFAULT 'order'"],
            ['source_id', 'BIGINT UNSIGNED NULL'],
            ['source_key', 'VARCHAR(190) NULL'],
        ] as [$column, $definition]) {
            SchemaInspector::ensureColumn($pdo, 'user_inventory_items', $column, $definition);
        }

        SchemaInspector::ensureColumnType(
            $pdo,
            'user_inventory_items',
            'order_id',
            'bigint unsigned',
            true,
            'BIGINT UNSIGNED NULL'
        );
        SchemaInspector::ensureColumnType(
            $pdo,
            'user_inventory_items',
            'order_item_id',
            'bigint unsigned',
            true,
            'BIGINT UNSIGNED NULL'
        );
        SchemaInspector::ensureIndex(
            $pdo,
            'user_inventory_items',
            'uq_inventory_source_key',
            ['source_key'],
            true
        );
        SchemaInspector::ensureIndex(
            $pdo,
            'user_inventory_items',
            'idx_inventory_source',
            ['source_type', 'source_id', 'id']
        );

        if (SchemaInspector::hasColumn($pdo, 'user_inventory_items', 'order_id')
            && SchemaInspector::hasColumn($pdo, 'user_inventory_items', 'order_item_id')
            && SchemaInspector::hasColumn($pdo, 'user_inventory_items', 'source_type')
            && SchemaInspector::hasColumn($pdo, 'user_inventory_items', 'source_id')
            && SchemaInspector::hasColumn($pdo, 'user_inventory_items', 'source_key')) {
            $pdo->exec(
                "UPDATE user_inventory_items
                 SET source_type = COALESCE(source_type, 'order'),
                     source_id = COALESCE(source_id, order_id),
                     source_key = CONCAT('order-item:', order_item_id)
                 WHERE source_key IS NULL
                   AND order_id IS NOT NULL
                   AND order_item_id IS NOT NULL"
            );
        }

    }
};
