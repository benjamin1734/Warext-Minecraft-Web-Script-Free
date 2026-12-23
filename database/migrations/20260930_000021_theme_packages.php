<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;
use Warext\MinecraftWeb\Database\SchemaInspector;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20260930_000021_theme_packages';
    }

    public function up(PDO $pdo): void
    {
        SchemaInspector::ensureColumn($pdo, 'themes', 'available_update_json', 'JSON NULL AFTER manifest_hash');

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS theme_history (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                public_id CHAR(26) NOT NULL UNIQUE,
                theme_key VARCHAR(80) NOT NULL,
                action VARCHAR(32) NOT NULL,
                from_version VARCHAR(40) NULL,
                to_version VARCHAR(40) NULL,
                package_name VARCHAR(255) NULL,
                package_sha256 CHAR(64) NULL,
                manifest_json JSON NULL,
                checksums_json JSON NULL,
                backup_path VARCHAR(500) NULL,
                trusted_php TINYINT(1) NOT NULL DEFAULT 0,
                status VARCHAR(32) NOT NULL DEFAULT 'pending',
                actor_user_id BIGINT UNSIGNED NULL,
                error_message VARCHAR(500) NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                completed_at DATETIME NULL,
                rolled_back_at DATETIME NULL,
                INDEX idx_theme_history_key_created (theme_key, created_at, id),
                INDEX idx_theme_history_status_created (status, created_at, id),
                CONSTRAINT fk_theme_history_actor
                    FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }
};
