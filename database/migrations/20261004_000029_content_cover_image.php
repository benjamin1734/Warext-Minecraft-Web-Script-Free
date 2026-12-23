<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;
use Warext\MinecraftWeb\Database\SchemaInspector;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20261004_000029_content_cover_image';
    }

    public function up(PDO $pdo): void
    {
        SchemaInspector::ensureColumn($pdo, 'content_posts', 'cover_image_url', 'VARCHAR(500) NULL AFTER excerpt');
    }
};
