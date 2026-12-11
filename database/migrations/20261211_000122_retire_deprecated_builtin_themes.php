<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20261211_000122_retire_deprecated_builtin_themes';
    }

    public function up(PDO $pdo): void
    {
        $retiredKeys = ['dark', 'nexus', 'void', 'kingdom', 'horizon'];
        $placeholders = implode(',', array_fill(0, count($retiredKeys), '?'));

        $settings = $pdo->prepare(
            "UPDATE settings
             SET setting_value = 'default'
             WHERE setting_group = 'appearance'
               AND setting_key IN ('theme', 'recommended_theme')
               AND setting_value IN ({$placeholders})"
        );
        $settings->execute($retiredKeys);

        $themes = $pdo->prepare(
            "DELETE FROM themes
             WHERE is_system = 1 AND theme_key IN ({$placeholders})"
        );
        $themes->execute($retiredKeys);
    }
};
