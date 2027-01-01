<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20270101_000137_default_theme_moderna';
    }

    public function up(PDO $pdo): void
    {
        $root = dirname(__DIR__, 2);
        $manifestPath = $root . '/themes/default/theme.json';
        $manifestHash = is_file($manifestPath) ? hash_file('sha256', $manifestPath) : '';
        if (!is_string($manifestHash)) {
            $manifestHash = '';
        }

        $qOld = $pdo->prepare('SELECT id FROM themes WHERE theme_key = ? LIMIT 1');
        $qOld->execute(['nameless-revamp']);
        $oldId = (int) ($qOld->fetchColumn() ?: 0);

        $pdo->prepare(
            "INSERT INTO themes
                (theme_key, name, description, is_system, engine_schema_version, package_version, package_path, manifest_hash)
             VALUES (?, ?, ?, 1, 2, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                name = IF(is_system = 1, VALUES(name), name),
                description = IF(is_system = 1, VALUES(description), description),
                is_system = 1,
                engine_schema_version = 2,
                package_version = VALUES(package_version),
                package_path = VALUES(package_path),
                manifest_hash = VALUES(manifest_hash)"
        )->execute([
            'default',
            'Default',
            'Warext varsayılan teması. Açık ve koyu mod destekli modern topluluk teması.',
            '1.1.0',
            'themes/default',
            $manifestHash !== '' ? $manifestHash : null,
        ]);

        $qDef = $pdo->prepare('SELECT id FROM themes WHERE theme_key = ? LIMIT 1');
        $qDef->execute(['default']);
        $defaultId = (int) ($qDef->fetchColumn() ?: 0);

        if ($oldId > 0 && $defaultId > 0 && $oldId !== $defaultId) {
            try {
                $pdo->prepare(
                    'INSERT IGNORE INTO theme_settings (theme_id, setting_key, setting_value)
                     SELECT ?, setting_key, setting_value FROM theme_settings WHERE theme_id = ?'
                )->execute([$defaultId, $oldId]);
            } catch (\Throwable) {
            }
            try {
                $pdo->prepare(
                    'INSERT INTO theme_studio_settings (theme_id, setting_key, published_value, draft_value, has_draft, updated_by)
                     SELECT ?, setting_key, published_value, draft_value, has_draft, updated_by
                     FROM theme_studio_settings WHERE theme_id = ?
                     ON DUPLICATE KEY UPDATE
                        published_value = COALESCE(theme_studio_settings.published_value, VALUES(published_value)),
                        draft_value = COALESCE(theme_studio_settings.draft_value, VALUES(draft_value))'
                )->execute([$defaultId, $oldId]);
            } catch (\Throwable) {
            }
        }

        if ($oldId > 0) {
            $pdo->prepare('DELETE FROM themes WHERE id = ?')->execute([$oldId]);
        }

        $pdo->prepare(
            "UPDATE settings
             SET setting_value = 'default'
             WHERE setting_group = 'appearance'
               AND setting_key IN ('theme', 'recommended_theme')
               AND (setting_value IN ('nameless-revamp', 'dark', '') OR setting_value IS NULL)"
        )->execute();

        $pdo->prepare(
            'INSERT IGNORE INTO settings (setting_group, setting_key, setting_value)
             VALUES (?, ?, ?)'
        )->execute(['appearance', 'theme', 'default']);

        $pdo->prepare(
            'INSERT IGNORE INTO settings (setting_group, setting_key, setting_value)
             VALUES (?, ?, ?)'
        )->execute(['appearance', 'recommended_theme', 'default']);
    }
};
