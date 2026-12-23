<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Payments;

final class PaymentGatewayRegistry
{
    /** @var array<string,PaymentGatewayInterface> */
    private array $gateways = [];

    /** @param list<PaymentGatewayInterface> $gateways */
    public function __construct(array $gateways)
    {
        foreach ($gateways as $gateway) {
            $key = $gateway->key();
            if ($key === '' || isset($this->gateways[$key])) {
                throw new \InvalidArgumentException('Duplicate or empty payment gateway key.');
            }
            $this->gateways[$key] = $gateway;
        }
    }

    public function get(string $key): PaymentGatewayInterface
    {
        $gateway = $this->gateways[$key] ?? null;
        if ($gateway === null) {
            throw new \InvalidArgumentException('Unknown payment gateway.');
        }

        return $gateway;
    }

    /** @return list<PaymentGatewayInterface> */
    public function all(): array
    {
        return array_values($this->gateways);
    }
}
