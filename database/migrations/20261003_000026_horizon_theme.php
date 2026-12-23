<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20261003_000026_horizon_theme';
    }

    public function up(PDO $pdo): void
    {
        $existing = $pdo->prepare(
            'SELECT is_system, package_path FROM themes WHERE theme_key = ? LIMIT 1'
        );
        $existing->execute(['horizon']);
        $existingRow = $existing->fetch(PDO::FETCH_ASSOC);
        if (
            is_array($existingRow)
            && (int) ($existingRow['is_system'] ?? 0) !== 1
        ) {
            throw new RuntimeException(
                'Theme key "horizon" is reserved by Warext Horizon; rename the existing third-party theme before updating.'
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
            'horizon',
            'Warext Horizon',
            'Clean light/dark Minecraft network theme by Warext Studios.',
            '1.0.0',
            'themes/horizon',
        ]);

        $themeId = $pdo->prepare('SELECT id FROM themes WHERE theme_key = ? LIMIT 1');
        $themeId->execute(['horizon']);
        $id = (int) $themeId->fetchColumn();
        if ($id <= 0) {
            throw new RuntimeException('Horizon theme row could not be resolved.');
        }

        $token = $pdo->prepare(
            'INSERT IGNORE INTO theme_settings (theme_id, setting_key, setting_value)
             VALUES (?, ?, ?)'
        );
        foreach ([
            'bg' => '#f6f8fc',
            'surface' => '#ffffff',
            'surface_alt' => '#eef2f7',
            'text' => '#142033',
            'muted' => '#667085',
            'primary' => '#4f6df5',
            'primary_contrast' => '#ffffff',
            'border' => '#dce3ec',
            'success' => '#2e9d68',
            'danger' => '#d94f5c',
            'shadow' => '#1e293b',
            'radius' => '20px',
        ] as $key => $value) {
            $token->execute([$id, $key, $value]);
        }
    }
};
