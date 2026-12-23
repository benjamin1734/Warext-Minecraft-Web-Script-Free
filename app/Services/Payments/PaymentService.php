<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Payments;

use Warext\MinecraftWeb\Repositories\OrderRepository;
use Warext\MinecraftWeb\Repositories\PaymentRepository;
use Warext\MinecraftWeb\Services\Store\OrderDeliveryHandoffService;
use Warext\MinecraftWeb\Services\Store\OrderStateMachine;
use Warext\MinecraftWeb\Services\Wallet\WalletTopupService;

final class PaymentService
{
    public function __construct(
        private readonly \PDO $pdo,
        private readonly PaymentRepository $payments,
        private readonly OrderRepository $orders,
        private readonly PaymentGatewayRegistry $gateways,
        private readonly PaymentConfigService $config,
        private readonly OrderStateMachine $orderStateMachine,
        private readonly OrderDeliveryHandoffService $handoff,
        private readonly PaymentPayloadSanitizer $sanitizer,
        private readonly string $baseUrl,
        private readonly WalletTopupService $walletTopups
    ) {
    }

    /** @return list<array<string,mixed>> */
    public function availableGateways(): array
    {
        return $this->config->availableGateways();
    }

    /** @return array<string,mixed> */
    public function gatewayConfiguration(string $gatewayKey): array
    {
        return $this->config->config($gatewayKey, false);
    }

    /**
     * @param array<string,string> $buyer
     * @return array<string,mixed>
     */
    public function start(
        int $orderId,
        int $userId,
        string $gatewayKey,
        array $buyer,
        string $ipAddress,
        string $requestIdempotencyKey
    ): array {
        $requestIdempotencyKey = trim($requestIdempotencyKey);
        if (preg_match('/^[a-f0-9]{32}$/', $requestIdempotencyKey) !== 1) {
            throw new \InvalidArgumentException('Payment request idempotency key is invalid.');
        }

        $order = $this->orders->find($orderId);
        if ($order === null || (int) $order['user_id'] !== $userId) {
            throw new \InvalidArgumentException('Order not found.');
        }
        if (!in_array((string) $order['status'], ['pending_payment', 'payment_failed'], true)) {
            throw new \InvalidArgumentException('Order is not awaiting payment.');
        }
        if ((int) $order['total_minor'] <= 0) {
            throw new \InvalidArgumentException('External payment requires a positive order total.');
        }

        $gateway = $this->gateways->get($gatewayKey);
        $gatewayConfig = $this->config->config($gatewayKey, true);
        $idempotencyKey = 'payment:start:' . $userId . ':' . $requestIdempotencyKey;

        $existing = $this->payments->findByIdempotencyKey($idempotencyKey);
        if ($existing !== null) {
            if (
                (int) $existing['order_id'] !== $orderId
                || (string) $existing['gateway_key'] !== $gatewayKey
            ) {
                throw new \RuntimeException('Payment idempotency key was reused with different data.');
            }

            return $this->requireTransaction((int) $existing['id']);
        }

        $publicId = $this->publicId();

        $this->pdo->beginTransaction();
        try {
            $lockedOrder = $this->orders->lock($orderId);
            if ($lockedOrder === null || (int) $lockedOrder['user_id'] !== $userId) {
                throw new \InvalidArgumentException('Order not found.');
            }

            $current = (string) $lockedOrder['status'];
            if (!in_array($current, ['pending_payment', 'payment_failed'], true)) {
                throw new \InvalidArgumentException('Order is not awaiting payment.');
            }

            $existing = $this->payments->findByIdempotencyKey($idempotencyKey);
            if ($existing !== null) {
                if (
                    (int) $existing['order_id'] !== $orderId
                    || (string) $existing['gateway_key'] !== $gatewayKey
                ) {
                    throw new \RuntimeException('Payment idempotency key was reused with different data.');
                }
                $this->pdo->commit();

                return $this->requireTransaction((int) $existing['id']);
            }

            $active = $this->payments->activeForOrderGateway($orderId, $gatewayKey);
            if ($active !== null) {
                if ((string) $active['status'] === 'pending'
                    && is_string($active['checkout_url'] ?? null)
                    && (string) $active['checkout_url'] !== '') {
                    $this->pdo->commit();

                    return $this->requireTransaction((int) $active['id']);
                }

                throw new \RuntimeException(
                    'A payment initialization is already in progress for this order.'
                );
            }

            if ($current === 'payment_failed') {
                $this->orderStateMachine->assertTransition('payment_failed', 'pending_payment');
                $this->orders->updateStatus($orderId, 'pending_payment');
                $this->orders->addHistory(
                    $orderId,
                    'payment_failed',
                    'pending_payment',
                    $userId,
                    'A new payment attempt was started.'
                );
            }

            $transactionId = $this->payments->createTransaction([
                'public_id' => $publicId,
                'order_id' => $orderId,
                'user_id' => $userId,
                'gateway_key' => $gatewayKey,
                'status' => 'created',
                'amount_minor' => (int) $lockedOrder['total_minor'],
                'currency' => (string) $lockedOrder['currency'],
                'idempotency_key' => $idempotencyKey,
                'metadata' => json_encode(
                    ['source' => 'order'],
                    JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES
                ),
            ]);

            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }

        $items = [];
        foreach ($this->orders->items($orderId) as $item) {
            $items[] = [
                'name' => (string) $item['product_name_snapshot'],
                'unit_price_minor' => (int) $item['unit_price_minor'],
                'quantity' => (int) $item['quantity'],
            ];
        }

        $base = rtrim($this->baseUrl, '/');
        if (!str_starts_with($base, 'https://')
            && !str_starts_with($base, 'http://127.0.0.1')
            && !str_starts_with($base, 'http://localhost')) {
            throw new \RuntimeException('Production payment callback base URL must use HTTPS.');
        }

        $createRequest = new PaymentCreateRequest(
            $publicId,
            (string) $order['public_id'],
            (int) $order['total_minor'],
            (string) $order['currency'],
            (string) $order['email'],
            $ipAddress,
            $items,
            $buyer,
            $base . '/payments/callback/' . rawurlencode($gatewayKey),
            $base . '/payments/return/' . rawurlencode($gatewayKey)
                . '/' . rawurlencode($publicId) . '/success',
            $base . '/payments/return/' . rawurlencode($gatewayKey)
                . '/' . rawurlencode($publicId) . '/failed'
        );

        try {
            $initiation = $gateway->createPayment($createRequest, $gatewayConfig);
            $this->payments->markInitiated(
                $transactionId,
                $initiation->providerOrderId,
                $initiation->providerPaymentId,
                $initiation->providerToken,
                $initiation->checkoutUrl,
                $initiation->renderMode,
                json_encode(
                    $initiation->metadata,
                    JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES
                )
            );
        } catch (\Throwable $exception) {
            $this->payments->markTransactionResult(
                $transactionId,
                'failed',
                null,
                'initialization_failed',
                mb_substr($exception->getMessage(), 0, 500)
            );
            throw $exception;
        }

        return $this->requireTransaction($transactionId);
    }

    /**
     * @return array{
     *   accepted:bool,
     *   duplicate:bool,
     *   ack:string,
     *   browser_redirect:bool,
     *   order_id:?int,
     *   error:?string
     * }
     */
    public function callback(
        string $gatewayKey,
        PaymentCallbackRequest $request
    ): array {
        $gateway = $this->gateways->get($gatewayKey);
        $gatewayConfig = $this->config->config($gatewayKey, false);

        try {
            $lookup = $gateway->callbackLookup($request, $gatewayConfig);
        } catch (\Throwable $exception) {
            return [
                'accepted' => false,
                'duplicate' => false,
                'ack' => '',
                'browser_redirect' => false,
                'order_id' => null,
                'error' => $exception->getMessage(),
            ];
        }

        $transaction = $this->payments->findByLookup(
            $gatewayKey,
            $lookup->field,
            $lookup->value
        );

        $payload = $this->sanitizer->sanitize($request->payload);
        $headers = $this->sanitizer->sanitize($request->headers);
        $callbackKey = hash(
            'sha256',
            $gatewayKey . "\n" . $lookup->field . "\n" . $lookup->value . "\n"
                . ($request->rawBody !== ''
                    ? $request->rawBody
                    : json_encode(
                        $request->payload,
                        JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
                    ))
        );

        $callbackId = $this->payments->reserveCallback([
            'payment_transaction_id' => $transaction !== null
                ? (int) $transaction['id']
                : null,
            'gateway_key' => $gatewayKey,
            'callback_key' => $callbackKey,
            'payload' => json_encode(
                $payload,
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
            ),
            'headers' => json_encode(
                $headers,
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
            ),
            'source_ip' => $request->ipAddress,
        ]);

        if ($callbackId === null) {
            return [
                'accepted' => true,
                'duplicate' => true,
                'ack' => '',
                'browser_redirect' => $gatewayKey === 'iyzico',
                'order_id' => $transaction !== null ? (int) $transaction['order_id'] : null,
                'error' => null,
            ];
        }

        if ($transaction === null) {
            $this->payments->finishCallback(
                $callbackId,
                null,
                false,
                'unknown_transaction',
                'No payment transaction matched the callback.'
            );

            return [
                'accepted' => false,
                'duplicate' => false,
                'ack' => '',
                'browser_redirect' => false,
                'order_id' => null,
                'error' => 'Payment transaction was not found.',
            ];
        }

        try {
            $result = $gateway->handleCallback(
                $request,
                $gatewayConfig,
                $transaction
            );
        } catch (\Throwable $exception) {
            $this->payments->finishCallback(
                $callbackId,
                null,
                false,
                'provider_error',
                mb_substr($exception->getMessage(), 0, 500)
            );
            throw $exception;
        }

        if (!$result->signatureValid) {
            $this->payments->finishCallback(
                $callbackId,
                $result->providerEventId,
                false,
                'invalid_signature',
                'Provider callback signature validation failed.'
            );

            return [
                'accepted' => false,
                'duplicate' => false,
                'ack' => '',
                'browser_redirect' => $result->browserRedirect,
                'order_id' => (int) $transaction['order_id'],
                'error' => 'Payment callback signature validation failed.',
            ];
        }

        if ($result->status === 'succeeded') {
            if ($result->amountMinor === null
                || $result->amountMinor !== (int) $transaction['amount_minor']) {
                $this->payments->finishCallback(
                    $callbackId,
                    $result->providerEventId,
                    true,
                    'amount_mismatch',
                    'Provider payment amount did not match the expected order amount.'
                );

                return [
                    'accepted' => false,
                    'duplicate' => false,
                    'ack' => '',
                    'browser_redirect' => $result->browserRedirect,
                    'order_id' => (int) $transaction['order_id'],
                    'error' => 'Payment amount mismatch.',
                ];
            }
            if ($result->currency === null
                || strtoupper($result->currency) !== strtoupper((string) $transaction['currency'])) {
                $this->payments->finishCallback(
                    $callbackId,
                    $result->providerEventId,
                    true,
                    'currency_mismatch',
                    'Provider payment currency did not match the expected order currency.'
                );

                return [
                    'accepted' => false,
                    'duplicate' => false,
                    'ack' => '',
                    'browser_redirect' => $result->browserRedirect,
                    'order_id' => (int) $transaction['order_id'],
                    'error' => 'Payment currency mismatch.',
                ];
            }
        }

        $this->pdo->beginTransaction();
        try {
            $lockedTransaction = $this->payments->lockTransaction((int) $transaction['id']);
            if ($lockedTransaction === null) {
                throw new \RuntimeException('Payment transaction disappeared during callback.');
            }

            $lockedOrder = $this->orders->lock((int) $transaction['order_id']);
            if ($lockedOrder === null) {
                throw new \RuntimeException('Order disappeared during payment callback.');
            }

            $alreadySucceeded = in_array(
                (string) $lockedTransaction['status'],
                ['succeeded', 'partially_refunded', 'refunded'],
                true
            );

            if (!$alreadySucceeded) {
                $this->payments->markTransactionResult(
                    (int) $transaction['id'],
                    $result->status,
                    $result->providerPaymentId,
                    $result->failureCode,
                    $result->failureMessage !== null
                        ? mb_substr($result->failureMessage, 0, 500)
                        : null
                );

                if ($result->status === 'succeeded') {
                    $orderStatus = (string) $lockedOrder['status'];
                    if ($orderStatus === 'payment_failed') {
                        $this->orderStateMachine->assertTransition(
                            'payment_failed',
                            'pending_payment'
                        );
                        $this->orders->updateStatus(
                            (int) $lockedOrder['id'],
                            'pending_payment'
                        );
                        $this->orders->addHistory(
                            (int) $lockedOrder['id'],
                            'payment_failed',
                            'pending_payment',
                            null,
                            'Validated payment callback reopened the payment state.'
                        );
                        $orderStatus = 'pending_payment';
                    }

                    if ($orderStatus === 'pending_payment') {
                        $this->orderStateMachine->assertTransition(
                            'pending_payment',
                            'paid'
                        );
                        $this->orders->updateStatus((int) $lockedOrder['id'], 'paid');
                        $lockedOrder['status'] = 'paid';
                        $this->orders->addHistory(
                            (int) $lockedOrder['id'],
                            'pending_payment',
                            'paid',
                            null,
                            'Payment provider callback validated.'
                        );
                        if (!$this->walletTopups->completeVerifiedPayment($lockedOrder)) {
                            $this->handoff->handoff($lockedOrder);
                        }
                    } elseif (!in_array(
                        $orderStatus,
                        ['paid', 'processing', 'completed', 'partially_refunded', 'refunded'],
                        true
                    )) {
                        throw new \RuntimeException(
                            'Order is not in a state that can accept a successful payment callback.'
                        );
                    }
                } elseif ($result->status === 'failed'
                    && (string) $lockedOrder['status'] === 'pending_payment') {
                    $this->orderStateMachine->assertTransition(
                        'pending_payment',
                        'payment_failed'
                    );
                    $this->orders->updateStatus((int) $lockedOrder['id'], 'payment_failed');
                    $this->orders->addHistory(
                        (int) $lockedOrder['id'],
                        'pending_payment',
                        'payment_failed',
                        null,
                        'Payment provider reported a failed payment.'
                    );
                }
            }

            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            $this->payments->finishCallback(
                $callbackId,
                $result->providerEventId,
                true,
                'processing_error',
                mb_substr($exception->getMessage(), 0, 500)
            );
            throw $exception;
        }

        $this->payments->finishCallback(
            $callbackId,
            $result->providerEventId,
            true,
            $alreadySucceeded ? 'duplicate_success' : $result->status,
            null
        );

        return [
            'accepted' => true,
            'duplicate' => $alreadySucceeded,
            'ack' => $result->ackBody,
            'browser_redirect' => $result->browserRedirect,
            'order_id' => (int) $transaction['order_id'],
            'error' => null,
        ];
    }

    /** @return array<string,mixed> */
    public function transactionForUser(string $publicId, int $userId): array
    {
        $transaction = $this->payments->findByPublicId($publicId);
        if ($transaction === null || (int) $transaction['user_id'] !== $userId) {
            throw new \InvalidArgumentException('Payment transaction not found.');
        }

        return $transaction;
    }

    /**
     * @return array{refund:array<string,mixed>,transaction:array<string,mixed>}
     */
    public function refund(
        int $paymentTransactionId,
        int $amountMinor,
        int $actorUserId,
        string $reason,
        string $requestIdempotencyKey
    ): array {
        $reason = trim($reason);
        if ($reason === '') {
            throw new \InvalidArgumentException('Refund reason is required.');
        }
        if ($amountMinor <= 0) {
            throw new \InvalidArgumentException('Refund amount must be greater than zero.');
        }
        if (preg_match('/^[a-f0-9]{32}$/', $requestIdempotencyKey) !== 1) {
            throw new \InvalidArgumentException('Refund idempotency key is invalid.');
        }

        $key = 'payment:refund:' . $actorUserId . ':' . $requestIdempotencyKey;
        $this->pdo->beginTransaction();

        try {
            $transaction = $this->payments->lockTransaction($paymentTransactionId);
            if ($transaction === null) {
                throw new \InvalidArgumentException('Payment transaction not found.');
            }
            if (!in_array(
                (string) $transaction['status'],
                ['succeeded', 'partially_refunded', 'refunded'],
                true
            )) {
                throw new \InvalidArgumentException('Only successful payments can be refunded.');
            }

            $existing = $this->payments->findRefundByIdempotencyKey($key);
            if ($existing !== null) {
                if (
                    (int) $existing['payment_transaction_id'] !== $paymentTransactionId
                    || (int) $existing['amount_minor'] !== $amountMinor
                ) {
                    throw new \RuntimeException(
                        'Refund idempotency key was reused with different data.'
                    );
                }

                $this->pdo->commit();

                return [
                    'refund' => $existing,
                    'transaction' => $this->requireTransaction($paymentTransactionId),
                ];
            }

            if ($this->isWalletTopup((int) $transaction['order_id'])) {
                throw new \InvalidArgumentException(
                    'Cüzdan bakiyesi yükleme işlemleri ödeme panelinden iade edilemez.'
                );
            }

            $remaining = (int) $transaction['amount_minor']
                - $this->payments->reservedRefundTotal($paymentTransactionId);
            if ($remaining <= 0) {
                throw new \InvalidArgumentException(
                    'Payment is already fully refunded or reserved.'
                );
            }
            if ($amountMinor > $remaining) {
                throw new \InvalidArgumentException(
                    'Refund amount exceeds remaining refundable amount.'
                );
            }

            $refundPublicId = $this->publicId();
            $refundId = $this->payments->createRefund(
                $refundPublicId,
                $paymentTransactionId,
                $amountMinor,
                (string) $transaction['currency'],
                $actorUserId,
                $reason,
                $key
            );

            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }

        $gateway = $this->gateways->get((string) $transaction['gateway_key']);
        $gatewayConfig = $this->config->config(
            (string) $transaction['gateway_key'],
            false
        );

        try {
            $result = $gateway->refund(
                new PaymentRefundRequest(
                    (string) $transaction['provider_order_id'],
                    $transaction['provider_payment_id'] !== null
                        ? (string) $transaction['provider_payment_id']
                        : null,
                    $amountMinor,
                    (string) $transaction['currency'],
                    $refundPublicId,
                    $reason
                ),
                $gatewayConfig
            );
        } catch (\Throwable $exception) {
            $this->payments->finishRefund(
                $refundId,
                'failed',
                null,
                'provider_error',
                mb_substr($exception->getMessage(), 0, 500),
                '{}'
            );
            throw $exception;
        }

        $metadata = json_encode(
            $this->sanitizer->sanitize($result->metadata),
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );
        $this->payments->finishRefund(
            $refundId,
            $result->status,
            $result->providerRefundId,
            $result->failureCode,
            $result->failureMessage !== null
                ? mb_substr($result->failureMessage, 0, 500)
                : null,
            $metadata
        );

        if ($result->status === 'succeeded') {
            $this->pdo->beginTransaction();
            try {
                $lockedTransaction = $this->payments->lockTransaction($paymentTransactionId);
                if ($lockedTransaction === null) {
                    throw new \RuntimeException(
                        'Payment transaction disappeared during refund.'
                    );
                }

                $lockedOrder = $this->orders->lock((int) $transaction['order_id']);
                if ($lockedOrder === null) {
                    throw new \RuntimeException('Order disappeared during refund.');
                }

                $this->payments->addRefundedAmount(
                    $paymentTransactionId,
                    $amountMinor
                );
                $fromStatus = (string) $lockedOrder['status'];
                $toStatus = $this->orders->addRefundedAmount(
                    (int) $lockedOrder['id'],
                    $amountMinor
                );

                if ($fromStatus !== $toStatus) {
                    $this->orders->addHistory(
                        (int) $lockedOrder['id'],
                        $fromStatus,
                        $toStatus,
                        $actorUserId,
                        'Payment refund completed: ' . $reason
                    );
                }

                $this->pdo->commit();
            } catch (\Throwable $exception) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                throw $exception;
            }
        }

        $refund = $this->payments->findRefundByIdempotencyKey($key);
        if ($refund === null) {
            throw new \RuntimeException('Refund result could not be loaded.');
        }

        return [
            'refund' => $refund,
            'transaction' => $this->requireTransaction($paymentTransactionId),
        ];
    }

    /** @return array<string,mixed> */
    private function requireTransaction(int $id): array
    {
        $transaction = $this->payments->findTransaction($id);
        if ($transaction === null) {
            throw new \RuntimeException('Payment transaction could not be loaded.');
        }

        return $transaction;
    }

    private function publicId(): string
    {
        return strtoupper(substr(bin2hex(random_bytes(16)), 0, 26));
    }

    private function isWalletTopup(int $orderId): bool
    {
        return WalletTopupService::isTopupItems($this->orders->items($orderId));
    }
}
