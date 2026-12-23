<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20261003_000025_kingdom_theme';
    }

    public function up(PDO $pdo): void
    {
        $existing = $pdo->prepare(
            'SELECT is_system, package_path FROM themes WHERE theme_key = ? LIMIT 1'
        );
        $existing->execute(['kingdom']);
        $existingRow = $existing->fetch(PDO::FETCH_ASSOC);
        if (
            is_array($existingRow)
            && (int) ($existingRow['is_system'] ?? 0) !== 1
        ) {
            throw new RuntimeException(
                'Theme key "kingdom" is reserved by Warext Kingdom; rename the existing third-party theme before updating.'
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
            'kingdom',
            'Warext Kingdom',
            'Medieval RPG and survival Minecraft theme by Warext Studios.',
            '1.0.0',
            'themes/kingdom',
        ]);

        $themeId = $pdo->prepare('SELECT id FROM themes WHERE theme_key = ? LIMIT 1');
        $themeId->execute(['kingdom']);
        $id = (int) $themeId->fetchColumn();
        if ($id <= 0) {
            throw new RuntimeException('Kingdom theme row could not be resolved.');
        }

        $token = $pdo->prepare(
            'INSERT IGNORE INTO theme_settings (theme_id, setting_key, setting_value)
             VALUES (?, ?, ?)'
        );
        foreach ([
            'bg' => '#0c0b09',
            'surface' => '#17130e',
            'surface_alt' => '#221b12',
            'text' => '#f2ead9',
            'muted' => '#b3a58c',
            'primary' => '#d6a84b',
            'primary_contrast' => '#1b1204',
            'border' => '#4b3a24',
            'success' => '#7fa56b',
            'danger' => '#b85c4d',
            'shadow' => '#020201',
            'radius' => '14px',
        ] as $key => $value) {
            $token->execute([$id, $key, $value]);
        }
    }
};
