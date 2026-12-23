<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Payments;

final readonly class PaymentRefundRequest
{
    public function __construct(
        public string $providerOrderId,
        public ?string $providerPaymentId,
        public int $amountMinor,
        public string $currency,
        public string $reference,
        public string $reason,
    ) {
        if ($this->amountMinor <= 0) {
            throw new \InvalidArgumentException('Refund amount must be greater than zero.');
        }
    }

    public function amountDecimal(): string
    {
        return sprintf('%d.%02d', intdiv($this->amountMinor, 100), $this->amountMinor % 100);
    }
}
