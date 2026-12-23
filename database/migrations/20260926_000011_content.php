<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;
use Warext\MinecraftWeb\Database\SchemaInspector;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20260926_000011_content';
    }

    public function up(PDO $pdo): void
    {
        SchemaInspector::ensureColumn($pdo, 'pages', 'content_html', 'LONGTEXT NULL AFTER content');
        SchemaInspector::ensureColumn($pdo, 'pages', 'status', "VARCHAR(24) NOT NULL DEFAULT 'published' AFTER page_type");
        SchemaInspector::ensureColumn($pdo, 'pages', 'author_user_id', 'BIGINT UNSIGNED NULL AFTER status');
        SchemaInspector::ensureColumn($pdo, 'pages', 'meta_description', 'VARCHAR(255) NULL AFTER author_user_id');
        SchemaInspector::ensureColumn($pdo, 'pages', 'published_at', 'DATETIME NULL AFTER is_published');
        SchemaInspector::ensureColumn($pdo, 'pages', 'scheduled_at', 'DATETIME NULL AFTER published_at');
        SchemaInspector::ensureIndex($pdo, 'pages', 'idx_pages_status_schedule', ['status', 'scheduled_at']);
        SchemaInspector::ensureForeignKey($pdo, 'pages', 'fk_pages_author', ['author_user_id'], 'users', ['id'], 'SET NULL');

        foreach ([
            "CREATE TABLE IF NOT EXISTS content_news_categories (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(120) NOT NULL,
                slug VARCHAR(160) NOT NULL UNIQUE,
                description VARCHAR(500) NULL,
                sort_order INT NOT NULL DEFAULT 0,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_content_categories_active (is_active, sort_order, id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS content_posts (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                category_id BIGINT UNSIGNED NULL,
                author_user_id BIGINT UNSIGNED NULL,
                slug VARCHAR(180) NOT NULL UNIQUE,
                title VARCHAR(190) NOT NULL,
                excerpt VARCHAR(500) NULL,
                body_html LONGTEXT NOT NULL,
                status VARCHAR(24) NOT NULL DEFAULT 'draft',
                allow_comments TINYINT(1) NOT NULL DEFAULT 1,
                meta_description VARCHAR(255) NULL,
                published_at DATETIME NULL,
                scheduled_at DATETIME NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                CONSTRAINT fk_content_posts_category FOREIGN KEY (category_id) REFERENCES content_news_categories(id) ON DELETE SET NULL,
                CONSTRAINT fk_content_posts_author FOREIGN KEY (author_user_id) REFERENCES users(id) ON DELETE SET NULL,
                INDEX idx_content_posts_public (status, published_at, id),
                INDEX idx_content_posts_schedule (status, scheduled_at),
                INDEX idx_content_posts_category (category_id, status, published_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS content_tags (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(80) NOT NULL,
                slug VARCHAR(120) NOT NULL UNIQUE,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS content_post_tags (
                post_id BIGINT UNSIGNED NOT NULL,
                tag_id BIGINT UNSIGNED NOT NULL,
                PRIMARY KEY (post_id, tag_id),
                CONSTRAINT fk_content_post_tags_post FOREIGN KEY (post_id) REFERENCES content_posts(id) ON DELETE CASCADE,
                CONSTRAINT fk_content_post_tags_tag FOREIGN KEY (tag_id) REFERENCES content_tags(id) ON DELETE CASCADE,
                INDEX idx_content_post_tags_tag (tag_id, post_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS content_comments (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                post_id BIGINT UNSIGNED NOT NULL,
                user_id BIGINT UNSIGNED NOT NULL,
                body_html TEXT NOT NULL,
                status VARCHAR(24) NOT NULL DEFAULT 'visible',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                CONSTRAINT fk_content_comments_post FOREIGN KEY (post_id) REFERENCES content_posts(id) ON DELETE CASCADE,
                CONSTRAINT fk_content_comments_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                INDEX idx_content_comments_post (post_id, status, id),
                INDEX idx_content_comments_user (user_id, id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS content_reactions (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                post_id BIGINT UNSIGNED NOT NULL,
                user_id BIGINT UNSIGNED NOT NULL,
                reaction_type VARCHAR(24) NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                CONSTRAINT fk_content_reactions_post FOREIGN KEY (post_id) REFERENCES content_posts(id) ON DELETE CASCADE,
                CONSTRAINT fk_content_reactions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                UNIQUE KEY uq_content_reaction_user (post_id, user_id),
                INDEX idx_content_reactions_post_type (post_id, reaction_type)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS content_announcements (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                author_user_id BIGINT UNSIGNED NULL,
                slug VARCHAR(180) NOT NULL UNIQUE,
                title VARCHAR(190) NOT NULL,
                body_html LONGTEXT NOT NULL,
                level VARCHAR(24) NOT NULL DEFAULT 'info',
                status VARCHAR(24) NOT NULL DEFAULT 'draft',
                starts_at DATETIME NULL,
                ends_at DATETIME NULL,
                published_at DATETIME NULL,
                scheduled_at DATETIME NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                CONSTRAINT fk_content_announcements_author FOREIGN KEY (author_user_id) REFERENCES users(id) ON DELETE SET NULL,
                INDEX idx_content_announcements_public (status, starts_at, ends_at, published_at),
                INDEX idx_content_announcements_schedule (status, scheduled_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        ] as $sql) {
            $pdo->exec($sql);
        }

        $pdo->exec(
            "UPDATE pages
             SET status = CASE WHEN is_published = 1 THEN 'published' ELSE 'draft' END,
                 published_at = CASE WHEN is_published = 1 THEN COALESCE(published_at, created_at) ELSE published_at END
             WHERE status IS NULL OR status = '' OR (is_published = 1 AND published_at IS NULL)"
        );

        $permission = $pdo->prepare(
            'INSERT IGNORE INTO permissions (permission_key, description) VALUES (?, ?)'
        );
        $permission->execute(['content.manage', 'Manage news, pages, comments and announcements.']);

        $pdo->exec(
            "INSERT IGNORE INTO role_permissions (role_id, permission_id)
             SELECT r.id, p.id
             FROM roles r
             CROSS JOIN permissions p
             WHERE r.role_key = 'administrator'
               AND p.permission_key = 'content.manage'"
        );
    }
};
