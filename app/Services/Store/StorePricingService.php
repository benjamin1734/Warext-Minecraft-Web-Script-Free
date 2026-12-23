<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Store;

use Warext\MinecraftWeb\Repositories\StoreCampaignRepository;

final class StorePricingService
{
    public function __construct(
        private readonly StoreCampaignRepository $campaigns
    ) {
    }

    /**
     * @param array<string,mixed> $product
     * @return array{
     *   base_minor:int,
     *   effective_minor:int,
     *   compare_minor:?int,
     *   currency:string,
     *   campaign:?array<string,mixed>,
     *   formatted:string,
     *   compare_formatted:?string
     * }
     */
    public function price(array $product): array
    {
        return $this->calculatePrice(
            $product,
            $this->campaigns->activeForProduct((int) $product['id'])
        );
    }

    /**
     * Calculate catalog prices without one campaign query per product.
     *
     * @param list<array<string,mixed>> $products
     * @return array<int,array<string,mixed>>
     */
    public function pricesForProducts(array $products): array
    {
        if ($products === []) {
            return [];
        }

        $campaigns = $this->campaigns->activeForProducts(array_map(
            static fn(array $product): int => (int) $product['id'],
            $products
        ));
        $prices = [];
        foreach ($products as $product) {
            $id = (int) $product['id'];
            $prices[$id] = $this->calculatePrice($product, $campaigns[$id] ?? []);
        }

        return $prices;
    }

    /**
     * @param array<string,mixed> $product
     * @param list<array<string,mixed>> $campaigns
     * @return array{
     *   base_minor:int,
     *   effective_minor:int,
     *   compare_minor:?int,
     *   currency:string,
     *   campaign:?array<string,mixed>,
     *   formatted:string,
     *   compare_formatted:?string
     * }
     */
    private function calculatePrice(array $product, array $campaigns): array
    {
        $base = (int) ($product['base_price_minor'] ?? 0);
        $currency = strtoupper((string) ($product['currency'] ?? 'TRY'));
        $effective = $base;
        $selected = null;

        foreach ($campaigns as $campaign) {
            $candidate = $this->applyCampaign($base, $campaign);
            if ($candidate < $effective) {
                $effective = $candidate;
                $selected = $campaign;
            }
        }

        $compare = ($product['compare_at_minor'] ?? null) !== null
            ? (int) $product['compare_at_minor']
            : ($effective < $base ? $base : null);

        if ($compare !== null && $compare <= $effective) {
            $compare = null;
        }

        return [
            'base_minor' => $base,
            'effective_minor' => $effective,
            'compare_minor' => $compare,
            'currency' => $currency,
            'campaign' => $selected,
            'formatted' => Money::format($effective, $currency),
            'compare_formatted' => $compare !== null
                ? Money::format($compare, $currency)
                : null,
        ];
    }

    /** @param array<string,mixed> $campaign */
    private function applyCampaign(int $base, array $campaign): int
    {
        $value = (int) $campaign['discount_value'];

        return match ((string) $campaign['discount_type']) {
            'percent' => max(
                0,
                $base - (int) floor($base * min(10000, $value) / 10000)
            ),
            'fixed' => max(0, $base - $value),
            'price_override' => $value,
            default => $base,
        };
    }
}
