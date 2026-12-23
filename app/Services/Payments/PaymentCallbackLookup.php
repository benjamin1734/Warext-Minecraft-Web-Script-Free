<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Payments;

final readonly class PaymentCallbackLookup
{
    public function __construct(
        public string $field,
        public string $value,
    ) {
        if (!in_array($this->field, ['provider_order_id', 'provider_token'], true)) {
            throw new \InvalidArgumentException('Invalid callback lookup field.');
        }
        if ($this->value === '') {
            throw new \InvalidArgumentException('Callback reference is missing.');
        }
    }
}
