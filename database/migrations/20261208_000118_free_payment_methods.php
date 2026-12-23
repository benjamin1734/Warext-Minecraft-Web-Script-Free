<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20261208_000118_free_payment_methods';
    }

    public function up(PDO $pdo): void
    {
        $pdo->exec("UPDATE payment_gateways SET enabled = 0 WHERE gateway_key NOT IN ('iyzico', 'bank_transfer')");
        $pdo->exec("INSERT IGNORE INTO payment_gateways (gateway_key, display_name, enabled, environment, public_config) VALUES ('bank_transfer', 'Havale / EFT (IBAN)', 0, 'production', JSON_OBJECT())");
    }
};
