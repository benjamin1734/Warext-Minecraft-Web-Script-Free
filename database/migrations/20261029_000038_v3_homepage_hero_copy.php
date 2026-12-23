<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;
return new class implements MigrationInterface {
    public function id(): string { return '20261029_000038_v3_homepage_hero_copy'; }

    public function up(PDO $pdo): void
    {
        $statement = $pdo->prepare(
            'INSERT INTO settings (setting_group, setting_key, setting_value)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE setting_value = setting_value'
        );
        $statement->execute(['appearance', 'hero_title', 'Yeni dünyalara bağlan.']);
        $statement->execute([
            'appearance',
            'hero_text',
            'Warext, oyuncuları bir araya getiren modern ve kapsayıcı bir Minecraft topluluğudur.',
        ]);
    }
};
