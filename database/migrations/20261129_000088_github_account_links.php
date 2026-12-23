<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20261129_000088_github_account_links';
    }

    public function up(PDO $pdo): void
    {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS user_social_accounts (
                user_id BIGINT UNSIGNED NOT NULL,
                provider_key VARCHAR(32) NOT NULL,
                provider_subject VARCHAR(255) NOT NULL,
                email VARCHAR(254) NOT NULL,
                display_name VARCHAR(100) NOT NULL DEFAULT '',
                linked_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (user_id, provider_key),
                UNIQUE KEY uq_user_social_provider_subject (provider_key, provider_subject),
                CONSTRAINT fk_user_social_accounts_user
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }
};
