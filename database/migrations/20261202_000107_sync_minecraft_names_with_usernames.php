<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20261202_000107_sync_minecraft_names_with_usernames';
    }

    public function up(PDO $pdo): void
    {
        $pdo->exec(
            'INSERT INTO user_profiles (user_id, minecraft_username)
             SELECT id, username FROM users
             ON DUPLICATE KEY UPDATE minecraft_username = VALUES(minecraft_username)'
        );
    }
};
