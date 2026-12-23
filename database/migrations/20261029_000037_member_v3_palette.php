<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string { return '20261029_000037_member_v3_palette'; }

    public function up(PDO $pdo): void
    {
        $themeId = (int) $pdo->query("SELECT id FROM themes WHERE theme_key='default' LIMIT 1")->fetchColumn();
        if ($themeId < 1) {
            return;
        }

        // Replace only theme values known to be shipped defaults; preserve custom tokens.
        $values = [
            'bg' => '#f4f6f8',
            'surface' => '#ffffff',
            'surface_alt' => '#eef1f4',
            'text' => '#171a20',
            'muted' => '#667085',
            'primary' => '#ff5a36',
            'primary_contrast' => '#ffffff',
            'border' => '#e3e7ec',
            'success' => '#16875d',
            'danger' => '#d74747',
            'shadow' => '#171a20',
        ];
        $find = $pdo->prepare(
            'SELECT setting_value FROM theme_settings WHERE theme_id = ? AND setting_key = ? LIMIT 1'
        );
        $replace = $pdo->prepare(
            'UPDATE theme_settings SET setting_value = ?, updated_at = UTC_TIMESTAMP()
             WHERE theme_id = ? AND setting_key = ? AND setting_value = ?'
        );
        $insert = $pdo->prepare(
            'INSERT IGNORE INTO theme_settings (theme_id, setting_key, setting_value) VALUES (?, ?, ?)'
        );
        $seededDefaults = [
            'bg' => ['#0b0f14', '#f6f8fc'],
            'surface' => ['#111821', '#ffffff'],
            'surface_alt' => ['#17212c', '#eef2f7'],
            'text' => ['#f4f7fb', '#142033'],
            'muted' => ['#9aa7b5', '#667085'],
            'primary' => ['#35d39a', '#4f6df5'],
            'primary_contrast' => ['#06120d', '#ffffff'],
            'border' => ['#273442', '#dce3ec'],
            'success' => ['#4ade80', '#2e9d68'],
            'danger' => ['#fb7185', '#d94f5c'],
            'shadow' => ['#02050a', '#1e293b'],
        ];
        foreach ($values as $key => $value) {
            $find->execute([$themeId, $key]);
            $current = $find->fetchColumn();
            if ($current === false) {
                $insert->execute([$themeId, $key, $value]);
                continue;
            }
            if ($current !== $value && in_array((string) $current, $seededDefaults[$key] ?? [], true)) {
                $replace->execute([$value, $themeId, $key, (string) $current]);
            }
        }
    }
};
