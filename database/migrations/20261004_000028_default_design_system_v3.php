<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;
use Warext\MinecraftWeb\Database\SchemaInspector;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20261004_000028_default_design_system_v3';
    }

    public function up(PDO $pdo): void
    {
        $themeIdStatement = $pdo->prepare(
            'SELECT id FROM themes WHERE theme_key = ? LIMIT 1'
        );
        $themeIdStatement->execute(['default']);
        $themeId = (int) $themeIdStatement->fetchColumn();
        if ($themeId <= 0) {
            return;
        }

        $replacements = [
            'bg' => ['#f5f7fb', '#0b0f14'],
            'surface' => ['#ffffff', '#111821', '#f4f6f8'],
            'surface_alt' => ['#eef2f7', '#17212c', '#eef1f4'],
            'text' => ['#111827', '#f4f7fb', '#171a20'],
            'muted' => ['#64748b', '#9aa7b5', '#667085'],
            'primary' => ['#4f46e5', '#35d39a', '#ff5a36'],
            'primary_contrast' => ['#ffffff', '#06120d', '#ffffff'],
            'border' => ['#dbe2ea', '#273442', '#e3e7ec'],
            'success' => ['#15803d', '#4ade80', '#16875d'],
            'danger' => ['#b91c1c', '#fb7185', '#d74747'],
            'shadow' => ['#0f172a', '#02050a', '#171a20'],
        ];

        $replace = $pdo->prepare(
            'UPDATE theme_settings
             SET setting_value = ?
             WHERE theme_id = ?
               AND setting_key = ?
               AND setting_value IN (?, ?, ?)'
        );
        foreach ($replacements as $key => $values) {
            // Normalize palette lists before reading their values so old and new themes
            // remain safe when warnings are promoted to exceptions.
            [$old, $new, $memberDefault] = array_pad(array_values($values), 3, null);
            $old = (string) ($old ?? '');
            $new = (string) ($new ?? $old);
            $memberDefault = (string) ($memberDefault ?? $new);
            $replace->execute([$new, $themeId, $key, $old, $new, $memberDefault]);
        }

        if (SchemaInspector::hasColumn($pdo, 'themes', 'package_version')) {
            $theme = $pdo->prepare(
                'UPDATE themes
                 SET package_version = IF(package_version IS NULL OR package_version = ?, ?, package_version),
                     description = IF(description IS NULL OR description = ? OR description = ?, ?, description)
                 WHERE id = ? AND is_system = 1'
            );
            $theme->execute([
                '1.0.0',
                '1.1.0',
                'Default theme',
                'Primary production Minecraft network theme by Warext Studios.',
                'Primary production theme by Warext Studios.',
                $themeId,
            ]);
        } else {
            $theme = $pdo->prepare(
                'UPDATE themes SET description = IF(description IS NULL OR description = ? OR description = ?, ?, description) WHERE id = ? AND is_system = 1'
            );
            $theme->execute([
                'Default theme',
                'Primary production Minecraft network theme by Warext Studios.',
                'Primary production Minecraft network theme by Warext Studios.',
                $themeId,
            ]);
        }
    }
};
