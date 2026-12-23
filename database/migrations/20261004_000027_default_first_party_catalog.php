<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20261004_000027_default_first_party_catalog';
    }

    public function up(PDO $pdo): void
    {
        $legacyKeys = ['dark', 'nexus', 'void', 'kingdom', 'horizon'];
        $placeholders = implode(',', array_fill(0, count($legacyKeys), '?'));

        $statement = $pdo->prepare(
            "UPDATE settings
             SET setting_value = 'default'
             WHERE setting_group = 'appearance'
               AND setting_key = 'theme'
               AND setting_value IN (" . $placeholders . ")"
        );
        $statement->execute($legacyKeys);

        $catalog = $pdo->prepare(
            'INSERT INTO settings (setting_group, setting_key, setting_value)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE setting_value = setting_value'
        );
        $catalog->execute(['appearance', 'production_first_party_theme', 'default']);

        $defaultTheme = $pdo->prepare(
            'UPDATE themes
             SET name = ?, description = ?
             WHERE theme_key = ? AND is_system = 1
               AND name IN (?, ?)
               AND (description IS NULL OR description = ? OR description = ?)'
        );
        $defaultTheme->execute([
            'Warext Default',
            'Primary production theme by Warext Studios.',
            'default',
            'Default',
            'Warext Default',
            'Default theme',
            'Primary production theme by Warext Studios.',
        ]);
    }
};
