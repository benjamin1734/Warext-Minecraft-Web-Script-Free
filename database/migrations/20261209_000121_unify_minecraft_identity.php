<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20261209_000121_unify_minecraft_identity';
    }

    public function up(PDO $pdo): void
    {
        $pdo->exec(
            'INSERT INTO user_profiles (user_id, display_name, minecraft_username)
             SELECT u.id, u.username, u.username
             FROM users u
             LEFT JOIN user_profiles p ON p.user_id = u.id
             WHERE p.user_id IS NULL'
        );

        $pdo->exec(
            'UPDATE user_profiles p
             JOIN users u ON u.id = p.user_id
             SET p.display_name = u.username, p.minecraft_username = u.username'
        );
    }
};
