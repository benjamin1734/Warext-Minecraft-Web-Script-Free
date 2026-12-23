<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20260927_000015_notifications_integrations';
    }

    public function up(PDO $pdo): void
    {
        foreach ([
            "CREATE TABLE IF NOT EXISTS notifications (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id BIGINT UNSIGNED NOT NULL,
                source_user_id BIGINT UNSIGNED NULL,
                event_type VARCHAR(96) NOT NULL,
                title VARCHAR(190) NOT NULL,
                message VARCHAR(500) NOT NULL,
                action_url VARCHAR(500) NULL,
                payload_json JSON NULL,
                idempotency_key VARCHAR(190) NULL,
                read_at DATETIME NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT fk_notifications_user
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                CONSTRAINT fk_notifications_source
                    FOREIGN KEY (source_user_id) REFERENCES users(id) ON DELETE SET NULL,
                UNIQUE KEY uq_notifications_idempotency (idempotency_key),
                INDEX idx_notifications_user_unread (user_id, read_at, created_at, id),
                INDEX idx_notifications_event (event_type, created_at, id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS notification_preferences (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id BIGINT UNSIGNED NOT NULL,
                event_type VARCHAR(96) NOT NULL DEFAULT '*',
                channel VARCHAR(32) NOT NULL,
                enabled TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                CONSTRAINT fk_notification_preferences_user
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                UNIQUE KEY uq_notification_preference (user_id, event_type, channel),
                INDEX idx_notification_preferences_user (user_id, channel, event_type)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS notification_templates (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                event_type VARCHAR(96) NOT NULL,
                channel VARCHAR(32) NOT NULL,
                subject VARCHAR(190) NULL,
                body_text MEDIUMTEXT NOT NULL,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_notification_template (event_type, channel),
                INDEX idx_notification_templates_active (channel, is_active, event_type)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS webhooks (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(160) NOT NULL,
                kind VARCHAR(32) NOT NULL,
                encrypted_url TEXT NOT NULL,
                url_display VARCHAR(255) NOT NULL,
                encrypted_secret TEXT NULL,
                events_json JSON NOT NULL,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                timeout_seconds INT UNSIGNED NOT NULL DEFAULT 10,
                max_attempts INT UNSIGNED NOT NULL DEFAULT 5,
                created_by BIGINT UNSIGNED NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                CONSTRAINT fk_webhooks_creator
                    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
                INDEX idx_webhooks_active (is_active, kind, id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS notification_deliveries (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                notification_id BIGINT UNSIGNED NULL,
                user_id BIGINT UNSIGNED NULL,
                webhook_id BIGINT UNSIGNED NULL,
                channel VARCHAR(32) NOT NULL,
                destination VARCHAR(1000) NOT NULL,
                event_type VARCHAR(96) NOT NULL,
                subject VARCHAR(190) NULL,
                body_text MEDIUMTEXT NOT NULL,
                payload_json JSON NULL,
                idempotency_key VARCHAR(190) NOT NULL,
                status VARCHAR(32) NOT NULL DEFAULT 'pending',
                attempt_count INT UNSIGNED NOT NULL DEFAULT 0,
                max_attempts INT UNSIGNED NOT NULL DEFAULT 5,
                next_attempt_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                response_code INT NULL,
                response_excerpt VARCHAR(1000) NULL,
                last_error VARCHAR(1000) NULL,
                delivered_at DATETIME NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                CONSTRAINT fk_notification_deliveries_notification
                    FOREIGN KEY (notification_id) REFERENCES notifications(id) ON DELETE SET NULL,
                CONSTRAINT fk_notification_deliveries_user
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                CONSTRAINT fk_notification_deliveries_webhook
                    FOREIGN KEY (webhook_id) REFERENCES webhooks(id) ON DELETE CASCADE,
                UNIQUE KEY uq_notification_delivery_idempotency (idempotency_key),
                INDEX idx_notification_deliveries_due (status, next_attempt_at, id),
                INDEX idx_notification_deliveries_user (user_id, created_at, id),
                INDEX idx_notification_deliveries_webhook (webhook_id, created_at, id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        ] as $sql) {
            $pdo->exec($sql);
        }

        $permission = $pdo->prepare(
            'INSERT IGNORE INTO permissions (permission_key, description) VALUES (?, ?)'
        );
        $permission->execute([
            'integrations.manage',
            'Manage notification templates, Discord webhooks and outbound webhooks.',
        ]);

        $pdo->exec(
            "INSERT IGNORE INTO role_permissions (role_id, permission_id)
             SELECT r.id, p.id
             FROM roles r
             JOIN permissions p ON p.permission_key = 'integrations.manage'
             WHERE r.role_key = 'administrator'"
        );

        $template = $pdo->prepare(
            'INSERT IGNORE INTO notification_templates
                (event_type, channel, subject, body_text, is_active)
             VALUES (?, ?, ?, ?, 1)'
        );

        foreach ([
            ['ticket.staff_reply', 'email', 'Destek talebinize yanıt geldi', '{message}'],
            ['ticket.user_reply', 'email', 'Destek talebine kullanıcı yanıt verdi', '{message}'],
            ['ticket.assigned', 'email', 'Bir destek talebi size atandı', '{message}'],
            ['ticket.assignment_changed', 'email', 'Destek talebinizin ataması değişti', '{message}'],
            ['ticket.status_changed', 'email', 'Destek talebinizin durumu değişti', '{message}'],
            ['*', 'discord', null, '**{event_type}**\n{message}'],
            ['*', 'webhook', null, '{message}'],
        ] as $row) {
            $template->execute($row);
        }
    }
};
