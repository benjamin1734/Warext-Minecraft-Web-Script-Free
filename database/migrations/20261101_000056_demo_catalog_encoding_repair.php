<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string { return '20261101_000056_demo_catalog_encoding_repair'; }

    public function up(PDO $pdo): void
    {
        $short = $pdo->prepare(
            "UPDATE store_products
             SET short_description = 'Sunucu içi dijital ayrıcalık.'
             WHERE sku LIKE 'WAREXT-DEMO-%'
               AND (short_description LIKE '%Ã%' OR short_description LIKE '%Â%' OR short_description LIKE '%�%')"
        );
        $short->execute();

        $description = $pdo->prepare(
            "UPDATE store_products
             SET description = CASE sku
                 WHEN 'WAREXT-DEMO-001' THEN 'VIP rütbesi ve ayrıcalıkları sunucu ayarlarına göre belirlenir.'
                 WHEN 'WAREXT-DEMO-002' THEN 'MVP rütbesi ve ayrıcalıkları sunucu ayarlarına göre belirlenir.'
                 WHEN 'WAREXT-DEMO-003' THEN 'Kasa içeriği ve açma koşulları sunucu tarafından yapılandırılır.'
                 WHEN 'WAREXT-DEMO-004' THEN 'Anahtarın kullanılacağı kasa ve teslimat koşulları sunucuya göre belirlenir.'
                 WHEN 'WAREXT-DEMO-005' THEN '5.000 coin paketinin kullanım ve teslimat koşulları sunucu ayarlarına bağlıdır.'
             END
             WHERE sku LIKE 'WAREXT-DEMO-%'
               AND (description LIKE '%Ã%' OR description LIKE '%Â%' OR description LIKE '%�%')"
        );
        $description->execute();
    }
};

