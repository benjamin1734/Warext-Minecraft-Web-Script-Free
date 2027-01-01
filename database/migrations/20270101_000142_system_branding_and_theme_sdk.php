<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20270101_000142_system_branding_and_theme_sdk';
    }

    public function up(PDO $pdo): void
    {
        $root = dirname(__DIR__, 2);
        $isSqlite = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';

        $getSetting = $pdo->prepare('SELECT setting_value FROM settings WHERE setting_group = ? AND setting_key = ? LIMIT 1');
        $insertSetting = $pdo->prepare('INSERT INTO settings (setting_group, setting_key, setting_value) VALUES (?, ?, ?)');
        $updateSetting = $pdo->prepare('UPDATE settings SET setting_value = ? WHERE setting_group = ? AND setting_key = ?');

        $seedIfEmpty = static function (string $group, string $key, string $value) use ($getSetting, $insertSetting, $updateSetting): void {
            $getSetting->execute([$group, $key]);
            $existing = $getSetting->fetchColumn();
            if ($existing === false) {
                $insertSetting->execute([$group, $key, $value]);
            } elseif (trim((string) $existing) === '' && $value !== '') {
                $updateSetting->execute([$value, $group, $key]);
            }
        };

        $getSetting->execute(['site', 'name']);
        $legacySiteName = trim((string) ($getSetting->fetchColumn() ?: ''));

        $studioValues = [];
        try {
            $stmt = $pdo->query(
                "SELECT s.setting_key, COALESCE(NULLIF(TRIM(s.published_value), ''), NULLIF(TRIM(s.draft_value), '')) AS val
                 FROM theme_studio_settings s
                 JOIN themes t ON t.id = s.theme_id
                 WHERE t.theme_key = 'default' AND s.setting_key LIKE 'branding.%'"
            );
            foreach ($stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [] as $row) {
                if (is_array($row) && isset($row['setting_key'])) {
                    $studioValues[(string) $row['setting_key']] = trim((string) ($row['val'] ?? ''));
                }
            }
        } catch (\Throwable) {
        }

        $normalizeAsset = static function (string $val): string {
            if ($val === '') {
                return '';
            }
            if (str_starts_with($val, 'theme://assets/')) {
                return '/theme-asset?theme=default&asset=' . rawurlencode(substr($val, strlen('theme://')));
            }
            return $val;
        };

        $seedIfEmpty('appearance', 'site_name', ($studioValues['branding.brand_full'] ?? '') ?: ($legacySiteName ?: 'Warext Minecraft'));
        $seedIfEmpty('appearance', 'brand_short', ($studioValues['branding.brand_short'] ?? '') ?: 'WAREXT');
        $seedIfEmpty('appearance', 'tagline', ($studioValues['branding.tagline'] ?? '') ?: 'Minecraft topluluğunun merkezi');
        $seedIfEmpty('appearance', 'logo_url', $normalizeAsset($studioValues['branding.logo'] ?? ''));
        $seedIfEmpty('appearance', 'logo_light_url', $normalizeAsset($studioValues['branding.logo_light'] ?? ''));
        $seedIfEmpty('appearance', 'logo_dark_url', $normalizeAsset($studioValues['branding.logo_dark'] ?? ''));
        $seedIfEmpty('appearance', 'favicon_url', $normalizeAsset($studioValues['branding.favicon'] ?? ''));
        $seedIfEmpty('appearance', 'server_icon_url', '');

        try {
            $pdo->exec(
                "DELETE FROM theme_studio_settings
                 WHERE setting_key LIKE 'branding.%'
                   AND theme_id IN (SELECT id FROM themes WHERE theme_key = 'default')"
            );
        } catch (\Throwable) {
        }

        $manifestPath = $root . '/themes/default/theme.json';
        $manifestHash = is_file($manifestPath) ? hash_file('sha256', $manifestPath) : '';
        if (!is_string($manifestHash)) {
            $manifestHash = '';
        }

        $sql = $isSqlite
            ? "UPDATE themes SET package_version = ?, manifest_hash = ? WHERE theme_key = 'default'"
            : "UPDATE themes SET package_version = ?, manifest_hash = ?, updated_at = UTC_TIMESTAMP() WHERE theme_key = 'default'";
        $pdo->prepare($sql)->execute([
            '1.2.4',
            $manifestHash !== '' ? $manifestHash : null,
        ]);
    }
};
