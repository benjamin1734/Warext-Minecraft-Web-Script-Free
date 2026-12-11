<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20261211_000124_granular_permission_repair';
    }

    public function up(PDO $pdo): void
    {
        // Re-run the idempotent catalogue migration to repair installs where the
        // 1.0.11 file update completed but its database migration did not.
        $repair = require __DIR__ . '/20261211_000123_granular_role_permissions.php';
        $repair->up($pdo);
    }
};
