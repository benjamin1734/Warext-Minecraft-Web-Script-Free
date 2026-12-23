<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20261129_000066_nameless_revamp_theme';
    }

    public function up(PDO $pdo): void
    {
        $existing = $pdo->prepare(
            'SELECT is_system FROM themes WHERE theme_key = ? LIMIT 1'
        );
        $existing->execute(['nameless-revamp']);
        $existingRow = $existing->fetch(PDO::FETCH_ASSOC);
        if (is_array($existingRow) && (int) ($existingRow['is_system'] ?? 0) !== 1) {
            throw new RuntimeException(
                'Theme key "nameless-revamp" is reserved by Warext; rename the existing third-party theme before updating.'
            );
        }

        $theme = $pdo->prepare(
            "INSERT INTO themes
                (theme_key, name, description, is_system, engine_schema_version, package_version, package_path)
             VALUES (?, ?, ?, 1, 2, ?, ?)
             ON DUPLICATE KEY UPDATE
                name = IF(is_system = 1, VALUES(name), name),
                description = IF(is_system = 1, VALUES(description), description),
                engine_schema_version = IF(is_system = 1, VALUES(engine_schema_version), engine_schema_version),
                package_version = IF(is_system = 1, VALUES(package_version), package_version),
                package_path = IF(is_system = 1, VALUES(package_path), package_path),
                is_system = IF(is_system = 1, 1, is_system)"
        );
        $theme->execute([
            'nameless-revamp',
            'NamelessMC Topluluk Teması',
            'Açık yüzeyler, mavi masthead ve topluluk odaklı sayfa düzeni.',
            '1.0.0',
            'themes/nameless-revamp',
        ]);

        $themeId = $pdo->prepare('SELECT id FROM themes WHERE theme_key = ? LIMIT 1');
        $themeId->execute(['nameless-revamp']);
        $id = (int) $themeId->fetchColumn();
        if ($id <= 0) {
            throw new RuntimeException('NamelessMC theme row could not be resolved.');
        }

        $token = $pdo->prepare(
            'INSERT IGNORE INTO theme_settings (theme_id, setting_key, setting_value)
             VALUES (?, ?, ?)'
        );
        foreach ([
            'bg' => '#f3f6fa',
            'surface' => '#ffffff',
            'surface_alt' => '#edf1f5',
            'text' => '#1b1c1d',
            'muted' => '#596b81',
            'primary' => '#2185d0',
            'primary_contrast' => '#ffffff',
            'border' => '#d4d4d5',
            'success' => '#168a4a',
            'danger' => '#c0392b',
            'shadow' => '#1b1c1d',
            'radius' => '7px',
        ] as $key => $value) {
            $token->execute([$id, $key, $value]);
        }

        $recommended = $pdo->prepare(
            'INSERT IGNORE INTO settings (setting_group, setting_key, setting_value)
             VALUES (?, ?, ?)'
        );
        $recommended->execute(['appearance', 'recommended_theme', 'nameless-revamp']);
    }
};
