<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20261129_000101_public_server_addresses';
    }

    public function up(PDO $pdo): void
    {
        $check = $pdo->prepare(
            'SELECT COUNT(*)
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND COLUMN_NAME = ?'
        );
        $check->execute(['minecraft_servers', 'public_address']);
        if ((int) $check->fetchColumn() === 0) {
            $pdo->exec(
                'ALTER TABLE minecraft_servers
                 ADD COLUMN public_address VARCHAR(255) NULL AFTER host'
            );
        }

        $root = dirname(__DIR__, 2);
        $manifestPath = $root . '/themes/nameless-revamp/theme.json';
        if (!is_file($manifestPath)) { $manifestPath = $root . '/themes/default/theme.json'; }
        $manifestHash = is_file($manifestPath) ? hash_file('sha256', $manifestPath) : false;
        if (!is_string($manifestHash)) {
            throw new RuntimeException('NamelessMC theme manifest is missing or unreadable.');
        }

        $pdo->prepare(
            "UPDATE themes
             SET package_version = ?, package_path = ?, manifest_hash = ?
             WHERE theme_key = ? AND is_system = 1"
        )->execute(['1.0.16', 'themes/nameless-revamp', $manifestHash, 'nameless-revamp']);
    }
};
