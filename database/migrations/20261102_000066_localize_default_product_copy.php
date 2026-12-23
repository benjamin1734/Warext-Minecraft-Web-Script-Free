<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

/** Replaces only untouched placeholder copy on the built-in sample catalog. */
return new class implements MigrationInterface {
    public function id(): string
    {
        return '20261102_000066_localize_default_product_copy';
    }

    public function up(PDO $pdo): void
    {
        $copy = [
            'WAREXT-DEMO-001' => 'VIP rütbesi ve ayrıcalıkları sunucu ayarlarına göre belirlenir.',
            'WAREXT-DEMO-002' => 'MVP rütbesi ve ayrıcalıkları sunucu ayarlarına göre belirlenir.',
            'WAREXT-DEMO-003' => 'Kasa içeriği ve açma koşulları sunucu tarafından yapılandırılır.',
            'WAREXT-DEMO-004' => 'Anahtarın kullanılacağı kasa ve teslimat koşulları sunucuya göre belirlenir.',
            'WAREXT-DEMO-005' => '5.000 coin paketinin kullanım ve teslimat koşulları sunucu ayarlarına bağlıdır.',
        ];
        $select = $pdo->prepare('SELECT name, description FROM store_products WHERE sku = ? LIMIT 1');
        $update = $pdo->prepare('UPDATE store_products SET description = ? WHERE sku = ? AND description = ?');
        foreach ($copy as $sku => $description) {
            $select->execute([$sku]);
            $product = $select->fetch(PDO::FETCH_ASSOC);
            if (!is_array($product)) {
                continue;
            }
            $old = (string) $product['name'] . ' demo ürünü.';
            if ((string) $product['description'] === $old) {
                $update->execute([$description, $sku, $old]);
            }
        }
    }
};
