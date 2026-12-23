<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Payments;

final readonly class PaymentRefundResult
{
    /** @param array<string,mixed> $metadata */
    public function __construct(
        public string $status,
        public ?string $providerRefundId,
        public ?string $failureCode = null,
        public ?string $failureMessage = null,
        public array $metadata = [],
    ) {
        if (!in_array($this->status, ['succeeded', 'failed', 'pending'], true)) {
            throw new \InvalidArgumentException('Invalid refund status.');
        }
    }
}
