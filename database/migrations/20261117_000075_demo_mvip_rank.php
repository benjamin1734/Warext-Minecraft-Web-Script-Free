<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20261117_000075_demo_mvip_rank';
    }

    public function up(PDO $pdo): void
    {
        // Store owners create and publish their own products.
    }
};
