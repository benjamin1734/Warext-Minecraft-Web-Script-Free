<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20261101_000057_seeded_legal_page_encoding_repair';
    }

    public function up(PDO $pdo): void
    {
        $pages = [
            'kullanim-kosullari' => [
                'title' => 'Kullanım Koşulları',
                'content' => "Warext Minecraft Web Script kullanım koşulları bu sayfada yayımlanır.\n\nSite yöneticisi kendi hizmet koşullarını ve topluluk kurallarını burada yayımlayabilir.",
            ],
            'gizlilik' => [
                'title' => 'Gizlilik',
                'content' => "Gizlilik ve veri işleme açıklamaları bu sayfada yayımlanır.\n\nKurulum sahibi gerçek hizmetine uygun gizlilik metnini yayına almadan önce güncellemelidir.",
            ],
            'kvkk-aydinlatma' => [
                'title' => 'KVKK Aydınlatma Metni',
                'content' => "Bu alan KVKK aydınlatma metninin yayınlanması için ayrılmıştır.\n\nKurulum sahibi veri sorumlusu bilgileri ve kendi işleme faaliyetlerine uygun metni sağlamalıdır.",
            ],
            'kurallar' => [
                'title' => 'Topluluk Kuralları',
                'content' => 'Topluluk kuralları ve sunucu kullanım ilkeleri.',
                'content_html' => '<h2>Topluluk kuralları</h2>'
                    . '<p>Herkes için güvenli, adil ve anlaşılır bir topluluk ortamı hedeflenir.</p>'
                    . '<ul>'
                    . '<li>Diğer oyunculara ve topluluk üyelerine saygılı davran.</li>'
                    . '<li>Spam, dolandırıcılık, izinsiz reklam ve yanıltıcı içerik paylaşma.</li>'
                    . '<li>Hile, exploit veya diğer oyunculara haksız avantaj sağlayan yöntemleri kullanma.</li>'
                    . '<li>Kişisel bilgileri izinsiz paylaşma ve başkalarının hesap güvenliğini tehlikeye atma.</li>'
                    . '<li>Sunucuya özel ek kurallar yayımlandığında bunlara da uy.</li>'
                    . '</ul>'
                    . '<p>Kurulum yöneticisi bu metni kendi topluluk politikasına göre düzenleyebilir.</p>',
            ],
            'hakkimizda' => [
                'title' => 'Hakkımızda',
                'content' => 'Sunucu topluluğu ve platform hakkında bilgi.',
                'content_html' => '<h2>Topluluk ve platform</h2>'
                    . '<p>Bu alan sunucu yöneticisinin topluluğunu, ekibini, oyun deneyimini ve iletişim yaklaşımını tanıtması için hazırlanmıştır.</p>'
                    . '<p>Kurulum yöneticisi bu metni kendi sunucu bilgileriyle güncelleyebilir.</p>',
            ],
        ];

        $select = $pdo->prepare(
            'SELECT id, title, content, content_html FROM pages WHERE slug = ? LIMIT 1'
        );
        $updateTitle = $pdo->prepare('UPDATE pages SET title = ? WHERE id = ? AND title = ?');
        $updateContent = $pdo->prepare('UPDATE pages SET content = ? WHERE id = ? AND content = ?');
        $updateHtml = $pdo->prepare('UPDATE pages SET content_html = ? WHERE id = ? AND content_html = ?');

        foreach ($pages as $slug => $expected) {
            $select->execute([$slug]);
            $page = $select->fetch(PDO::FETCH_ASSOC);
            if (!is_array($page)) {
                continue;
            }

            $titleVariants = $this->encodingVariants($expected['title']);
            if (in_array((string) $page['title'], $titleVariants, true)
                && (string) $page['title'] !== $expected['title']) {
                $updateTitle->execute([$expected['title'], (int) $page['id'], (string) $page['title']]);
            }

            $contentVariants = $this->encodingVariants($expected['content']);
            if (in_array((string) $page['content'], $contentVariants, true)
                && (string) $page['content'] !== $expected['content']) {
                $updateContent->execute([$expected['content'], (int) $page['id'], (string) $page['content']]);
            }

            if (isset($expected['content_html']) && is_string($page['content_html'])) {
                $htmlVariants = $this->encodingVariants($expected['content_html']);
                if (in_array($page['content_html'], $htmlVariants, true)
                    && $page['content_html'] !== $expected['content_html']) {
                $updateHtml->execute([$expected['content_html'], (int) $page['id'], (string) $page['content_html']]);
                }
            }
        }
    }

    /** @return list<string> */
    private function encodingVariants(string $value): array
    {
        $variants = [$value];
        for ($pass = 0; $pass < 2; $pass++) {
            $next = mb_convert_encoding($variants[array_key_last($variants)], 'UTF-8', 'Windows-1252');
            if (!is_string($next) || !mb_check_encoding($next, 'UTF-8') || $next === $variants[array_key_last($variants)]) {
                break;
            }
            $variants[] = $next;
        }
        return $variants;
    }
};
