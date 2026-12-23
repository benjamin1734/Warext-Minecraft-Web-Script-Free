<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Store;

use Warext\MinecraftWeb\Repositories\SettingsRepository;

final class CheckoutTaxService
{
    public function __construct(private readonly SettingsRepository $settings)
    {
    }

    public function ratePercent(): int
    {
        return max(0, min(100, $this->settings->int('store', 'tax_rate_percent', 20)));
    }

    public function amountMinor(int $taxableMinor, ?int $ratePercent = null): int
    {
        $rate = max(0, min(100, $ratePercent ?? $this->ratePercent()));
        return intdiv(max(0, $taxableMinor) * $rate + 50, 100);
    }
}
