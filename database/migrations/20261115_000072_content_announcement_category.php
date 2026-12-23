<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;
use Warext\MinecraftWeb\Database\SchemaInspector;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20261115_000072_content_announcement_category';
    }

    public function up(PDO $pdo): void
    {
        SchemaInspector::ensureColumn($pdo, 'content_announcements', 'category', "VARCHAR(24) NOT NULL DEFAULT 'server' AFTER body_html");

        $pdo->exec(
            "UPDATE content_announcements
             SET category = CASE
                 WHEN LOWER(CONCAT(title, ' ', body_html)) LIKE '%bakım%'
                   OR LOWER(CONCAT(title, ' ', body_html)) LIKE '%maintenance%'
                   THEN 'maintenance'
                 WHEN LOWER(CONCAT(title, ' ', body_html)) LIKE '%etkinlik%'
                   OR LOWER(CONCAT(title, ' ', body_html)) LIKE '%turnuva%'
                   OR LOWER(CONCAT(title, ' ', body_html)) LIKE '%event%'
                   THEN 'event'
                 WHEN LOWER(CONCAT(title, ' ', body_html)) LIKE '%hesap%'
                   OR LOWER(CONCAT(title, ' ', body_html)) LIKE '%güvenlik%'
                   OR LOWER(CONCAT(title, ' ', body_html)) LIKE '%platform%'
                   OR LOWER(CONCAT(title, ' ', body_html)) LIKE '%web sitesi%'
                   THEN 'platform'
                 ELSE 'server'
             END
             WHERE category = 'server'
               AND (LOWER(CONCAT(title, ' ', body_html)) LIKE '%bakım%'
                 OR LOWER(CONCAT(title, ' ', body_html)) LIKE '%maintenance%'
                 OR LOWER(CONCAT(title, ' ', body_html)) LIKE '%etkinlik%'
                 OR LOWER(CONCAT(title, ' ', body_html)) LIKE '%turnuva%'
                 OR LOWER(CONCAT(title, ' ', body_html)) LIKE '%event%'
                 OR LOWER(CONCAT(title, ' ', body_html)) LIKE '%hesap%'
                 OR LOWER(CONCAT(title, ' ', body_html)) LIKE '%güvenlik%'
                 OR LOWER(CONCAT(title, ' ', body_html)) LIKE '%platform%'
                 OR LOWER(CONCAT(title, ' ', body_html)) LIKE '%web sitesi%')"
        );
    }
};
