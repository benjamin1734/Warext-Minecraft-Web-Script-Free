<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;
use Warext\MinecraftWeb\Database\SchemaInspector;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20260930_000020_theme_engine_2_core';
    }

    public function up(PDO $pdo): void
    {
        $hadThemesTable = SchemaInspector::hasTable($pdo, 'themes');
        foreach ([
            'engine_schema_version' => 'SMALLINT UNSIGNED NOT NULL DEFAULT 1 AFTER is_system',
            'package_version' => 'VARCHAR(40) NULL AFTER engine_schema_version',
            'package_path' => 'VARCHAR(255) NULL AFTER package_version',
            'manifest_hash' => 'CHAR(64) NULL AFTER package_path',
        ] as $column => $definition) {
            if ($hadThemesTable) {
                SchemaInspector::ensureColumn($pdo, 'themes', $column, $definition);
            }
        }

        if ($hadThemesTable) {
            $pdo->prepare(
            "UPDATE themes
             SET engine_schema_version = 2,
                 package_version = COALESCE(package_version, ?),
                 package_path = CASE
                    WHEN theme_key = 'default' THEN COALESCE(NULLIF(package_path, ''), 'themes/default')
                    WHEN theme_key = 'dark' THEN COALESCE(NULLIF(package_path, ''), 'themes/dark')
                    ELSE package_path
                 END
             WHERE theme_key IN ('default','dark') AND is_system = 1"
            )->execute(['1.0.1']);
        }

        $setting = $pdo->prepare(
            'INSERT IGNORE INTO settings (setting_group, setting_key, setting_value) VALUES (?, ?, ?)'
        );
        $setting->execute(['appearance', 'theme_engine_version', '2']);

        $permission = $pdo->prepare(
            'INSERT IGNORE INTO permissions (permission_key, description)
             VALUES (?, ?)'
        );
        $permission->execute([
            'themes.manage',
            'Install, preview, activate and manage themes.',
        ]);

        $pdo->exec(
            "INSERT IGNORE INTO role_permissions (role_id, permission_id)
             SELECT r.id, p.id
             FROM roles r
             JOIN permissions p ON p.permission_key = 'themes.manage'
             WHERE r.role_key = 'administrator'"
        );
    }
};
