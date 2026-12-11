<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;
use Warext\MinecraftWeb\Services\PermissionCatalog;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20261211_000125_administrator_role_repair';
    }

    public function up(PDO $pdo): void
    {
        $insertPermission = $pdo->prepare(
            'INSERT INTO permissions (permission_key, description) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE description = VALUES(description)'
        );
        foreach (PermissionCatalog::all() as $key => $description) {
            $insertPermission->execute([$key, $description]);
        }

        // Older installations may use a noncanonical role_key while retaining
        // the built-in Administrator display name. Repair both representations.
        $pdo->exec(
            "INSERT IGNORE INTO role_permissions (role_id, permission_id)
             SELECT r.id, p.id
             FROM roles r
             CROSS JOIN permissions p
             WHERE LOWER(r.role_key) IN ('administrator', 'admin')
                OR LOWER(r.name) = 'administrator'"
        );
    }
};
