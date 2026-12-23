<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Store;

use Warext\MinecraftWeb\Repositories\MinecraftServerRepository;
use Warext\MinecraftWeb\Repositories\StoreCategoryRepository;
use Warext\MinecraftWeb\Repositories\StoreProductRepository;

final class StoreProductService
{
    public function __construct(
        private readonly StoreProductRepository $products,
        private readonly StoreCategoryRepository $categories,
        private readonly MinecraftServerRepository $servers
    ) {
    }

    /** @param array<string,mixed> $input */
    public function create(array $input): int
    {
        return $this->products->create($this->validate($input));
    }

    /** @param array<string,mixed> $input */
    public function update(int $id, array $input): void
    {
        if ($this->products->find($id) === null) {
            throw new \InvalidArgumentException('Product not found.');
        }

        $this->products->update($id, $this->validate($input));
    }

    public function delete(int $id): void
    {
        if ($this->products->find($id) === null) {
            throw new \InvalidArgumentException('Product not found.');
        }

        $this->products->delete($id);
    }

    public function addImage(
        int $productId,
        string $url,
        ?string $alt,
        int $sortOrder
    ): int {
        if ($this->products->find($productId) === null) {
            throw new \InvalidArgumentException('Product not found.');
        }

        $url = trim($url);
        if (!$this->validUrl($url)) {
            throw new \InvalidArgumentException('Product image URL is invalid.');
        }

        $alt = $alt !== null ? trim($alt) : null;
        if ($alt === '') {
            $alt = null;
        }
        if ($alt !== null && mb_strlen($alt) > 190) {
            throw new \InvalidArgumentException('Image alt text is too long.');
        }

        return $this->products->addImage(
            $productId,
            $url,
            $alt,
            max(-100000, min(100000, $sortOrder))
        );
    }

    public function deleteImage(int $productId, int $imageId): void
    {
        $this->products->deleteImage($productId, $imageId);
    }

    /** @param list<int> $serverIds */
    public function syncServerTargets(int $productId, array $serverIds): void
    {
        foreach ($serverIds as $serverId) {
            if ($this->servers->find($serverId) === null) {
                throw new \InvalidArgumentException('Selected Minecraft server not found.');
            }
        }

        $this->products->syncServerTargets($productId, $serverIds);
    }

    /** @param list<string> $commands */
    public function syncCommands(int $productId, array $commands): void
    {
        $validated = [];
        foreach ($commands as $command) {
            $command = trim($command);
            if ($command === '') {
                continue;
            }
            if (strlen($command) > 1000 || preg_match('/[\x00-\x1F\x7F;]/', $command) === 1
                || preg_match('/\{(?!username\})[A-Za-z_][A-Za-z0-9_]*\}/', $command) === 1) {
                throw new \InvalidArgumentException('Each command must be valid and may only use {username}.');
            }
            $validated[] = ltrim($command, '/');
        }

        $this->products->syncCommands($productId, $validated);
    }

    /** @param array<string,mixed> $product */
    public function isInStock(array $product): bool
    {
        return (string) $product['stock_mode'] === 'unlimited'
            || (int) $product['stock_quantity'] > 0;
    }

    /** @param array<string,mixed> $input
     *  @return array<string,mixed>
     */
    private function validate(array $input): array
    {
        $categoryId = (int) ($input['category_id'] ?? 0);
        $name = trim((string) ($input['name'] ?? ''));
        $slug = strtolower(trim((string) ($input['slug'] ?? '')));
        $sku = trim((string) ($input['sku'] ?? ''));
        $short = trim((string) ($input['short_description'] ?? ''));
        $description = trim((string) ($input['description'] ?? ''));
        $currency = strtoupper(trim((string) ($input['currency'] ?? 'TRY')));
        $stockMode = (string) ($input['stock_mode'] ?? 'unlimited');
        $deliveryMode = (string) ($input['delivery_mode'] ?? 'minecraft');
        $inventoryExpiryDays = (int) ($input['inventory_expiry_days'] ?? 0);
        $status = (string) ($input['status'] ?? 'draft');
        $seoTitle = trim((string) ($input['seo_title'] ?? ''));
        $seoDescription = trim((string) ($input['seo_description'] ?? ''));

        if ($this->categories->find($categoryId) === null) {
            throw new \InvalidArgumentException('Product category not found.');
        }
        if (mb_strlen($name) < 2 || mb_strlen($name) > 190) {
            throw new \InvalidArgumentException('Product name must be 2-190 characters.');
        }
        if (preg_match('/^[a-z0-9][a-z0-9-]{0,188}[a-z0-9]$/', $slug) !== 1) {
            throw new \InvalidArgumentException('Product slug is invalid.');
        }
        if ($sku !== '' && (mb_strlen($sku) > 120 || preg_match('/^[A-Za-z0-9._-]+$/', $sku) !== 1)) {
            throw new \InvalidArgumentException('Product SKU is invalid.');
        }
        if (mb_strlen($short) > 500 || mb_strlen($description) > 50000) {
            throw new \InvalidArgumentException('Product description is too long.');
        }
        if (preg_match('/^[A-Z]{3}$/', $currency) !== 1) {
            throw new \InvalidArgumentException('Currency must be a 3-letter code.');
        }
        if (!in_array($stockMode, ['unlimited', 'finite'], true)) {
            throw new \InvalidArgumentException('Stock mode is invalid.');
        }
        if (!in_array($deliveryMode, ['minecraft', 'inventory'], true)) {
            throw new \InvalidArgumentException('Product delivery mode is invalid.');
        }
        if ($inventoryExpiryDays < 0 || $inventoryExpiryDays > 3650) {
            throw new \InvalidArgumentException(
                'Inventory expiry must be between 0 and 3650 days.'
            );
        }
        if (!in_array($status, ['draft', 'active', 'archived'], true)) {
            throw new \InvalidArgumentException('Product status is invalid.');
        }
        if (mb_strlen($seoTitle) > 190 || mb_strlen($seoDescription) > 320) {
            throw new \InvalidArgumentException('Product SEO fields are too long.');
        }

        $base = Money::parseMinor((string) ($input['base_price'] ?? '0'));
        $compareRaw = trim((string) ($input['compare_at'] ?? ''));
        $compare = $compareRaw !== '' ? Money::parseMinor($compareRaw) : null;
        $stockQuantity = max(0, (int) ($input['stock_quantity'] ?? 0));
        $perOrder = (int) ($input['per_order_limit'] ?? 0);
        $publishedAt = trim((string) ($input['published_at'] ?? ''));

        if ($publishedAt !== '' && \DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $publishedAt, new \DateTimeZone('UTC')) === false) {
            throw new \InvalidArgumentException('Published date must use Y-m-d H:i:s UTC format.');
        }

        return [
            'category_id' => $categoryId,
            'sku' => $sku !== '' ? $sku : null,
            'name' => $name,
            'slug' => $slug,
            'short_description' => $short !== '' ? $short : null,
            'description' => $description,
            'base_price_minor' => $base,
            'compare_at_minor' => $compare,
            'currency' => $currency,
            'stock_mode' => $stockMode,
            'stock_quantity' => $stockMode === 'finite' ? $stockQuantity : 0,
            'per_order_limit' => $perOrder > 0 ? min(100000, $perOrder) : null,
            'delivery_mode' => $deliveryMode,
            'inventory_expiry_days' => $deliveryMode === 'inventory'
                && $inventoryExpiryDays > 0
                    ? $inventoryExpiryDays
                    : null,
            'status' => $status,
            'is_featured' => !empty($input['is_featured']),
            'seo_title' => $seoTitle !== '' ? $seoTitle : null,
            'seo_description' => $seoDescription !== '' ? $seoDescription : null,
            'published_at' => $publishedAt !== '' ? $publishedAt : null,
        ];
    }

    private function validUrl(string $url): bool
    {
        if ($url === '' || strlen($url) > 500) {
            return false;
        }

        if (str_starts_with($url, '/')) {
            return !str_starts_with($url, '//')
                && !str_contains($url, '\\')
                && preg_match('/[\x00-\x20]/', $url) !== 1;
        }

        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        return in_array(
            strtolower((string) parse_url($url, PHP_URL_SCHEME)),
            ['https'],
            true
        );
    }
}
