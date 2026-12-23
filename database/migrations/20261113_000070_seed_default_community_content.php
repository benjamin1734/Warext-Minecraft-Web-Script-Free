<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;
use Warext\MinecraftWeb\Install\Installer;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20261113_000070_seed_default_community_content';
    }

    public function up(PDO $pdo): void
    {
        Installer::seedDefaultCommunityContent($pdo);
    }
};
