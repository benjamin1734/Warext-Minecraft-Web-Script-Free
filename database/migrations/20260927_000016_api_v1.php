<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20260927_000016_api_v1';
    }

    public function up(PDO $pdo): void
    {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS api_tokens (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id BIGINT UNSIGNED NOT NULL,
                name VARCHAR(80) NOT NULL,
                selector CHAR(24) NOT NULL,
                token_hash CHAR(64) NOT NULL,
                scopes_json JSON NOT NULL,
                expires_at DATETIME NULL,
                revoked_at DATETIME NULL,
                last_used_at DATETIME NULL,
                last_ip VARCHAR(45) NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                CONSTRAINT fk_api_tokens_user
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                UNIQUE KEY uq_api_tokens_selector (selector),
                INDEX idx_api_tokens_user_active (user_id, revoked_at, expires_at, id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS api_rate_limits (
                token_id BIGINT UNSIGNED PRIMARY KEY,
                window_started_at DATETIME NOT NULL,
                request_count INT UNSIGNED NOT NULL DEFAULT 0,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                CONSTRAINT fk_api_rate_limits_token
                    FOREIGN KEY (token_id) REFERENCES api_tokens(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }
};
