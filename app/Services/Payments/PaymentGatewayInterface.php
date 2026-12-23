<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Payments;

interface PaymentGatewayInterface
{
    public function key(): string;

    public function name(): string;

    /** @return array{public:list<array<string,mixed>>,secret:list<array<string,mixed>>} */
    public function configSchema(): array;

    /** @param array<string,mixed> $config */
    public function validateConfig(array $config): void;

    /** @param array<string,mixed> $config */
    public function createPayment(
        PaymentCreateRequest $request,
        array $config
    ): PaymentInitiation;

    /** @param array<string,mixed> $config */
    public function callbackLookup(
        PaymentCallbackRequest $request,
        array $config
    ): PaymentCallbackLookup;

    /** @param array<string,mixed> $config */
    public function verifyCallback(
        PaymentCallbackRequest $request,
        array $config
    ): bool;

    /**
     * @param array<string,mixed> $config
     * @param array<string,mixed> $transaction
     */
    public function handleCallback(
        PaymentCallbackRequest $request,
        array $config,
        array $transaction
    ): PaymentCallbackResult;

    /**
     * @param array<string,mixed> $transaction
     * @param array<string,mixed> $config
     * @return array<string,mixed>|null
     */
    public function queryPayment(
        array $transaction,
        array $config
    ): ?array;

    /** @param array<string,mixed> $config */
    public function refund(
        PaymentRefundRequest $request,
        array $config
    ): PaymentRefundResult;

    /**
     * @param array<string,mixed> $config
     * @return array{ok:bool,message:string}
     */
    public function healthCheck(array $config): array;
}
