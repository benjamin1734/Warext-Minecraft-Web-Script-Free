<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Payments;

final readonly class PaymentCreateRequest
{
    /**
     * @param list<array{name:string,unit_price_minor:int,quantity:int}> $items
     * @param array<string,string> $buyer
     */
    public function __construct(
        public string $transactionPublicId,
        public string $orderPublicId,
        public int $amountMinor,
        public string $currency,
        public string $email,
        public string $ipAddress,
        public array $items,
        public array $buyer,
        public string $callbackUrl,
        public string $successUrl,
        public string $failUrl,
    ) {
    }

    public function amountDecimal(): string
    {
        return sprintf('%d.%02d', intdiv($this->amountMinor, 100), $this->amountMinor % 100);
    }
}
