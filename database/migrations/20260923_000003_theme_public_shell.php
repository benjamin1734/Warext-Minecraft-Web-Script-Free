<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20260923_000003_theme_public_shell';
    }

    public function up(PDO $pdo): void
    {
        foreach ([
            "CREATE TABLE IF NOT EXISTS themes (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                theme_key VARCHAR(80) NOT NULL UNIQUE,
                name VARCHAR(120) NOT NULL,
                description VARCHAR(255) NULL,
                is_system TINYINT(1) NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS theme_settings (
                theme_id BIGINT UNSIGNED NOT NULL,
                setting_key VARCHAR(120) NOT NULL,
                setting_value VARCHAR(255) NOT NULL,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (theme_id, setting_key),
                CONSTRAINT fk_theme_settings_theme
                    FOREIGN KEY (theme_id) REFERENCES themes(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS pages (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                slug VARCHAR(160) NOT NULL UNIQUE,
                title VARCHAR(190) NOT NULL,
                content LONGTEXT NOT NULL,
                page_type VARCHAR(32) NOT NULL DEFAULT 'static',
                is_published TINYINT(1) NOT NULL DEFAULT 1,
                show_in_footer TINYINT(1) NOT NULL DEFAULT 0,
                sort_order INT NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_pages_footer (show_in_footer, is_published, sort_order),
                INDEX idx_pages_type_published (page_type, is_published)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        ] as $sql) {
            $pdo->exec($sql);
        }

        $theme = $pdo->prepare(
            'INSERT IGNORE INTO themes (theme_key, name, description, is_system)
             VALUES (?, ?, ?, 1)'
        );
        $theme->execute(['default', 'Warext Default', 'Default bright Warext visual baseline.']);
        $theme->execute(['dark', 'Warext Dark', 'Dark Warext visual baseline.']);

        $themeId = $pdo->prepare('SELECT id FROM themes WHERE theme_key = ? LIMIT 1');
        $tokenInsert = $pdo->prepare(
            'INSERT IGNORE INTO theme_settings (theme_id, setting_key, setting_value)
             VALUES (?, ?, ?)'
        );

        $tokens = [
            'default' => [
                'bg' => '#f5f7fb', 'surface' => '#ffffff', 'surface_alt' => '#eef2f7',
                'text' => '#111827', 'muted' => '#64748b', 'primary' => '#4f46e5',
                'primary_contrast' => '#ffffff', 'border' => '#dbe2ea',
                'success' => '#15803d', 'danger' => '#b91c1c',
                'shadow' => '#0f172a', 'radius' => '18px',
            ],
            'dark' => [
                'bg' => '#090f1f', 'surface' => '#111827', 'surface_alt' => '#172033',
                'text' => '#f8fafc', 'muted' => '#94a3b8', 'primary' => '#7c83ff',
                'primary_contrast' => '#080b18', 'border' => '#2a3850',
                'success' => '#4ade80', 'danger' => '#f87171',
                'shadow' => '#000000', 'radius' => '18px',
            ],
        ];

        foreach ($tokens as $themeKey => $settings) {
            $themeId->execute([$themeKey]);
            $id = (int) $themeId->fetchColumn();
            foreach ($settings as $key => $value) {
                $tokenInsert->execute([$id, $key, $value]);
            }
        }

        $setting = $pdo->prepare(
            'INSERT IGNORE INTO settings (setting_group, setting_key, setting_value)
             VALUES (?, ?, ?)'
        );
        foreach ([
            ['appearance', 'theme', 'nameless-revamp'],
            ['appearance', 'brand_short', 'WAREXT'],
            ['appearance', 'hero_title', 'Minecraft topluluğun için tek merkez.'],
            ['appearance', 'hero_text', 'Hesabını yönet, mağazayı kullan ve sunucu dünyasına tek panelden eriş.'],
            ['minecraft', 'status_label', 'Sunucu durumu yakında canlı olacak'],
        ] as $row) {
            $setting->execute($row);
        }

        $page = $pdo->prepare(
            'INSERT IGNORE INTO pages
                (slug, title, content, page_type, is_published, show_in_footer, sort_order)
             VALUES (?, ?, ?, ?, 1, 1, ?)'
        );
        $page->execute([
            'kullanim-kosullari',
            'Kullanım Koşulları',
            "Warext Minecraft Web Script kullanım koşulları bu sayfada yayımlanır.\n\nSite yöneticisi kendi hizmet koşullarını ve topluluk kurallarını burada yayımlayabilir.",
            'legal',
            10,
        ]);
        $page->execute([
            'gizlilik',
            'Gizlilik',
            "Gizlilik ve veri işleme açıklamaları bu sayfada yayımlanır.\n\nKurulum sahibi gerçek hizmetine uygun gizlilik metnini yayına almadan önce güncellemelidir.",
            'legal',
            20,
        ]);
        $page->execute([
            'kvkk-aydinlatma',
            'KVKK Aydınlatma Metni',
            "Bu alan KVKK aydınlatma metninin yayınlanması için ayrılmıştır.\n\nKurulum sahibi veri sorumlusu bilgileri ve kendi işleme faaliyetlerine uygun metni sağlamalıdır.",
            'legal',
            30,
        ]);
    }
};
