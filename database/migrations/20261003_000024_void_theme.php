<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20261003_000024_void_theme';
    }

    public function up(PDO $pdo): void
    {
        $existing = $pdo->prepare(
            'SELECT is_system, package_path FROM themes WHERE theme_key = ? LIMIT 1'
        );
        $existing->execute(['void']);
        $existingRow = $existing->fetch(PDO::FETCH_ASSOC);
        if (
            is_array($existingRow)
            && (int) ($existingRow['is_system'] ?? 0) !== 1
        ) {
            throw new RuntimeException(
                'Theme key "void" is reserved by Warext Void; rename the existing third-party theme before updating.'
            );
        }

        $statement = $pdo->prepare(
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
        $statement->execute([
            'void',
            'Warext Void',
            'Neon sci-fi Minecraft theme by Warext Studios.',
            '1.0.0',
            'themes/void',
        ]);

        $themeId = $pdo->prepare('SELECT id FROM themes WHERE theme_key = ? LIMIT 1');
        $themeId->execute(['void']);
        $id = (int) $themeId->fetchColumn();
        if ($id <= 0) {
            throw new RuntimeException('Void theme row could not be resolved.');
        }

        $token = $pdo->prepare(
            'INSERT IGNORE INTO theme_settings (theme_id, setting_key, setting_value)
             VALUES (?, ?, ?)'
        );
        foreach ([
            'bg' => '#05040c',
            'surface' => '#0d0b19',
            'surface_alt' => '#151126',
            'text' => '#f7f4ff',
            'muted' => '#a69cbf',
            'primary' => '#a855f7',
            'primary_contrast' => '#090311',
            'border' => '#33264a',
            'success' => '#22d3a7',
            'danger' => '#fb7185',
            'shadow' => '#010104',
            'radius' => '18px',
        ] as $key => $value) {
            $token->execute([$id, $key, $value]);
        }
    }
};
