<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20260927_000018_backup_update';
    }

    public function up(PDO $pdo): void
    {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS update_history (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                public_id CHAR(26) NOT NULL UNIQUE,
                from_version VARCHAR(40) NOT NULL,
                to_version VARCHAR(40) NOT NULL,
                status VARCHAR(24) NOT NULL DEFAULT 'staged',
                package_name VARCHAR(255) NOT NULL,
                package_sha256 CHAR(64) NOT NULL,
                manifest_json JSON NOT NULL,
                staging_path VARCHAR(500) NOT NULL,
                backup_path VARCHAR(500) NULL,
                started_by BIGINT UNSIGNED NULL,
                error_message VARCHAR(500) NULL,
                staged_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                started_at DATETIME NULL,
                completed_at DATETIME NULL,
                rolled_back_at DATETIME NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_update_history_status_id (status, id),
                INDEX idx_update_history_versions (from_version, to_version, id),
                CONSTRAINT fk_update_history_started_by
                    FOREIGN KEY (started_by) REFERENCES users(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $permission = $pdo->prepare(
            'INSERT IGNORE INTO permissions (permission_key, description) VALUES (?, ?)'
        );
        foreach ([
            ['updates.manage', 'Stage, apply and roll back application updates.'],
            ['backups.manage', 'Create and manage server-side application backups.'],
        ] as $row) {
            $permission->execute($row);
        }

        $pdo->exec(
            "INSERT IGNORE INTO role_permissions (role_id, permission_id)
             SELECT r.id, p.id
             FROM roles r
             CROSS JOIN permissions p
             WHERE r.role_key = 'administrator'
               AND p.permission_key IN ('updates.manage', 'backups.manage')"
        );
    }
};
