<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20260927_000017_admin_completion';
    }

    public function up(PDO $pdo): void
    {
        $permission = $pdo->prepare(
            'INSERT IGNORE INTO permissions (permission_key, description) VALUES (?, ?)'
        );
        foreach ([
            ['audit.view', 'View administrative audit history.'],
            ['system.manage', 'View health/logs and manage module configuration.'],
            ['settings.manage', 'Manage safe site and theme settings.'],
        ] as $row) {
            $permission->execute($row);
        }

        $pdo->exec(
            "INSERT IGNORE INTO role_permissions (role_id, permission_id)
             SELECT r.id, p.id
             FROM roles r
             CROSS JOIN permissions p
             WHERE r.role_key = 'administrator'
               AND p.permission_key IN ('audit.view', 'system.manage', 'settings.manage')"
        );

        $module = $pdo->prepare(
            'INSERT IGNORE INTO modules (module_key, name, version, enabled, metadata)
             VALUES (?, ?, ?, 1, ?)'
        );
        foreach ([
            ['auth', 'Accounts & RBAC', '1.0', '{"stage":2}'],
            ['minecraft', 'Minecraft Core', '1.0', '{"stage":5}'],
            ['store', 'Store & Orders', '1.0', '{"stage":6}'],
            ['wallet', 'Wallet & Payments', '1.0', '{"stage":9}'],
            ['content', 'Content', '1.0', '{"stage":13}'],
            ['applications', 'Applications', '1.0', '{"edition":"free"}'],
            ['notifications', 'Notifications & Integrations', '1.0', '{"stage":17}'],
            ['api', 'API v1', '1.0', '{"stage":18}'],
        ] as $row) {
            $module->execute($row);
        }

        $setting = $pdo->prepare(
            'INSERT IGNORE INTO settings (setting_group, setting_key, setting_value)
             VALUES (?, ?, ?)'
        );
        foreach ([
            ['admin', 'dashboard_recent_limit', '8'],
            ['admin', 'log_view_limit', '200'],
        ] as $row) {
            $setting->execute($row);
        }
    }
};
