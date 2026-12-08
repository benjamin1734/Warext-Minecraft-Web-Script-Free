<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\View\Homepage;

final class HomepageSectionRegistry
{
    /**
     * @return array<string,array{
     *   label:string,
     *   default_variant:string,
     *   variants:list<string>,
     *   config:array<string,array<string,mixed>>
     * }>
     */
    public static function definitions(): array
    {
        return [
            'announcement' => self::section('Duyuru Bandı', 'bar', ['bar', 'card'], [
                'title' => self::text('Başlık', ''),
            ]),
            'hero' => self::section('Hero', 'split', ['split', 'centered', 'artwork', 'video-ready', 'minimal', 'server-hud'], [
                'eyebrow' => self::text('Eyebrow', 'Minecraft Sunucusu'),
                'title' => self::text('Başlık', 'Yeni dünyalara bağlan.'),
                'subtitle' => self::textarea('Alt başlık', 'Warext, oyuncuları bir araya getiren modern ve kapsayıcı bir Minecraft topluluğudur.'),
                'cta1_label' => self::text('CTA 1 etiketi', 'Sunucuya Katıl'),
                'cta1_url' => self::url('CTA 1 URL', '/magaza'),
                'cta2_label' => self::text('CTA 2 etiketi', 'Topluluğu Keşfet'),
                'cta2_url' => self::url('CTA 2 URL', '/uyeler'),
                'background_image' => self::url('Arka plan görseli', ''),
                'overlay' => self::enum('Overlay', 'soft', ['none', 'soft', 'strong']),
                'focal_point' => self::enum('Odak noktası', 'center', ['center', 'top', 'bottom', 'left', 'right']),
                'min_height' => self::number('Minimum yükseklik', 520, 300, 900),
                'alignment' => self::enum('Hizalama', 'left', ['left', 'center', 'right']),
                'server_widget' => self::toggle('Sunucu widgetı', true),
            ]),
            'server_status' => self::section('Sunucu Durumu', 'hud', ['hud', 'card', 'minimal'], [
                'title' => self::text('Başlık', 'Sunucu Durumu'),
            ]),
            'server_ip' => self::section('Sunucu IP', 'compact', ['compact', 'card'], [
                'title' => self::text('Başlık', 'Sunucuya Bağlan'),
                'label' => self::text('Buton etiketi', 'IP Kopyala'),
                'address' => self::text('Özel adres (boşsa primary server)', ''),
            ]),
            'discord' => self::section('Discord', 'card', ['card', 'split'], [
                'title' => self::text('Başlık', 'Discord Topluluğu'),
                'subtitle' => self::textarea('Açıklama', 'Duyurular, etkinlikler ve topluluk sohbeti için Discord’a katıl.'),
                'url' => self::url('Discord URL', ''),
                'label' => self::text('CTA etiketi', 'Discord’a Katıl'),
            ]),
            'featured_news' => self::section('Öne Çıkan Haberler', 'spotlight', ['spotlight', 'cards'], [
                'title' => self::text('Başlık', 'Öne Çıkan Haberler'),
                'limit' => self::number('Adet', 3, 1, 8),
            ]),
            'latest_news' => self::section('Son Haberler', 'cards', ['cards', 'list'], [
                'title' => self::text('Başlık', 'Son Haberler'),
                'limit' => self::number('Adet', 6, 1, 12),
            ]),
            'featured_products' => self::section('Öne Çıkan Ürünler', 'grid', ['grid', 'carousel-ready'], [
                'title' => self::text('Başlık', 'Öne Çıkan Ürünler'),
                'limit' => self::number('Adet', 4, 1, 12),
            ]),
            'store_categories' => self::section('Mağaza Kategorileri', 'grid', ['grid', 'chips'], [
                'title' => self::text('Başlık', 'Kategoriler'),
                'limit' => self::number('Adet', 8, 1, 16),
            ]),
            'campaigns' => self::section('Kampanyalar', 'banner', ['banner', 'cards'], [
                'title' => self::text('Başlık', 'Aktif Kampanyalar'),
                'limit' => self::number('Adet', 3, 1, 8),
                'showcase_label' => self::text('Vitrin etiketi (isteğe bağlı)', ''),
                'showcase_status' => self::text('Durum rozeti (isteğe bağlı)', ''),
                'showcase_image_url' => self::url('Vitrin görseli', '/assets/illustrations/active-event-mining-v1.webp'),
                'showcase_cta_label' => self::text('Vitrin butonu', 'Duyuruyu Gör'),
                'showcase_url' => self::url('Vitrin bağlantısı', '/duyurular'),
            ]),
            'staff' => self::section('Ekip', 'grid', ['grid', 'compact'], [
                'title' => self::text('Başlık', 'Ekibimiz'),
                'limit' => self::number('Adet', 6, 1, 16),
                'role_keys' => self::text('Rol anahtarları', 'administrator'),
            ]),
            'applications' => self::section('Başvurular CTA', 'split', ['split', 'card'], [
                'title' => self::text('Başlık', 'Ekibe Katıl'),
                'subtitle' => self::textarea('Açıklama', 'Açık başvuru formlarını incele ve topluluğa katkı sağla.'),
                'limit' => self::number('Form adedi', 4, 1, 8),
            ]),
            'statistics' => self::section('İstatistikler', 'grid', ['grid', 'compact'], [
                'title' => self::text('Başlık', 'Topluluk İstatistikleri'),
            ]),
            'social' => self::section('Sosyal Bağlantılar', 'buttons', ['buttons', 'cards'], [
                'title' => self::text('Başlık', 'Bizi Takip Et'),
                'discord_url' => self::url('Discord', ''),
                'youtube_url' => self::url('YouTube', ''),
                'instagram_url' => self::url('Instagram', ''),
                'tiktok_url' => self::url('TikTok', ''),
                'x_url' => self::url('X / Twitter', ''),
            ]),
            'custom' => self::section('Özel Zengin İçerik', 'prose', ['prose', 'card'], [
                'title' => self::text('Başlık', ''),
                'body_html' => self::rich('İçerik', ''),
            ]),
            'footer_cta' => self::section('Footer CTA', 'banner', ['banner', 'card'], [
                'title' => self::text('Başlık', 'Maceraya Hazır mısın?'),
                'subtitle' => self::textarea('Açıklama', 'Topluluğa katıl ve sunucuda yerini al.'),
                'label' => self::text('CTA etiketi', 'Hemen Başla'),
                'url' => self::url('CTA URL', '/register'),
            ]),
        ];
    }

    /** @return list<string> */
    public static function keys(): array
    {
        return array_keys(self::definitions());
    }

    /** @return list<string> */
    public static function defaultPreset(): array
    {
        return [
            'announcement',
            'hero',
            'server_status',
            'server_ip',
            'discord',
            'featured_news',
            'featured_products',
            'store_categories',
            'campaigns',
            'staff',
            'applications',
            'statistics',
            'social',
            'footer_cta',
        ];
    }

    /** @return array<string,mixed>|null */
    public static function definition(string $key): ?array
    {
        $definitions = self::definitions();
        return $definitions[$key] ?? null;
    }

    /**
     * @param list<string> $variants
     * @param array<string,array<string,mixed>> $config
     * @return array{label:string,default_variant:string,variants:list<string>,config:array<string,array<string,mixed>>}
     */
    private static function section(string $label, string $variant, array $variants, array $config): array
    {
        return [
            'label' => $label,
            'default_variant' => $variant,
            'variants' => $variants,
            'config' => $config,
        ];
    }

    /** @return array<string,mixed> */
    private static function text(string $label, string $default): array
    {
        return ['type' => 'text', 'label' => $label, 'default' => $default, 'max' => 240];
    }

    /** @return array<string,mixed> */
    private static function textarea(string $label, string $default): array
    {
        return ['type' => 'textarea', 'label' => $label, 'default' => $default, 'max' => 1200];
    }

    /** @return array<string,mixed> */
    private static function url(string $label, string $default): array
    {
        return ['type' => 'url', 'label' => $label, 'default' => $default, 'max' => 500];
    }

    /** @param list<string> $options
     *  @return array<string,mixed>
     */
    private static function enum(string $label, string $default, array $options): array
    {
        return ['type' => 'enum', 'label' => $label, 'default' => $default, 'options' => $options];
    }

    /** @return array<string,mixed> */
    private static function number(string $label, int $default, int $min, int $max): array
    {
        return ['type' => 'number', 'label' => $label, 'default' => $default, 'min' => $min, 'max' => $max];
    }

    /** @return array<string,mixed> */
    private static function toggle(string $label, bool $default): array
    {
        return ['type' => 'toggle', 'label' => $label, 'default' => $default];
    }

    /** @return array<string,mixed> */
    private static function rich(string $label, string $default): array
    {
        return ['type' => 'rich_html', 'label' => $label, 'default' => $default, 'max' => 12000];
    }
}
