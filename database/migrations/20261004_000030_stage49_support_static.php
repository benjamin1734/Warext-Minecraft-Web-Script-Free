<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20261004_000030_stage49_support_static';
    }

    public function up(PDO $pdo): void
    {
        $page = $pdo->prepare(
            "INSERT IGNORE INTO pages
                (slug, title, content, content_html, page_type, status, is_published,
                 show_in_footer, sort_order, published_at)
             VALUES (?, ?, ?, ?, ?, 'published', 1, 1, ?, UTC_TIMESTAMP())"
        );

        $page->execute([
            'kurallar',
            'Topluluk Kuralları',
            'Topluluk kuralları ve sunucu kullanım ilkeleri.',
            '<h2>Topluluk kuralları</h2>'
            . '<p>Herkes için güvenli, adil ve anlaşılır bir topluluk ortamı hedeflenir.</p>'
            . '<ul>'
            . '<li>Diğer oyunculara ve topluluk üyelerine saygılı davran.</li>'
            . '<li>Spam, dolandırıcılık, izinsiz reklam ve yanıltıcı içerik paylaşma.</li>'
            . '<li>Hile, exploit veya diğer oyunculara haksız avantaj sağlayan yöntemleri kullanma.</li>'
            . '<li>Kişisel bilgileri izinsiz paylaşma ve başkalarının hesap güvenliğini tehlikeye atma.</li>'
            . '<li>Sunucuya özel ek kurallar yayımlandığında bunlara da uy.</li>'
            . '</ul>'
            . '<p>Kurulum yöneticisi bu metni kendi topluluk politikasına göre düzenleyebilir.</p>',
            'rules',
            40,
        ]);

        $page->execute([
            'hakkimizda',
            'Hakkımızda',
            'Sunucu topluluğu ve platform hakkında bilgi.',
            '<h2>Topluluk ve platform</h2>'
            . '<p>Bu alan sunucu yöneticisinin topluluğunu, ekibini, oyun deneyimini ve iletişim yaklaşımını tanıtması için hazırlanmıştır.</p>'
            . '<p>Kurulum yöneticisi bu metni kendi sunucu bilgileriyle güncelleyebilir.</p>',
            'about',
            50,
        ]);
    }
};
