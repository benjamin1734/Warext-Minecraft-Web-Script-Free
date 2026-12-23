<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Payments;

final readonly class PaymentCallbackResult
{
    /** @param array<string,mixed> $metadata */
    public function __construct(
        public bool $signatureValid,
        public string $status,
        public ?int $amountMinor,
        public ?string $currency,
        public ?string $providerPaymentId,
        public ?string $providerEventId,
        public ?string $failureCode,
        public ?string $failureMessage,
        public string $ackBody,
        public bool $browserRedirect = false,
        public array $metadata = [],
    ) {
        if (!in_array($this->status, ['succeeded', 'failed', 'pending'], true)) {
            throw new \InvalidArgumentException('Invalid callback status.');
        }
    }
}
