<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20261003_000022_theme_studio';
    }

    public function up(PDO $pdo): void
    {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS theme_studio_settings (
                theme_id BIGINT UNSIGNED NOT NULL,
                setting_key VARCHAR(120) NOT NULL,
                published_value TEXT NULL,
                draft_value TEXT NULL,
                has_draft TINYINT(1) NOT NULL DEFAULT 0,
                updated_by BIGINT UNSIGNED NULL,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (theme_id, setting_key),
                INDEX idx_theme_studio_draft (theme_id, has_draft),
                CONSTRAINT fk_theme_studio_theme
                    FOREIGN KEY (theme_id) REFERENCES themes(id) ON DELETE CASCADE,
                CONSTRAINT fk_theme_studio_actor
                    FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }
};
