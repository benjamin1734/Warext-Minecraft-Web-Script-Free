<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;
use Warext\MinecraftWeb\Database\SchemaInspector;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20260925_000008_payments';
    }

    public function up(PDO $pdo): void
    {
        foreach ([
            "CREATE TABLE IF NOT EXISTS payment_gateways (
                gateway_key VARCHAR(64) PRIMARY KEY,
                display_name VARCHAR(120) NOT NULL,
                enabled TINYINT(1) NOT NULL DEFAULT 0,
                environment VARCHAR(16) NOT NULL DEFAULT 'sandbox',
                public_config JSON NULL,
                encrypted_secrets LONGTEXT NULL,
                updated_by BIGINT UNSIGNED NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                CONSTRAINT fk_payment_gateways_updated_by
                    FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS payment_transactions (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                public_id CHAR(26) NOT NULL UNIQUE,
                order_id BIGINT UNSIGNED NOT NULL,
                user_id BIGINT UNSIGNED NOT NULL,
                gateway_key VARCHAR(64) NOT NULL,
                status VARCHAR(32) NOT NULL DEFAULT 'created',
                amount_minor BIGINT UNSIGNED NOT NULL,
                currency CHAR(3) NOT NULL,
                provider_order_id VARCHAR(190) NULL,
                provider_payment_id VARCHAR(190) NULL,
                provider_token VARCHAR(255) NULL,
                checkout_url VARCHAR(1000) NULL,
                render_mode VARCHAR(16) NOT NULL DEFAULT 'redirect',
                idempotency_key VARCHAR(190) NOT NULL UNIQUE,
                failure_code VARCHAR(120) NULL,
                failure_message VARCHAR(500) NULL,
                metadata JSON NULL,
                initiated_at DATETIME NULL,
                paid_at DATETIME NULL,
                failed_at DATETIME NULL,
                refunded_minor BIGINT UNSIGNED NOT NULL DEFAULT 0,
                refunded_at DATETIME NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_payment_transactions_order (order_id, id),
                INDEX idx_payment_transactions_user (user_id, id),
                INDEX idx_payment_transactions_gateway_status (gateway_key, status, id),
                INDEX idx_payment_transactions_provider_order (gateway_key, provider_order_id),
                INDEX idx_payment_transactions_provider_token (gateway_key, provider_token),
                CONSTRAINT fk_payment_transactions_order
                    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE RESTRICT,
                CONSTRAINT fk_payment_transactions_user
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
                CONSTRAINT fk_payment_transactions_gateway
                    FOREIGN KEY (gateway_key) REFERENCES payment_gateways(gateway_key) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS payment_callbacks (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                payment_transaction_id BIGINT UNSIGNED NULL,
                gateway_key VARCHAR(64) NOT NULL,
                callback_key CHAR(64) NOT NULL UNIQUE,
                provider_event_id VARCHAR(190) NULL,
                signature_valid TINYINT(1) NOT NULL DEFAULT 0,
                payload JSON NULL,
                headers JSON NULL,
                result_status VARCHAR(32) NOT NULL,
                error VARCHAR(500) NULL,
                source_ip VARCHAR(45) NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                retain_until DATETIME NOT NULL,
                INDEX idx_payment_callbacks_transaction (payment_transaction_id, id),
                INDEX idx_payment_callbacks_retention (retain_until),
                INDEX idx_payment_callbacks_gateway_time (gateway_key, created_at),
                CONSTRAINT fk_payment_callbacks_transaction
                    FOREIGN KEY (payment_transaction_id) REFERENCES payment_transactions(id) ON DELETE SET NULL,
                CONSTRAINT fk_payment_callbacks_gateway
                    FOREIGN KEY (gateway_key) REFERENCES payment_gateways(gateway_key) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS payment_refunds (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                public_id CHAR(26) NOT NULL UNIQUE,
                payment_transaction_id BIGINT UNSIGNED NOT NULL,
                amount_minor BIGINT UNSIGNED NOT NULL,
                currency CHAR(3) NOT NULL,
                status VARCHAR(32) NOT NULL DEFAULT 'pending',
                provider_refund_id VARCHAR(190) NULL,
                actor_user_id BIGINT UNSIGNED NOT NULL,
                reason VARCHAR(500) NOT NULL,
                idempotency_key VARCHAR(190) NOT NULL UNIQUE,
                failure_code VARCHAR(120) NULL,
                failure_message VARCHAR(500) NULL,
                metadata JSON NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                completed_at DATETIME NULL,
                CONSTRAINT fk_payment_refunds_transaction
                    FOREIGN KEY (payment_transaction_id) REFERENCES payment_transactions(id) ON DELETE RESTRICT,
                CONSTRAINT fk_payment_refunds_actor
                    FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        ] as $sql) {
            $pdo->exec($sql);
        }

        $pdo->exec(
            "INSERT IGNORE INTO payment_gateways
                (gateway_key, display_name, enabled, environment, public_config)
             VALUES
                ('iyzico', 'iyzico', 0, 'sandbox', JSON_OBJECT())"
        );

        SchemaInspector::ensureColumn($pdo, 'orders', 'refunded_minor', 'BIGINT UNSIGNED NOT NULL DEFAULT 0 AFTER total_minor');
        SchemaInspector::ensureColumn($pdo, 'orders', 'refunded_at', 'DATETIME NULL AFTER completed_at');

        $permission = $pdo->prepare(
            'INSERT IGNORE INTO permissions (permission_key, description) VALUES (?, ?)'
        );
        $permission->execute([
            'payments.manage',
            'Configure payment gateways and issue audited refunds',
        ]);

        $pdo->exec(
            "INSERT IGNORE INTO role_permissions (role_id, permission_id)
             SELECT r.id, p.id
             FROM roles r
             CROSS JOIN permissions p
             WHERE r.role_key = 'administrator'
               AND p.permission_key = 'payments.manage'"
        );
    }
};
