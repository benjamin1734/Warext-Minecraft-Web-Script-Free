<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20260923_000006_cart_order_core';
    }

    public function up(PDO $pdo): void
    {
        foreach ([
            "CREATE TABLE IF NOT EXISTS shopping_carts (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id BIGINT UNSIGNED NOT NULL UNIQUE,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                CONSTRAINT fk_shopping_carts_user
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS shopping_cart_items (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                cart_id BIGINT UNSIGNED NOT NULL,
                product_id BIGINT UNSIGNED NOT NULL,
                quantity INT UNSIGNED NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_shopping_cart_product (cart_id, product_id),
                INDEX idx_shopping_cart_items_product (product_id),
                CONSTRAINT fk_shopping_cart_items_cart
                    FOREIGN KEY (cart_id) REFERENCES shopping_carts(id) ON DELETE CASCADE,
                CONSTRAINT fk_shopping_cart_items_product
                    FOREIGN KEY (product_id) REFERENCES store_products(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS orders (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                public_id CHAR(26) NOT NULL UNIQUE,
                order_number VARCHAR(40) NOT NULL UNIQUE,
                user_id BIGINT UNSIGNED NOT NULL,
                status VARCHAR(32) NOT NULL DEFAULT 'pending_payment',
                currency CHAR(3) NOT NULL,
                subtotal_minor BIGINT UNSIGNED NOT NULL,
                discount_minor BIGINT UNSIGNED NOT NULL DEFAULT 0,
                total_minor BIGINT UNSIGNED NOT NULL,
                minecraft_username_snapshot VARCHAR(16) NULL,
                delivery_handoff_at DATETIME NULL,
                paid_at DATETIME NULL,
                cancelled_at DATETIME NULL,
                completed_at DATETIME NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_orders_user (user_id, id),
                INDEX idx_orders_status (status, id),
                CONSTRAINT fk_orders_user
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS order_items (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                order_id BIGINT UNSIGNED NOT NULL,
                product_id BIGINT UNSIGNED NULL,
                product_public_id_snapshot CHAR(26) NOT NULL,
                product_name_snapshot VARCHAR(190) NOT NULL,
                product_slug_snapshot VARCHAR(190) NOT NULL,
                sku_snapshot VARCHAR(120) NULL,
                category_name_snapshot VARCHAR(160) NOT NULL,
                unit_price_minor INT UNSIGNED NOT NULL,
                quantity INT UNSIGNED NOT NULL,
                line_total_minor INT UNSIGNED NOT NULL,
                server_targets_snapshot JSON NOT NULL,
                commands_snapshot JSON NOT NULL,
                product_snapshot JSON NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_order_items_order (order_id, id),
                CONSTRAINT fk_order_items_order
                    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
                CONSTRAINT fk_order_items_product
                    FOREIGN KEY (product_id) REFERENCES store_products(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS order_status_history (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                order_id BIGINT UNSIGNED NOT NULL,
                from_status VARCHAR(32) NULL,
                to_status VARCHAR(32) NOT NULL,
                actor_user_id BIGINT UNSIGNED NULL,
                note VARCHAR(500) NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_order_status_history (order_id, id),
                CONSTRAINT fk_order_status_history_order
                    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
                CONSTRAINT fk_order_status_history_actor
                    FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS order_delivery_handoffs (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                order_id BIGINT UNSIGNED NOT NULL,
                order_item_id BIGINT UNSIGNED NOT NULL,
                server_id BIGINT UNSIGNED NOT NULL,
                command_text VARCHAR(1000) NOT NULL,
                idempotency_key VARCHAR(190) NOT NULL UNIQUE,
                queue_job_id BIGINT UNSIGNED NULL,
                status VARCHAR(24) NOT NULL DEFAULT 'pending',
                error VARCHAR(500) NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                handed_off_at DATETIME NULL,
                INDEX idx_order_delivery_handoffs_order (order_id, status),
                CONSTRAINT fk_order_delivery_handoff_order
                    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
                CONSTRAINT fk_order_delivery_handoff_item
                    FOREIGN KEY (order_item_id) REFERENCES order_items(id) ON DELETE CASCADE,
                CONSTRAINT fk_order_delivery_handoff_server
                    FOREIGN KEY (server_id) REFERENCES minecraft_servers(id) ON DELETE RESTRICT,
                CONSTRAINT fk_order_delivery_handoff_job
                    FOREIGN KEY (queue_job_id) REFERENCES minecraft_delivery_jobs(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        ] as $sql) {
            $pdo->exec($sql);
        }
    }
};
