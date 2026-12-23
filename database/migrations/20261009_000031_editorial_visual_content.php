<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

/**
 * Factual editorial starter content; not example sales, fabricated members or
 * claims about a specific Minecraft server. Only an empty public newsroom is
 * populated, and existing articles remain untouched.
 */
return new class implements MigrationInterface {
    public function id(): string
    {
        return '20261009_000031_editorial_visual_content';
    }

    public function up(PDO $pdo): void
    {
        $existing = (int) $pdo->query(
            "SELECT COUNT(*) FROM content_posts WHERE status = 'published'"
        )->fetchColumn();
        if ($existing > 0) {
            return;
        }

        $category = $pdo->prepare(
            "INSERT IGNORE INTO content_news_categories
                (name, slug, description, sort_order, is_active)
             VALUES (?, ?, ?, ?, 1)"
        );
        $category->execute([
            'Minecraft Rehberi',
            'minecraft-rehberi',
            'Doğrulanmış oyun mekanikleri ve keşif ipuçları; resmî kaynak bağlantılarıyla.',
            20,
        ]);
        $lookup = $pdo->prepare(
            'SELECT id FROM content_news_categories WHERE slug = ? LIMIT 1'
        );
        $lookup->execute(['minecraft-rehberi']);
        $categoryId = (int) $lookup->fetchColumn();
        if ($categoryId <= 0) {
            return;
        }

        $posts = [
            [
                'trial-chambers-rehberi',
                'Deneme Odaları: yeraltı keşfi ve ödül kasaları',
                'Tricky Trials ile gelen yeraltı yapılarında deneme doğurucularını, ödül kasalarını ve Esinti karşılaşmalarını keşfet.',
                '<h2>Deneme Odaları nedir?</h2>'
                . '<p>Tricky Trials güncellemesiyle gelen bu yeraltı yapıları; tuzaklar, düşman karşılaşmaları ve ödül kasaları içerir. Köylü haritacılardan bir deneme odası haritası edinmek, bu yapıları ararken kullanılabilecek yöntemlerden biridir.</p>'
                . '<h2>Nasıl hazırlanmalı?</h2>'
                . '<p>Güçlü zırh, yiyecek ve envanter alanı ayır. Deneme doğurucularıyla karşılaşmalara hazırlıklı ol; ödül kasalarını açmak için uygun anahtarlar gerekir. Esinti, rüzgâr saldırılarıyla konumunu değiştirebilir.</p>'
                . '<p>Kaynak: <a href="https://www.minecraft.net/en-us/article/trial-chamber" rel="noopener noreferrer" target="_blank">Minecraft — Yapı blokları: Deneme Odası</a>.</p>',
                '/assets/illustrations/trial.svg',
                'Deneme Odaları mekanikleri hakkında kaynaklı kısa rehber.',
            ],
            [
                'huni-ve-redstone-otomasyon-rehberi',
                'Redstone ile otomasyon: huni kullanımı',
                'Hopper mekanizması, sandık bağlantıları ve redstone sinyali ile eşya akışını yönetmenin temelleri.',
                '<h2>Huni nasıl çalışır?</h2>'
                . '<p>Hopper; bazı bloklara ve envanterlere eşya aktarabilir, uygun konumda düşen eşyaları da toplayabilir. Sandıklar ve fırınlar arasında otomasyon kurmak için sıklıkla kullanılır.</p>'
                . '<h2>Redstone ile kontrol</h2>'
                . '<p>Bir huniye redstone sinyali uygulamak, huninin eşya alıp vermesini geçici olarak durdurur. Böylece sıralama, bekletme ve eşya dağıtma devreleri geliştirilebilir.</p>'
                . '<p>Kaynak: <a href="https://www.minecraft.net/en-us/article/hopper" rel="noopener noreferrer" target="_blank">Minecraft — Block of the Month: Hopper</a>.</p>',
                '/assets/illustrations/redstone.svg',
                'Minecraft hunileri ve redstone ile eşya otomasyonunun temelleri.',
            ],
            [
                'kiraz-korulugu-biyomu-rehberi',
                'Kiraz Koruluğu biyomu',
                'Dağ eteklerindeki pembe kiraz ağaçlarını, yeni ahşap türünü ve pembe yaprak parçacıklarını tanı.',
                '<h2>Kiraz Koruluğu biyomu</h2>'
                . '<p>Kiraz korulukları çoğunlukla dağlık bölgelerin eteklerinde görülür. Pembe yapraklı kiraz ağaçları bu biyomun belirgin görsel özelliğidir.</p>'
                . '<h2>Neler bulunur?</h2>'
                . '<p>Kiraz ağaçlarından özel ahşap blok çeşitleri elde edilebilir. Yaprakların altından süzülen pembe parçacıklar ve yerdeki pembe taç yaprağı blokları bu ortamın görünümüne katkı sağlar.</p>'
                . '<p>Kaynak: <a href="https://www.minecraft.net/en-us/article/cherry-leaves" rel="noopener noreferrer" target="_blank">Minecraft — Ayın bloğu: Kiraz yaprakları</a>.</p>',
                '/assets/illustrations/cherry.svg',
                'Kiraz koruluğu biyomu ve kiraz yaprakları hakkında kaynaklı bilgi.',
            ],
            [
                'nether-antik-kalinti-rehberi',
                'Nether: antik kalıntı ve netherit yolculuğu',
                'Antik kalıntılar ile netherit arasındaki ilişkiyi ve Nether keşfinde dikkat edilmesi gerekenleri öğren.',
                '<h2>Antik kalıntı nedir?</h2>'
                . '<p>Antik kalıntı, Nether bölgesinde bulunan ve netherit üretim zinciriyle ilişkili özel bir bloktur. Netherit yükseltmeleri için farklı malzemeler ve işleme adımları gerekir.</p>'
                . '<h2>Keşif ipuçları</h2>'
                . '<p>Nether keşfi sırasında ateş, lav ve tehlikeli yaratıklara karşı hazırlık önemlidir. Güvenli bir dönüş rotası, dayanıklı ekipman ve yeterli yiyecek taşımak yararlı olabilir.</p>'
                . '<p>Kaynak: <a href="https://www.minecraft.net/en-us/article/block-week--ancient-debris" rel="noopener noreferrer" target="_blank">Minecraft — Haftanın bloğu: Antik kalıntı</a>.</p>',
                '/assets/illustrations/travel.svg',
                'Nether keşfi, antik kalıntı ve netherit hakkında rehber.',
            ],
        ];

        $insert = $pdo->prepare(
            "INSERT IGNORE INTO content_posts
                (category_id, slug, title, excerpt, body_html, cover_image_url,
                 status, allow_comments, meta_description, published_at)
             VALUES (?, ?, ?, ?, ?, ?, 'published', 1, ?, UTC_TIMESTAMP())"
        );
        foreach ($posts as [$slug, $title, $excerpt, $body, $image, $meta]) {
            $insert->execute([
                $categoryId, $slug, $title, $excerpt, $body, $image, $meta,
            ]);
        }
    }
};


