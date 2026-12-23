<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Payments;

final readonly class PaymentInitiation
{
    /** @param array<string,mixed> $metadata */
    public function __construct(
        public string $providerOrderId,
        public ?string $providerPaymentId,
        public ?string $providerToken,
        public string $checkoutUrl,
        public string $renderMode = 'redirect',
        public array $metadata = [],
    ) {
        if (!in_array($this->renderMode, ['redirect', 'iframe'], true)) {
            throw new \InvalidArgumentException('Unknown payment render mode.');
        }
    }
}
