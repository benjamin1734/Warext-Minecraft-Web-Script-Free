<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20261129_000089_nameless_revamp_default_activation';
    }

    public function up(PDO $pdo): void
    {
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
        )->execute(['1.0.4', 'themes/nameless-revamp', $manifestHash, 'nameless-revamp']);

        // Adopt the new theme for stock installations without overriding a theme
        // explicitly selected by an administrator.
        $pdo->prepare(
            "UPDATE settings
             SET setting_value = 'nameless-revamp'
             WHERE setting_group = 'appearance'
               AND setting_key = 'theme'
               AND setting_value IN ('default', 'dark')"
        )->execute();
    }
};
