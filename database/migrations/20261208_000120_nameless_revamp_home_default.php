<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20261208_000120_nameless_revamp_home_default';
    }

    public function up(PDO $pdo): void
    {
        $pdo->prepare(
            "UPDATE settings SET setting_value = 'nameless-revamp', updated_at = UTC_TIMESTAMP()
             WHERE setting_group = 'appearance' AND setting_key = 'theme'
               AND setting_value IN ('default', 'dark')"
        )->execute();
        $pdo->prepare(
            "UPDATE settings SET setting_value = 'nameless-revamp', updated_at = UTC_TIMESTAMP()
             WHERE setting_group = 'appearance' AND setting_key = 'recommended_theme'
               AND setting_value = 'default'"
        )->execute();
    }
};
