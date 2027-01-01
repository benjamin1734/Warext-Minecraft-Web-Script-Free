<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20270101_000140_default_theme_v122';
    }

    public function up(PDO $pdo): void
    {
        $root = dirname(__DIR__, 2);
        $manifestPath = $root . '/themes/default/theme.json';
        $manifestHash = is_file($manifestPath) ? hash_file('sha256', $manifestPath) : '';
        if (!is_string($manifestHash)) {
            $manifestHash = '';
        }

        $pdo->prepare(
            "UPDATE themes
             SET package_version = ?, manifest_hash = ?, updated_at = UTC_TIMESTAMP()
             WHERE theme_key = 'default'"
        )->execute([
            '1.2.2',
            $manifestHash !== '' ? $manifestHash : null,
        ]);
    }
};
