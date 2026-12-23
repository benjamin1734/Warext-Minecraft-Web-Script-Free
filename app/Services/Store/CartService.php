<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Store;

use Warext\MinecraftWeb\Repositories\CartRepository;
use Warext\MinecraftWeb\Repositories\StoreProductRepository;

final class CartService
{
    public function __construct(
        private readonly CartRepository $carts,
        private readonly StoreProductRepository $products,
        private readonly StorePricingService $pricing,
        private readonly CheckoutTaxService $tax
    ) {
    }

    public function add(int $userId, int $productId, int $quantity): void
    {
        $quantity = max(1, $quantity);
        $product = $this->products->find($productId);

        if ($product === null || !$this->purchasable($product)) {
            throw new \InvalidArgumentException('Product is not available for purchase.');
        }

        $cartId = $this->carts->getOrCreate($userId);
        $existing = 0;
        foreach ($this->carts->items($cartId) as $item) {
            if ((int) $item['product_id'] === $productId) {
                $existing = (int) $item['quantity'];
                break;
            }
        }

        $target = $existing + $quantity;
        $this->assertQuantity($product, $target);
        $this->carts->add($cartId, $productId, $quantity);
    }

    public function update(int $userId, int $productId, int $quantity): void
    {
        $cart = $this->carts->findByUser($userId);
        if ($cart === null) {
            throw new \InvalidArgumentException('Cart not found.');
        }

        if ($quantity <= 0) {
            $this->carts->remove((int) $cart['id'], $productId);
            return;
        }

        $product = $this->products->find($productId);
        if ($product === null || !$this->purchasable($product)) {
            throw new \InvalidArgumentException('Product is not available for purchase.');
        }

        $this->assertQuantity($product, $quantity);
        $this->carts->setQuantity((int) $cart['id'], $productId, $quantity);
    }

    public function remove(int $userId, int $productId): void
    {
        $cart = $this->carts->findByUser($userId);
        if ($cart !== null) {
            $this->carts->remove((int) $cart['id'], $productId);
        }
    }

    public function clear(int $userId): void
    {
        $cart = $this->carts->findByUser($userId);
        if ($cart !== null) {
            $this->carts->clear((int) $cart['id']);
        }
    }

    /**
     * @return array{
     *   cart:?array<string,mixed>,
     *   lines:list<array<string,mixed>>,
     *   currency:string,
     *   subtotal_minor:int,
     *   discount_minor:int,
     *   tax_rate_percent:int,
     *   tax_minor:int,
     *   total_minor:int,
     * }
     */
    public function quote(int $userId): array
    {
        $cart = $this->carts->findByUser($userId);
        if ($cart === null) {
            return [
                'cart' => null,
                'lines' => [],
                'currency' => 'TRY',
                'subtotal_minor' => 0,
                'discount_minor' => 0,
                'tax_rate_percent' => $this->tax->ratePercent(),
                'tax_minor' => 0,
                'total_minor' => 0,
            ];
        }

        $lines = [];
        $currency = null;
        $subtotal = 0;

        foreach ($this->carts->items((int) $cart['id']) as $item) {
            if (!$this->purchasable($item)) {
                throw new \InvalidArgumentException(
                    'A cart product is no longer available. Remove it before checkout.'
                );
            }

            $quantity = (int) $item['quantity'];
            $this->assertQuantity($item, $quantity);
            $price = $this->pricing->price($item);

            if ($currency === null) {
                $currency = $price['currency'];
            } elseif ($currency !== $price['currency']) {
                throw new \InvalidArgumentException('Mixed-currency carts are not supported.');
            }

            $lineTotal = (int) $price['effective_minor'] * $quantity;
            $subtotal += $lineTotal;
            $item['unit_price_minor'] = (int) $price['effective_minor'];
            $item['unit_price_formatted'] = $price['formatted'];
            $item['line_total_minor'] = $lineTotal;
            $item['line_total_formatted'] = Money::format($lineTotal, $price['currency']);
            $lines[] = $item;
        }

        $currency ??= 'TRY';
        $discount = 0;
        $taxRatePercent = $this->tax->ratePercent();
        $taxMinor = $this->tax->amountMinor(max(0, $subtotal - $discount), $taxRatePercent);

        return [
            'cart' => $cart,
            'lines' => $lines,
            'currency' => $currency,
            'subtotal_minor' => $subtotal,
            'discount_minor' => $discount,
            'tax_rate_percent' => $taxRatePercent,
            'tax_minor' => $taxMinor,
            'total_minor' => max(0, $subtotal - $discount) + $taxMinor,
        ];
    }

    /** @param array<string,mixed> $product */
    private function purchasable(array $product): bool
    {
        if ((string) ($product['status'] ?? '') !== 'active') {
            return false;
        }
        if (array_key_exists('category_active', $product) && (int) $product['category_active'] !== 1) {
            return false;
        }

        $publishedAt = $product['published_at'] ?? null;

        return $publishedAt === null
            || strtotime((string) $publishedAt . ' UTC') <= time();
    }

    /** @param array<string,mixed> $product */
    private function assertQuantity(array $product, int $quantity): void
    {
        if ($quantity < 1) {
            throw new \InvalidArgumentException('Quantity must be at least one.');
        }

        $limit = $product['per_order_limit'] !== null
            ? (int) $product['per_order_limit']
            : null;
        if ($limit !== null && $quantity > $limit) {
            throw new \InvalidArgumentException('Product per-order quantity limit exceeded.');
        }

        if (
            (string) $product['stock_mode'] === 'finite'
            && $quantity > (int) $product['stock_quantity']
        ) {
            throw new \InvalidArgumentException('Requested quantity exceeds available stock.');
        }
    }
}
