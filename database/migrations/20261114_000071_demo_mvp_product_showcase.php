<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

/** Adds approved sample highlights and existing local artwork to the demo MVP only. */
return new class implements MigrationInterface {
    public function id(): string
    {
        return '20261114_000071_demo_mvp_product_showcase';
    }

    public function up(PDO $pdo): void
    {
        $description = "Bu ayrıcalıklar örnek mağaza içeriğidir; sunucunuza göre yönetim panelinden düzenleyin.\n"
            . "• Özel MVP etiketi ve renkli isim\n"
            . "• Özel sohbet rengi\n"
            . "• 10.000 Coin başlangıç bakiyesi\n"
            . "• Özel ışınlanma komutları\n"
            . "• Özel kozmetik öğelere erişim\n"
            . "• Daha fazla ev hakkı (10 ev)\n"
            . "• Öncelikli giriş ve sıra atlama";

        $pdo->prepare(
            'UPDATE store_products
             SET description = ?
             WHERE sku = ? AND description IN (?, ?, ?)'
        )->execute([
            $description,
            'WAREXT-DEMO-002',
            'MVP rütbesi ve ayrıcalıkları sunucu ayarlarına göre belirlenir.',
            'MVP Rütbesi demo ürünü.',
            'MVP rütbesi demo ürünü.',
        ]);

        $pdo->prepare(
            'UPDATE store_product_images i
             INNER JOIN store_products p ON p.id = i.product_id
             SET i.image_url = ?, i.alt_text = p.name
             WHERE p.sku = ? AND i.sort_order = 0
               AND i.image_url IN (?, ?, ?)'
        )->execute([
            '/assets/illustrations/rank-mvp-v4.webp',
            'WAREXT-DEMO-002',
            '/assets/illustrations/rank-mvp.svg',
            '/assets/illustrations/crates.svg',
            '/assets/illustrations/ranks.svg',
        ]);

        $gallery = [
            [1, '/assets/illustrations/rank-mvp-v3.png', 'MVP rütbesi, geniş görünüm'],
            [2, '/assets/illustrations/rank-mvp-thumb-v4.jpg', 'MVP rütbesi, ön izleme'],
            [3, '/assets/illustrations/rank-mvp-thumb-v3.jpg', 'MVP rütbesi, alternatif ön izleme'],
        ];
        $insert = $pdo->prepare(
            'INSERT INTO store_product_images (product_id, image_url, alt_text, sort_order)
             SELECT p.id, ?, ?, ?
             FROM store_products p
             WHERE p.sku = ?
               AND NOT EXISTS (
                   SELECT 1 FROM store_product_images i
                   WHERE i.product_id = p.id AND i.image_url = ?
               )'
        );
        foreach ($gallery as [$sortOrder, $url, $alt]) {
            $insert->execute([$url, $alt, $sortOrder, 'WAREXT-DEMO-002', $url]);
        }
    }
};
