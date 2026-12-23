<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;
use Warext\MinecraftWeb\Database\SchemaInspector;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20261117_000078_checkout_tax_snapshot';
    }

    public function up(PDO $pdo): void
    {
        SchemaInspector::ensureColumn($pdo, 'orders', 'tax_minor', 'INT UNSIGNED NOT NULL DEFAULT 0');
        SchemaInspector::ensureColumn($pdo, 'orders', 'tax_rate_percent', 'TINYINT UNSIGNED NOT NULL DEFAULT 0');
        SchemaInspector::ensureColumnType($pdo, 'orders', 'total_minor', 'bigint unsigned', false, 'BIGINT UNSIGNED NOT NULL');

        $insert = $pdo->prepare(
            'INSERT IGNORE INTO settings (setting_group, setting_key, setting_value)
             VALUES (\'store\', \'tax_rate_percent\', \'20\')'
        );
        $insert->execute();
    }
};
