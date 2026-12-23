<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string { return '20261029_000032_demo_catalog_visuals'; }

    public function up(PDO $pdo): void
    {
        $pdo->prepare(
            'INSERT IGNORE INTO store_categories (name, slug, description, is_active, sort_order)
             VALUES (?, ?, ?, 1, ?)'
        )->execute(['Rütbeler', 'rutbeler', 'Topluluk ve sunucu içi ayrıcalıklar.', 1]);
    }
};
