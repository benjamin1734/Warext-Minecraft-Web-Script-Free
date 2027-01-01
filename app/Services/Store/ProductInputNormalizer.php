<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Store;

use Warext\MinecraftWeb\Repositories\StoreProductRepository;

final class ProductInputNormalizer
{
    public function __construct(private readonly StoreProductRepository $products) {}

    /** @param array<string,mixed> $input @return array<string,mixed> */
    public function normalize(array $input, ?int $productId = null): array
    {
        $input['delivery_mode'] = 'inventory';
        $input['currency'] = 'TRY';
        if ($productId === null) {
            $input['sku'] = '';
            $input['slug'] = $this->uniqueSlug((string)($input['name'] ?? ''));
        } else {
            $current = $this->products->find($productId);
            if ($current === null) throw new \InvalidArgumentException('Ürün bulunamadı.');
            $input['slug'] = (string)$current['slug'];
            $input['sku'] = (string)($current['sku'] ?? '');
        }

        if (!in_array((string)($input['stock_mode'] ?? ''), ['finite', 'unlimited'], true)) {
            $input['stock_mode'] = 'unlimited';
        }
        if ($input['stock_mode'] === 'unlimited') $input['stock_quantity'] = 0;
        if (!empty($input['discount_active'])) {
            $regular = trim((string)($input['regular_price'] ?? ''));
            $discounted = trim((string)($input['discounted_price'] ?? ''));
            if ($regular === '' || $discounted === '') throw new \InvalidArgumentException('İndirim için iki fiyatı da girin.');
            if (Money::parseMinor($regular) <= Money::parseMinor($discounted)) {
                throw new \InvalidArgumentException('İndirimsiz fiyat indirimli fiyattan yüksek olmalı.');
            }
            $input['compare_at'] = $regular;
            $input['base_price'] = $discounted;
        } else {
            $input['compare_at'] = '';
        }
        return $input;
    }

    private function uniqueSlug(string $name): string
    {
        $value = strtr(mb_strtolower(trim($name), 'UTF-8'), [
            'ç'=>'c','ğ'=>'g','ı'=>'i','ö'=>'o','ş'=>'s','ü'=>'u',
        ]);
        $value = trim((string)preg_replace('/[^a-z0-9]+/', '-', $value), '-');
        $base = mb_substr($value === '' ? 'urun' : $value, 0, 175);
        $used = [];
        foreach ($this->products->all() as $product) $used[(string)$product['slug']] = true;
        $slug = $base;
        for ($suffix = 2; isset($used[$slug]); $suffix++) {
            $slug = mb_substr($base, 0, 175 - strlen((string)$suffix)) . $suffix;
        }
        return $slug;
    }
}
