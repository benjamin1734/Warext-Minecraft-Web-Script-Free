<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Store;

use Warext\MinecraftWeb\Repositories\StoreCampaignRepository;
use Warext\MinecraftWeb\Repositories\StoreProductRepository;

final class StoreCampaignService
{
    public function __construct(
        private readonly StoreCampaignRepository $campaigns,
        private readonly StoreProductRepository $products
    ) {
    }

    /** @param array<string,mixed> $input */
    public function create(array $input): int
    {
        return $this->campaigns->create($this->validate($input));
    }

    /** @param array<string,mixed> $input */
    public function update(int $id, array $input): void
    {
        if ($this->campaigns->find($id) === null) {
            throw new \InvalidArgumentException('Campaign not found.');
        }

        $this->campaigns->update($id, $this->validate($input));
    }

    public function delete(int $id): void
    {
        if ($this->campaigns->find($id) === null) {
            throw new \InvalidArgumentException('Campaign not found.');
        }

        $this->campaigns->delete($id);
    }

    /** @param list<int> $productIds */
    public function syncProducts(int $campaignId, array $productIds): void
    {
        foreach ($productIds as $productId) {
            if ($this->products->find($productId) === null) {
                throw new \InvalidArgumentException('Selected campaign product not found.');
            }
        }

        $this->campaigns->syncProducts($campaignId, $productIds);
    }

    /** @param array<string,mixed> $input
     *  @return array<string,mixed>
     */
    private function validate(array $input): array
    {
        $key = strtolower(trim((string) ($input['campaign_key'] ?? '')));
        $name = trim((string) ($input['name'] ?? ''));
        $type = (string) ($input['discount_type'] ?? 'percent');
        $rawValue = trim((string) ($input['discount_value'] ?? '0'));
        $starts = trim((string) ($input['starts_at'] ?? ''));
        $ends = trim((string) ($input['ends_at'] ?? ''));

        if (preg_match('/^[a-z0-9][a-z0-9._-]{1,118}[a-z0-9]$/', $key) !== 1) {
            throw new \InvalidArgumentException('Campaign key is invalid.');
        }
        if (mb_strlen($name) < 2 || mb_strlen($name) > 190) {
            throw new \InvalidArgumentException('Campaign name must be 2-190 characters.');
        }
        if (!in_array($type, ['percent', 'fixed', 'price_override'], true)) {
            throw new \InvalidArgumentException('Campaign discount type is invalid.');
        }

        $value = $type === 'percent'
            ? $this->parseBasisPoints($rawValue)
            : Money::parseMinor($rawValue);

        if ($type === 'percent' && ($value < 1 || $value > 10000)) {
            throw new \InvalidArgumentException('Percent discount must be between 0.01 and 100.');
        }

        $startValue = $this->validateDate($starts);
        $endValue = $this->validateDate($ends);
        if ($startValue !== null && $endValue !== null && $startValue > $endValue) {
            throw new \InvalidArgumentException('Campaign end date must be after start date.');
        }

        return [
            'campaign_key' => $key,
            'name' => $name,
            'discount_type' => $type,
            'discount_value' => $value,
            'starts_at' => $startValue?->format('Y-m-d H:i:s'),
            'ends_at' => $endValue?->format('Y-m-d H:i:s'),
            'enabled' => !empty($input['enabled']),
            'priority' => max(-100000, min(100000, (int) ($input['priority'] ?? 0))),
        ];
    }

    private function parseBasisPoints(string $value): int
    {
        $value = trim(str_replace(',', '.', $value));
        if (preg_match('/^\d{1,3}(?:\.\d{1,2})?$/', $value) !== 1) {
            throw new \InvalidArgumentException('Percent discount format is invalid.');
        }

        return Money::parseMinor($value);
    }

    private function validateDate(string $value): ?\DateTimeImmutable
    {
        if ($value === '') {
            return null;
        }

        $date = \DateTimeImmutable::createFromFormat(
            'Y-m-d H:i:s',
            $value,
            new \DateTimeZone('UTC')
        );

        if ($date === false) {
            throw new \InvalidArgumentException('Campaign dates must use Y-m-d H:i:s UTC format.');
        }

        return $date;
    }
}
