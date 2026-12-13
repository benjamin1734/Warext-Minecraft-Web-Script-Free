<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;
use Warext\MinecraftWeb\Services\PermissionCatalog;

return new class implements MigrationInterface {
    public function id(): string { return '20261213_000128_language_pack_permissions'; }

    public function up(PDO $pdo): void
    {
        $insert = $pdo->prepare('INSERT INTO permissions (permission_key, description) VALUES (?, ?) ON DUPLICATE KEY UPDATE description = VALUES(description)');
        $insert->execute(['settings.languages.manage', PermissionCatalog::all()['settings.languages.manage']]);
        $pdo->exec("INSERT IGNORE INTO role_permissions (role_id, permission_id)
            SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
            WHERE p.permission_key = 'settings.languages.manage'
              AND (LOWER(r.role_key) IN ('administrator','admin') OR LOWER(r.name) = 'administrator')");
    }
};
