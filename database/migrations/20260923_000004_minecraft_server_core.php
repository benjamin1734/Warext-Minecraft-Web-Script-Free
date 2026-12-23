<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20260923_000004_minecraft_server_core';
    }

    public function up(PDO $pdo): void
    {
        foreach ([
            "CREATE TABLE IF NOT EXISTS minecraft_server_groups (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                group_key VARCHAR(80) NOT NULL UNIQUE,
                name VARCHAR(120) NOT NULL,
                sort_order INT NOT NULL DEFAULT 0,
                enabled TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS minecraft_servers (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                group_id BIGINT UNSIGNED NULL,
                public_id CHAR(26) NOT NULL UNIQUE,
                name VARCHAR(120) NOT NULL,
                slug VARCHAR(120) NOT NULL UNIQUE,
                host VARCHAR(255) NOT NULL,
                port SMALLINT UNSIGNED NOT NULL DEFAULT 25565,
                rcon_port SMALLINT UNSIGNED NOT NULL DEFAULT 25575,
                rcon_password_encrypted TEXT NOT NULL,
                provider VARCHAR(32) NOT NULL DEFAULT 'rcon',
                enabled TINYINT(1) NOT NULL DEFAULT 1,
                is_public TINYINT(1) NOT NULL DEFAULT 1,
                is_primary TINYINT(1) NOT NULL DEFAULT 0,
                timeout_ms INT UNSIGNED NOT NULL DEFAULT 3000,
                health_status VARCHAR(24) NOT NULL DEFAULT 'unknown',
                last_checked_at DATETIME NULL,
                last_latency_ms INT UNSIGNED NULL,
                last_error VARCHAR(500) NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_mc_servers_public (enabled, is_public, is_primary),
                INDEX idx_mc_servers_group (group_id, enabled),
                CONSTRAINT fk_mc_servers_group
                    FOREIGN KEY (group_id) REFERENCES minecraft_server_groups(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS minecraft_server_health_checks (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                server_id BIGINT UNSIGNED NOT NULL,
                status VARCHAR(24) NOT NULL,
                latency_ms INT UNSIGNED NULL,
                response_excerpt VARCHAR(500) NULL,
                error VARCHAR(500) NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_mc_health_server_time (server_id, created_at),
                CONSTRAINT fk_mc_health_server
                    FOREIGN KEY (server_id) REFERENCES minecraft_servers(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS minecraft_delivery_jobs (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                public_id CHAR(26) NOT NULL UNIQUE,
                server_id BIGINT UNSIGNED NOT NULL,
                command_text VARCHAR(1000) NOT NULL,
                idempotency_key VARCHAR(190) NOT NULL UNIQUE,
                payload LONGTEXT NOT NULL,
                status VARCHAR(24) NOT NULL DEFAULT 'queued',
                attempts INT UNSIGNED NOT NULL DEFAULT 0,
                max_attempts INT UNSIGNED NOT NULL DEFAULT 3,
                available_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                locked_at DATETIME NULL,
                completed_at DATETIME NULL,
                last_error VARCHAR(500) NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_mc_jobs_queue (status, available_at, locked_at),
                INDEX idx_mc_jobs_server (server_id, created_at),
                CONSTRAINT fk_mc_jobs_server
                    FOREIGN KEY (server_id) REFERENCES minecraft_servers(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS minecraft_delivery_attempts (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                job_id BIGINT UNSIGNED NOT NULL,
                attempt_no INT UNSIGNED NOT NULL,
                command_hash CHAR(64) NOT NULL,
                response_excerpt VARCHAR(500) NULL,
                success TINYINT(1) NOT NULL DEFAULT 0,
                duration_ms INT UNSIGNED NULL,
                error VARCHAR(500) NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uq_mc_attempt_job_no (job_id, attempt_no),
                INDEX idx_mc_attempt_success (success, created_at),
                CONSTRAINT fk_mc_attempt_job
                    FOREIGN KEY (job_id) REFERENCES minecraft_delivery_jobs(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        ] as $sql) {
            $pdo->exec($sql);
        }

        $permission = $pdo->prepare(
            'INSERT IGNORE INTO permissions (permission_key, description) VALUES (?, ?)'
        );
        foreach ([
            ['minecraft.servers.manage', 'Manage Minecraft server connections and health checks'],
            ['minecraft.commands.manage', 'Manage Minecraft delivery commands and queue'],
        ] as $row) {
            $permission->execute($row);
        }

        $pdo->exec(
            "INSERT IGNORE INTO role_permissions (role_id, permission_id)
             SELECT r.id, p.id
             FROM roles r
             CROSS JOIN permissions p
             WHERE r.role_key = 'administrator'
               AND p.permission_key IN ('minecraft.servers.manage', 'minecraft.commands.manage')"
        );
    }
};
