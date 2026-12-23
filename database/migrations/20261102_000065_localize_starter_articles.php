<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

/** Localizes only the built-in starter articles and known source captions. */
return new class implements MigrationInterface {
    public function id(): string
    {
        return '20261102_000065_localize_starter_articles';
    }

    public function up(PDO $pdo): void
    {
        $replacements = [
            'trial-chambers-rehberi' => [
                'Trial Chambers: yeraltı keşfi ve ödül kasaları' => 'Deneme Odaları: yeraltı keşfi ve ödül kasaları',
                'Trial Chambers nedir?' => 'Deneme Odaları nedir?',
                'Trial Chambers' => 'Deneme Odaları',
                'Trial Chamber' => 'Deneme Odası',
                'trial spawner' => 'deneme doğurucusu',
                'Trial spawner' => 'Deneme doğurucusu',
                'trial explorer map' => 'deneme odası haritası',
                'vault ödülleri' => 'ödül kasası ödülleri',
                'vault' => 'ödül kasası',
                'Breeze' => 'Esinti',
                'Building Blocks' => 'Yapı blokları',
            ],
            'kiraz-korulugu-biyomu-rehberi' => [
                'Cherry Grove: kiraz koruluğu biyomu' => 'Kiraz Koruluğu biyomu',
                'Cherry Grove biyomu' => 'Kiraz Koruluğu biyomu',
                'Cherry Grove' => 'Kiraz Koruluğu',
                'pink petals' => 'pembe taç yaprakları',
                'Cherry leaves' => 'Kiraz yaprakları',
                'Block of the Month' => 'Ayın bloğu',
            ],
            'nether-antik-kalinti-rehberi' => [
                'Nether: antik kalıntı ve netherite yolculuğu' => 'Nether: antik kalıntı ve netherit yolculuğu',
                'Ancient debris' => 'Antik kalıntı',
                'Ancient Debris' => 'Antik kalıntı',
                'netherite' => 'netherit',
                'Netherite' => 'Netherit',
                'Block of the Week' => 'Haftanın bloğu',
            ],
        ];
        $select = $pdo->prepare(
            'SELECT title, excerpt, body_html, meta_description FROM content_posts WHERE slug = ? LIMIT 1'
        );
        foreach ($replacements as $slug => $map) {
            $select->execute([$slug]);
            $post = $select->fetch(PDO::FETCH_ASSOC);
            if (!is_array($post)) {
                continue;
            }
            $values = [];
            foreach (['title', 'excerpt', 'body_html', 'meta_description'] as $field) {
                $value = (string) ($post[$field] ?? '');
                foreach ($map as $from => $to) {
                    $value = str_replace($from, $to, $value);
                }
                $values[] = $value;
            }
            $titlePlaceholders = implode(', ', array_fill(0, count($map), '?'));
            $update = $pdo->prepare(
                'UPDATE content_posts
                 SET title = ?, excerpt = ?, body_html = ?, meta_description = ?
                 WHERE slug = ? AND title IN (' . $titlePlaceholders . ')'
            );
            $update->execute([
                ...$values,
                $slug,
                ...array_keys($map),
            ]);
        }
    }
};
