<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20260923_000005_store_catalog';
    }

    public function up(PDO $pdo): void
    {
        foreach ([
            "CREATE TABLE IF NOT EXISTS store_categories (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                parent_id BIGINT UNSIGNED NULL,
                name VARCHAR(160) NOT NULL,
                slug VARCHAR(160) NOT NULL UNIQUE,
                description TEXT NULL,
                image_url VARCHAR(500) NULL,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                sort_order INT NOT NULL DEFAULT 0,
                seo_title VARCHAR(190) NULL,
                seo_description VARCHAR(320) NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_store_categories_public (is_active, sort_order, name),
                INDEX idx_store_categories_parent (parent_id, sort_order),
                CONSTRAINT fk_store_categories_parent
                    FOREIGN KEY (parent_id) REFERENCES store_categories(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS store_products (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                category_id BIGINT UNSIGNED NOT NULL,
                public_id CHAR(26) NOT NULL UNIQUE,
                sku VARCHAR(120) NULL UNIQUE,
                name VARCHAR(190) NOT NULL,
                slug VARCHAR(190) NOT NULL UNIQUE,
                short_description VARCHAR(500) NULL,
                description LONGTEXT NOT NULL,
                base_price_minor INT UNSIGNED NOT NULL,
                compare_at_minor INT UNSIGNED NULL,
                currency CHAR(3) NOT NULL DEFAULT 'TRY',
                stock_mode VARCHAR(24) NOT NULL DEFAULT 'unlimited',
                stock_quantity INT UNSIGNED NOT NULL DEFAULT 0,
                per_order_limit INT UNSIGNED NULL,
                status VARCHAR(24) NOT NULL DEFAULT 'draft',
                is_featured TINYINT(1) NOT NULL DEFAULT 0,
                seo_title VARCHAR(190) NULL,
                seo_description VARCHAR(320) NULL,
                published_at DATETIME NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_store_products_public (status, is_featured, published_at),
                INDEX idx_store_products_category (category_id, status, created_at),
                CONSTRAINT fk_store_products_category
                    FOREIGN KEY (category_id) REFERENCES store_categories(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS store_product_images (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                product_id BIGINT UNSIGNED NOT NULL,
                image_url VARCHAR(500) NOT NULL,
                alt_text VARCHAR(190) NULL,
                sort_order INT NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_store_product_images (product_id, sort_order, id),
                CONSTRAINT fk_store_product_images_product
                    FOREIGN KEY (product_id) REFERENCES store_products(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS store_campaigns (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                campaign_key VARCHAR(120) NOT NULL UNIQUE,
                name VARCHAR(190) NOT NULL,
                discount_type VARCHAR(32) NOT NULL,
                discount_value INT UNSIGNED NOT NULL,
                starts_at DATETIME NULL,
                ends_at DATETIME NULL,
                enabled TINYINT(1) NOT NULL DEFAULT 1,
                priority INT NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_store_campaigns_active (enabled, starts_at, ends_at, priority)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS store_campaign_products (
                campaign_id BIGINT UNSIGNED NOT NULL,
                product_id BIGINT UNSIGNED NOT NULL,
                PRIMARY KEY (campaign_id, product_id),
                INDEX idx_store_campaign_products_product (product_id, campaign_id),
                CONSTRAINT fk_store_campaign_products_campaign
                    FOREIGN KEY (campaign_id) REFERENCES store_campaigns(id) ON DELETE CASCADE,
                CONSTRAINT fk_store_campaign_products_product
                    FOREIGN KEY (product_id) REFERENCES store_products(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS store_product_server_targets (
                product_id BIGINT UNSIGNED NOT NULL,
                server_id BIGINT UNSIGNED NOT NULL,
                PRIMARY KEY (product_id, server_id),
                INDEX idx_store_product_server_target_server (server_id, product_id),
                CONSTRAINT fk_store_product_target_product
                    FOREIGN KEY (product_id) REFERENCES store_products(id) ON DELETE CASCADE,
                CONSTRAINT fk_store_product_target_server
                    FOREIGN KEY (server_id) REFERENCES minecraft_servers(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS store_product_commands (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                product_id BIGINT UNSIGNED NOT NULL,
                command_text VARCHAR(1000) NOT NULL,
                sort_order INT NOT NULL DEFAULT 0,
                enabled TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_store_product_command_order (product_id, sort_order, id),
                INDEX idx_store_product_commands_product (product_id, enabled, sort_order),
                CONSTRAINT fk_store_product_commands_product
                    FOREIGN KEY (product_id) REFERENCES store_products(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        ] as $sql) {
            $pdo->exec($sql);
        }

        $permission = $pdo->prepare(
            'INSERT IGNORE INTO permissions (permission_key, description) VALUES (?, ?)'
        );
        $permission->execute([
            'store.catalog.manage',
            'Manage store categories, products, campaigns, stock, targets and delivery commands',
        ]);

        $pdo->exec(
            "INSERT IGNORE INTO role_permissions (role_id, permission_id)
             SELECT r.id, p.id
             FROM roles r
             CROSS JOIN permissions p
             WHERE r.role_key = 'administrator'
               AND p.permission_key = 'store.catalog.manage'"
        );
    }
};
