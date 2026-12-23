<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;
use Warext\MinecraftWeb\Database\SchemaInspector;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20261003_000023_nexus_theme';
    }

    public function up(PDO $pdo): void
    {
        $existing = $pdo->prepare(
            'SELECT is_system, package_path FROM themes WHERE theme_key = ? LIMIT 1'
        );
        $existing->execute(['nexus']);
        $existingRow = $existing->fetch(PDO::FETCH_ASSOC);
        if (
            is_array($existingRow)
            && (int) ($existingRow['is_system'] ?? 0) !== 1
        ) {
            throw new RuntimeException(
                'Theme key "nexus" is reserved by Warext Nexus; rename the existing third-party theme before updating.'
            );
        }

        SchemaInspector::ensureColumn($pdo, 'minecraft_servers', 'online_players', 'INT UNSIGNED NULL AFTER last_latency_ms');
        SchemaInspector::ensureColumn($pdo, 'minecraft_servers', 'max_players', 'INT UNSIGNED NULL AFTER online_players');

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
            'nexus',
            'Warext Nexus',
            'Premium dark Minecraft/network theme by Warext Studios.',
            '1.0.0',
            'themes/nexus',
        ]);

        $themeId = $pdo->prepare('SELECT id FROM themes WHERE theme_key = ? LIMIT 1');
        $themeId->execute(['nexus']);
        $id = (int) $themeId->fetchColumn();
        if ($id <= 0) {
            throw new RuntimeException('Nexus theme row could not be resolved.');
        }

        $token = $pdo->prepare(
            'INSERT IGNORE INTO theme_settings (theme_id, setting_key, setting_value)
             VALUES (?, ?, ?)'
        );
        foreach ([
            'bg' => '#070b14',
            'surface' => '#101726',
            'surface_alt' => '#162033',
            'text' => '#f7fbff',
            'muted' => '#91a2b8',
            'primary' => '#5eead4',
            'primary_contrast' => '#03120f',
            'border' => '#26364d',
            'success' => '#4ade80',
            'danger' => '#fb7185',
            'shadow' => '#02040a',
            'radius' => '20px',
        ] as $key => $value) {
            $token->execute([$id, $key, $value]);
        }

        $setting = $pdo->prepare(
            'INSERT IGNORE INTO settings (setting_group, setting_key, setting_value)
             VALUES (?, ?, ?)'
        );
        $setting->execute(['appearance', 'recommended_theme', 'nexus']);
    }
};
