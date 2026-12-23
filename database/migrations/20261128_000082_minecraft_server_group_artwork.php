<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;
use Warext\MinecraftWeb\Database\SchemaInspector;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20261128_000082_minecraft_server_group_artwork';
    }

    public function up(PDO $pdo): void
    {
        if (
            SchemaInspector::hasTable($pdo, 'minecraft_server_groups')
            && !SchemaInspector::hasColumn($pdo, 'minecraft_server_groups', 'image_url')
        ) {
            $pdo->exec(
                'ALTER TABLE minecraft_server_groups
                 ADD COLUMN image_url VARCHAR(500) NULL AFTER name'
            );
        }
    }
};
