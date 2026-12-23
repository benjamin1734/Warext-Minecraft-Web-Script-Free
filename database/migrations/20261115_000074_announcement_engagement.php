<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;
use Warext\MinecraftWeb\Database\SchemaInspector;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20261115_000074_announcement_engagement';
    }

    public function up(PDO $pdo): void
    {
        SchemaInspector::ensureColumn($pdo, 'content_announcements', 'view_count', 'BIGINT UNSIGNED NOT NULL DEFAULT 0 AFTER category');

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS content_announcement_comments (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                announcement_id BIGINT UNSIGNED NOT NULL,
                user_id BIGINT UNSIGNED NOT NULL,
                body_html TEXT NOT NULL,
                status VARCHAR(24) NOT NULL DEFAULT 'visible',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                CONSTRAINT fk_content_announcement_comments_announcement
                    FOREIGN KEY (announcement_id) REFERENCES content_announcements(id) ON DELETE CASCADE,
                CONSTRAINT fk_content_announcement_comments_user
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                INDEX idx_announcement_comments_public (announcement_id, status, id),
                INDEX idx_announcement_comments_user (user_id, id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }
};
