<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20261130_000105_admin_access_seed';
    }

    public function up(PDO $pdo): void
    {
        $pdo->prepare(
            'INSERT IGNORE INTO permissions (permission_key, description) VALUES (?, ?)'
        )->execute(['admin.access', 'Access the administration area.']);

        $pdo->exec(
            "INSERT IGNORE INTO role_permissions (role_id, permission_id)
             SELECT r.id, p.id
             FROM roles r
             JOIN permissions p ON p.permission_key = 'admin.access'
             WHERE r.role_key = 'administrator'"
        );
    }
};
