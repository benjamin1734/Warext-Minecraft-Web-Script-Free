<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services;

/** Public, Turkish-language overview of features reserved for Warext Pro. */
final class ProFeatureCatalog
{
    /** @return array<string,array{name:string,description:string}> */
    public static function all(): array
    {
        return [
            'applications' => ['name' => 'Başvuru sistemi', 'description' => 'Başvuru formları oluşturmayı, oyuncu yanıtlarını almayı ve değerlendirmeyi sağlar.'],
            'forum' => ['name' => 'Forum ve öneriler', 'description' => 'Topluluk konularını, yanıtları ve oyuncu önerilerini yönetir.'],
            'support' => ['name' => 'Destek sistemi', 'description' => 'Oyuncuların destek talepleri açmasını ve yönetimin bunları takip etmesini sağlar.'],
            'rewards' => ['name' => 'Ödül ve oyun sistemi', 'description' => 'Sandık, piyango, çekiliş, günlük ödül serisi ve oy ödüllerini yönetir.'],
            'coupons' => ['name' => 'Kuponlar', 'description' => 'İndirim kuponları tanımlayıp mağaza siparişlerinde kullanmayı sağlar.'],
            'gift-cards' => ['name' => 'Hediye kartları', 'description' => 'Ön ödemeli hediye kartları oluşturup kullanıma sunar.'],
            'wallet-transfers' => ['name' => 'Bakiye transferi', 'description' => 'Oyuncuların cüzdan bakiyelerini birbirine aktarmasını destekler.'],
            'player-activity' => ['name' => 'Oyuncu etkinliği', 'description' => 'Oyuncu etkinliğini ve ilgili yönetim verilerini takip eder.'],
            'command-templates' => ['name' => 'Komut şablonları', 'description' => 'Ürün teslimatı için tekrar kullanılabilir oyun içi komutlar tanımlar.'],
            'authme' => ['name' => 'AuthMe bağlantısı', 'description' => 'Web hesabı ile Minecraft AuthMe hesabı arasında bağlantı kurar.'],
            'luckperms' => ['name' => 'LuckPerms eşitlemesi', 'description' => 'Site rolleri ile LuckPerms gruplarının eşitlenmesini sağlar.'],
            'advanced-support' => ['name' => 'Gelişmiş destek araçları', 'description' => 'Mağaza ve topluluk iş akışları için ek yönetim seçenekleri sunar.'],
            'payments' => ['name' => 'Ödeme sağlayıcıları', 'description' => 'iyzico, PayTR, Stripe ve PayPal arasından uygun sağlayıcıları yapılandırıp tek bir firmaya bağlı kalmadan ödeme almanı sağlar.'],
            'languages' => ['name' => 'Geniş dahili dil kataloğu', 'description' => 'Türkçe ve İngilizceye ek Warext tarafından sunulan dahili dil kataloglarını kullanır.'],
            'themes' => ['name' => 'Gelişmiş temalar', 'description' => 'Desteklenen ücretsiz veya ücretli tema paketlerini yüklemeyi ve özel tema eklemeyi sağlar.'],
        ];
    }

    public static function selectedName(string $key): ?string
    {
        if ($key === 'global-vip') {
            return 'Global VIP Sistemi';
        }
        if ($key === 'vip-features') {
            return 'VIP Özellik ve Karşılaştırma Sistemi';
        }
        if ($key === 'vip-deliveries') {
            return 'Global VIP Çoklu Sunucu Teslimatı';
        }
        $aliases = [
            'daily-rewards' => 'rewards',
            'reward-definitions' => 'rewards',
            'advanced-support-tools' => 'advanced-support',
            'payment-providers' => 'payments',
            'multilingual' => 'languages',
            'advanced-themes' => 'themes',
        ];
        $key = $aliases[$key] ?? $key;
        return self::all()[$key]['name'] ?? null;
    }
}
