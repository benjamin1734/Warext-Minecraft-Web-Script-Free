<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20270101_000143_single_site_logo';
    }

    public function up(PDO $pdo): void
    {
        $root = dirname(__DIR__, 2);
        $isSqlite = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';

        $get = $pdo->prepare('SELECT setting_value FROM settings WHERE setting_group = ? AND setting_key = ? LIMIT 1');
        $get->execute(['appearance', 'logo_url']);
        $logoUrl = trim((string) ($get->fetchColumn() ?: ''));

        if ($logoUrl === '') {
            foreach (['logo_dark_url', 'logo_light_url'] as $legacyKey) {
                $get->execute(['appearance', $legacyKey]);
                $cand = trim((string) ($get->fetchColumn() ?: ''));
                if ($cand !== '') {
                    $logoUrl = $cand;
                    break;
                }
            }
            if ($logoUrl !== '') {
                $pdo->prepare('UPDATE settings SET setting_value = ? WHERE setting_group = ? AND setting_key = ?')
                    ->execute([$logoUrl, 'appearance', 'logo_url']);
            }
        }

        $pdo->prepare("DELETE FROM settings WHERE setting_group = 'appearance' AND setting_key IN ('logo_light_url', 'logo_dark_url')")
            ->execute();

        $manifestPath = $root . '/themes/default/theme.json';
        $manifestHash = is_file($manifestPath) ? hash_file('sha256', $manifestPath) : '';
        if (!is_string($manifestHash)) {
            $manifestHash = '';
        }

        $sql = $isSqlite
            ? "UPDATE themes SET package_version = ?, manifest_hash = ? WHERE theme_key = 'default'"
            : "UPDATE themes SET package_version = ?, manifest_hash = ?, updated_at = UTC_TIMESTAMP() WHERE theme_key = 'default'";
        $pdo->prepare($sql)->execute([
            '1.2.5',
            $manifestHash !== '' ? $manifestHash : null,
        ]);
    }
};
