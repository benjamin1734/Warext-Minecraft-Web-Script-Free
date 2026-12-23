<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20261129_000086_discord_role_mappings';
    }

    public function up(PDO $pdo): void
    {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS discord_role_mappings (
                role_key VARCHAR(80) NOT NULL,
                discord_role_id VARCHAR(20) NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (role_key, discord_role_id),
                INDEX idx_discord_role_mappings_discord (discord_role_id),
                CONSTRAINT fk_discord_role_mappings_role
                    FOREIGN KEY (role_key) REFERENCES roles(role_key) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }
};
