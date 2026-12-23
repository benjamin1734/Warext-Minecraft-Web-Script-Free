<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;
use Warext\MinecraftWeb\Database\SchemaInspector;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20260925_000009_delivery_inventory';
    }

    public function up(PDO $pdo): void
    {
        SchemaInspector::ensureColumn($pdo, 'store_products', 'delivery_mode', "VARCHAR(24) NOT NULL DEFAULT 'minecraft' AFTER per_order_limit");
        SchemaInspector::ensureColumn($pdo, 'store_products', 'inventory_expiry_days', 'INT UNSIGNED NULL AFTER delivery_mode');
        SchemaInspector::ensureColumn($pdo, 'order_delivery_handoffs', 'delivery_unit', 'INT UNSIGNED NOT NULL DEFAULT 1 AFTER order_item_id');

        foreach ([
            "CREATE TABLE IF NOT EXISTS user_inventory_items (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                public_id CHAR(26) NOT NULL UNIQUE,
                user_id BIGINT UNSIGNED NOT NULL,
                order_id BIGINT UNSIGNED NULL,
                order_item_id BIGINT UNSIGNED NULL UNIQUE,
                source_type VARCHAR(32) NOT NULL DEFAULT 'order',
                source_id BIGINT UNSIGNED NULL,
                source_key VARCHAR(190) NULL UNIQUE,
                product_public_id_snapshot CHAR(26) NOT NULL,
                product_name_snapshot VARCHAR(190) NOT NULL,
                sku_snapshot VARCHAR(120) NULL,
                product_snapshot JSON NOT NULL,
                server_restrictions_snapshot JSON NOT NULL,
                commands_snapshot JSON NOT NULL,
                quantity_total INT UNSIGNED NOT NULL,
                quantity_available INT UNSIGNED NOT NULL,
                status VARCHAR(24) NOT NULL DEFAULT 'available',
                expires_at DATETIME NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_inventory_user_status (user_id, status, id),
                INDEX idx_inventory_order (order_id, id),
                INDEX idx_inventory_source (source_type, source_id, id),
                CONSTRAINT fk_inventory_user
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
                CONSTRAINT fk_inventory_order
                    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE RESTRICT,
                CONSTRAINT fk_inventory_order_item
                    FOREIGN KEY (order_item_id) REFERENCES order_items(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS inventory_claims (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                public_id CHAR(26) NOT NULL UNIQUE,
                inventory_item_id BIGINT UNSIGNED NOT NULL,
                user_id BIGINT UNSIGNED NOT NULL,
                quantity INT UNSIGNED NOT NULL,
                minecraft_username_snapshot VARCHAR(16) NOT NULL,
                status VARCHAR(24) NOT NULL DEFAULT 'queued',
                idempotency_key VARCHAR(190) NOT NULL UNIQUE,
                last_error VARCHAR(500) NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                completed_at DATETIME NULL,
                cancelled_at DATETIME NULL,
                INDEX idx_inventory_claim_user (user_id, id),
                INDEX idx_inventory_claim_status (status, id),
                CONSTRAINT fk_inventory_claim_item
                    FOREIGN KEY (inventory_item_id) REFERENCES user_inventory_items(id) ON DELETE RESTRICT,
                CONSTRAINT fk_inventory_claim_user
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS inventory_claim_handoffs (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                claim_id BIGINT UNSIGNED NOT NULL,
                delivery_unit INT UNSIGNED NOT NULL DEFAULT 1,
                server_id BIGINT UNSIGNED NOT NULL,
                command_text VARCHAR(1000) NOT NULL,
                queue_job_id BIGINT UNSIGNED NOT NULL,
                idempotency_key VARCHAR(190) NOT NULL UNIQUE,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_inventory_claim_handoffs_claim (claim_id, id),
                CONSTRAINT fk_inventory_claim_handoff_claim
                    FOREIGN KEY (claim_id) REFERENCES inventory_claims(id) ON DELETE CASCADE,
                CONSTRAINT fk_inventory_claim_handoff_server
                    FOREIGN KEY (server_id) REFERENCES minecraft_servers(id) ON DELETE RESTRICT,
                CONSTRAINT fk_inventory_claim_handoff_job
                    FOREIGN KEY (queue_job_id) REFERENCES minecraft_delivery_jobs(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        ] as $sql) {
            $pdo->exec($sql);
        }

        $permission = $pdo->prepare(
            'INSERT IGNORE INTO permissions (permission_key, description) VALUES (?, ?)'
        );
        $permission->execute([
            'delivery.manage',
            'Inspect, retry and cancel product delivery and inventory claims',
        ]);

        $pdo->exec(
            "INSERT IGNORE INTO role_permissions (role_id, permission_id)
             SELECT r.id, p.id
             FROM roles r
             CROSS JOIN permissions p
             WHERE r.role_key = 'administrator'
               AND p.permission_key = 'delivery.manage'"
        );
    }
};
