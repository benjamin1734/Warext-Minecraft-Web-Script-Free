<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20261128_000083_default_homepage_copy_v3';
    }

    public function up(PDO $pdo): void
    {
        $updates = [
            [
                'hero_title',
                'Minecraft topluluğun için tek merkez.',
                'Yeni dünyalara bağlan.',
            ],
            [
                'hero_text',
                'Hesabını yönet, mağazayı kullan ve sunucu dünyasına tek panelden eriş.',
                'Warext, oyuncuları bir araya getiren modern ve kapsayıcı bir Minecraft topluluğudur.',
            ],
        ];

        $update = $pdo->prepare(
            'UPDATE settings
             SET setting_value = ?
             WHERE setting_group = ?
               AND setting_key = ?
               AND setting_value = ?'
        );

        foreach ($updates as [$key, $legacyValue, $designValue]) {
            $update->execute([
                $designValue,
                'appearance',
                $key,
                $legacyValue,
            ]);
        }
    }
};
