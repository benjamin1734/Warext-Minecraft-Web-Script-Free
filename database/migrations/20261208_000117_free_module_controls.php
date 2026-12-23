<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20261208_000117_free_module_controls';
    }

    public function up(PDO $pdo): void
    {
        $modules = $pdo->prepare(
            'INSERT IGNORE INTO modules (module_key, name, version, enabled, metadata) VALUES (?, ?, ?, 1, ?)'
        );
        foreach ([
            ['payments', 'Payments & Gateways', '1.0', '{"edition":"free"}'],
            ['inventory', 'Player Inventory', '1.0', '{"edition":"free"}'],
            ['integrations', 'External Integrations', '1.0', '{"edition":"free"}'],
            ['messages', 'Direct Messages', '1.0', '{"edition":"free"}'],
        ] as $module) {
            $modules->execute($module);
        }
    }
};
