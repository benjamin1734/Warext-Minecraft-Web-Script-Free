<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Store;

use Warext\MinecraftWeb\Repositories\CartRepository;
use Warext\MinecraftWeb\Repositories\OrderRepository;
use Warext\MinecraftWeb\Repositories\StoreProductLockRepository;
use Warext\MinecraftWeb\Repositories\StoreProductRepository;
use Warext\MinecraftWeb\Repositories\UserRepository;

final class CheckoutService
{
    public function __construct(
        private readonly \PDO $pdo,
        private readonly CartRepository $carts,
        private readonly OrderRepository $orders,
        private readonly StoreProductRepository $products,
        private readonly StoreProductLockRepository $productLocks,
        private readonly StorePricingService $pricing,
        private readonly UserRepository $users,
        private readonly CheckoutTaxService $tax
    ) {
    }

    /** @return array<string,mixed> */
    public function checkout(int $userId): array
    {
        $cart = $this->carts->findByUser($userId);
        if ($cart === null) {
            throw new \InvalidArgumentException('Cart is empty.');
        }

        $cartItems = $this->carts->items((int) $cart['id']);
        if ($cartItems === []) {
            throw new \InvalidArgumentException('Cart is empty.');
        }

        $user = $this->users->findById($userId);
        if ($user === null) {
            throw new \InvalidArgumentException('User not found.');
        }

        $this->pdo->beginTransaction();

        try {
            $lines = [];
            $currency = null;
            $subtotal = 0;
            $requiresMinecraftUsername = false;

            foreach ($cartItems as $cartItem) {
                $quantity = (int) $cartItem['quantity'];
                $productId = (int) $cartItem['product_id'];
                $product = $this->productLocks->lockPurchasable($productId);

                if ($product === null || !$this->purchasable($product)) {
                    throw new \InvalidArgumentException(
                        'A cart product is no longer available.'
                    );
                }

                $this->assertQuantity($product, $quantity);
                $price = $this->pricing->price($product);

                if ($currency === null) {
                    $currency = $price['currency'];
                } elseif ($currency !== $price['currency']) {
                    throw new \InvalidArgumentException(
                        'Mixed-currency carts are not supported.'
                    );
                }

                $targets = $this->products->serverTargets($productId);
                $commands = $this->products->commands($productId);
                $deliveryMode = (string) ($product['delivery_mode'] ?? 'minecraft');
                if ($deliveryMode === 'minecraft') {
                    $this->assertDeliveryConfiguration($targets, $commands);
                    $requiresMinecraftUsername = true;
                } elseif ($deliveryMode !== 'inventory') {
                    throw new \InvalidArgumentException(
                        'Product delivery mode is invalid.'
                    );
                }

                $lineTotal = (int) $price['effective_minor'] * $quantity;
                $subtotal += $lineTotal;

                $lines[] = [
                    'product_id' => $productId,
                    'category_id' => (int) $product['category_id'],
                    'quantity' => $quantity,
                    'line_total_minor' => $lineTotal,
                    'product' => $product,
                    'price' => $price,
                    'targets' => $targets,
                    'commands' => $commands,
                ];
            }

            $minecraftUsername = trim((string) ($user['username'] ?? ''));
            if ($requiresMinecraftUsername && $minecraftUsername === '') {
                throw new \InvalidArgumentException(
                    'Minecraft username must be set in your profile before checkout.'
                );
            }

            $discount = 0;
            $taxRatePercent = $this->tax->ratePercent();
            $taxMinor = $this->tax->amountMinor(max(0, $subtotal - $discount), $taxRatePercent);
            $total = max(0, $subtotal - $discount) + $taxMinor;

            foreach ($lines as $line) {
                $product = $line['product'];
                if ((string) $product['stock_mode'] === 'finite') {
                    $this->productLocks->decrementStock(
                        (int) $line['product_id'],
                        (int) $line['quantity']
                    );
                }
            }

            $orderId = $this->orders->create([
                'public_id' => $this->publicId(),
                'order_number' => $this->orderNumber(),
                'user_id' => $userId,
                'status' => 'pending_payment',
                'currency' => $currency,
                'subtotal_minor' => $subtotal,
                'discount_minor' => $discount,
                'tax_minor' => $taxMinor,
                'tax_rate_percent' => $taxRatePercent,
                'total_minor' => $total,
                'minecraft_username_snapshot' => $minecraftUsername !== ''
                    ? $minecraftUsername
                    : null,
            ]);

            foreach ($lines as $line) {
                $product = $line['product'];
                $price = $line['price'];

                $this->orders->addItem($orderId, [
                    'product_id' => (int) $line['product_id'],
                    'product_public_id_snapshot' => (string) $product['public_id'],
                    'product_name_snapshot' => (string) $product['name'],
                    'product_slug_snapshot' => (string) $product['slug'],
                    'sku_snapshot' => $product['sku'] !== null
                        ? (string) $product['sku']
                        : null,
                    'category_name_snapshot' => (string) $product['category_name'],
                    'unit_price_minor' => (int) $price['effective_minor'],
                    'quantity' => (int) $line['quantity'],
                    'line_total_minor' => (int) $line['line_total_minor'],
                    'server_targets_snapshot' => json_encode(
                        $line['targets'],
                        JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES
                    ),
                    'commands_snapshot' => json_encode(
                        $line['commands'],
                        JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES
                    ),
                    'product_snapshot' => json_encode([
                        'public_id' => (string) $product['public_id'],
                        'name' => (string) $product['name'],
                        'slug' => (string) $product['slug'],
                        'sku' => $product['sku'],
                        'category_id' => (int) $product['category_id'],
                        'category_name' => (string) $product['category_name'],
                        'cover_image' => (string) ($product['cover_image'] ?? ''),
                        'base_price_minor' => (int) $price['base_minor'],
                        'effective_price_minor' => (int) $price['effective_minor'],
                        'currency' => (string) $price['currency'],
                        'campaign' => $price['campaign'],
                        'stock_mode' => (string) $product['stock_mode'],
                        'delivery_mode' => (string) ($product['delivery_mode'] ?? 'minecraft'),
                        'inventory_expiry_days' => $product['inventory_expiry_days'] !== null
                            ? (int) $product['inventory_expiry_days']
                            : null,
                    ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
                ]);
            }

            $this->orders->addHistory(
                $orderId,
                null,
                'pending_payment',
                $userId,
                'Checkout created the order.'
            );
            $this->carts->clear((int) $cart['id']);

            $this->pdo->commit();

            $order = $this->orders->find($orderId);
            if ($order === null) {
                throw new \RuntimeException('Created order could not be loaded.');
            }

            return $order;
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    /**
     * @param list<array<string,mixed>> $targets
     * @param list<array<string,mixed>> $commands
     */
    private function assertDeliveryConfiguration(array $targets, array $commands): void
    {
        if ($commands === []) {
            throw new \InvalidArgumentException(
                'Product has no delivery command configured.'
            );
        }

        if ($targets === []) {
            throw new \InvalidArgumentException(
                'Product has delivery commands but no Minecraft server target.'
            );
        }

        foreach ($targets as $target) {
            if ((int) ($target['enabled'] ?? 0) !== 1) {
                throw new \InvalidArgumentException(
                    'Product targets a disabled Minecraft server.'
                );
            }
        }

        foreach ($commands as $command) {
            if ((int) ($command['enabled'] ?? 0) !== 1
                || trim((string) ($command['command_text'] ?? '')) === '') {
                throw new \InvalidArgumentException(
                    'Product has a disabled delivery command.'
                );
            }
            if (preg_match('/\{(?!username\})[A-Za-z_][A-Za-z0-9_]*\}/', (string) $command['command_text']) === 1) {
                throw new \InvalidArgumentException('Product delivery commands may only use {username}.');
            }
        }
    }

    /** @param array<string,mixed> $product */
    private function purchasable(array $product): bool
    {
        if ((string) $product['status'] !== 'active'
            || (int) $product['category_active'] !== 1) {
            return false;
        }

        return $product['published_at'] === null
            || strtotime((string) $product['published_at'] . ' UTC') <= time();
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
            throw new \InvalidArgumentException(
                'Product per-order quantity limit exceeded.'
            );
        }

        if ((string) $product['stock_mode'] === 'finite'
            && $quantity > (int) $product['stock_quantity']) {
            throw new \InvalidArgumentException(
                'Requested quantity exceeds available stock.'
            );
        }
    }

    private function publicId(): string
    {
        return strtoupper(substr(bin2hex(random_bytes(16)), 0, 26));
    }

    private function orderNumber(): string
    {
        return 'WX-' . gmdate('Ymd') . '-' . strtoupper(bin2hex(random_bytes(8)));
    }
}
