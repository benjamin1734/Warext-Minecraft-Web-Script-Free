<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Controllers\Admin;

use Warext\MinecraftWeb\Auth\AuthService;
use Warext\MinecraftWeb\Http\HttpException;
use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;
use Warext\MinecraftWeb\Repositories\PaymentRepository;
use Warext\MinecraftWeb\Security\Csrf;
use Warext\MinecraftWeb\Services\AuditService;
use Warext\MinecraftWeb\Services\Payments\PaymentConfigService;
use Warext\MinecraftWeb\Services\Payments\PaymentGatewayRegistry;
use Warext\MinecraftWeb\Services\Payments\PaymentService;
use Warext\MinecraftWeb\Services\Wallet\WalletAmount;
use Warext\MinecraftWeb\View\ViewRenderer;

final class PaymentController
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly PaymentRepository $paymentRepository,
        private readonly PaymentConfigService $config,
        private readonly PaymentGatewayRegistry $gateways,
        private readonly PaymentService $payments,
        private readonly AuditService $audit,
        private readonly ViewRenderer $views,
        private readonly Csrf $csrf
    ) {
    }

    /** @param array<string,string> $params */
    public function index(Request $request, array $params = []): Response
    {
        return $this->renderIndex(null, null);
    }

    /** @param array<string,string> $params */
    public function saveGateway(Request $request, array $params = []): Response
    {
        $key = trim((string) ($params['gateway'] ?? ''));
        try {
            $gateway = $this->gateways->get($key);
            $public = $request->body('public', []);
            $secret = $request->body('secret', []);
            if (!is_array($public) || !is_array($secret)) {
                throw new \InvalidArgumentException('Gateway configuration payload is invalid.');
            }

            $actor = $this->requireActor();
            $this->config->save(
                $gateway->key(),
                (string) $request->body('enabled', '') === '1',
                (string) $request->body('environment', 'sandbox'),
                $this->stringMap($public),
                $this->stringMap($secret),
                $actor
            );

            $this->audit->record(
                $actor,
                'payment.gateway.update',
                'payment_gateway',
                $gateway->key(),
                $request->ip(),
                $request->userAgent(),
                null,
                [
                    'enabled' => (string) $request->body('enabled', '') === '1',
                    'environment' => (string) $request->body('environment', 'sandbox'),
                ]
            );

            return $this->renderIndex('Ödeme sağlayıcısı güncellendi.', null);
        } catch (\Throwable $exception) {
            return $this->renderIndex(null, $exception->getMessage(), 422);
        }
    }

    /** @param array<string,string> $params */
    public function show(Request $request, array $params = []): Response
    {
        return $this->renderTransaction($this->transactionId($params), null, null);
    }

    /** @param array<string,string> $params */
    public function refund(Request $request, array $params = []): Response
    {
        $id = $this->transactionId($params);

        try {
            $amount = WalletAmount::parsePositiveMinor(
                (string) $request->body('amount', '')
            );
            $reason = trim((string) $request->body('reason', ''));
            $actor = $this->requireActor();
            $result = $this->payments->refund(
                $id,
                $amount,
                $actor,
                $reason,
                trim((string) $request->body('idempotency_key', ''))
            );

            $this->audit->record(
                $actor,
                'payment.refund',
                'payment_transaction',
                (string) $id,
                $request->ip(),
                $request->userAgent(),
                null,
                [
                    'refund_id' => (int) $result['refund']['id'],
                    'amount_minor' => $amount,
                    'status' => (string) $result['refund']['status'],
                    'reason' => $reason,
                ]
            );

            return $this->renderTransaction($id, 'İade isteği işlendi.', null);
        } catch (\Throwable $exception) {
            return $this->renderTransaction($id, null, $exception->getMessage(), 422);
        }
    }

    private function renderIndex(
        ?string $message,
        ?string $error,
        int $status = 200
    ): Response {
        $gatewayViews = [];
        foreach ($this->gateways->all() as $gateway) {
            $gatewayViews[] = $this->config->adminView($gateway->key());
        }

        return Response::html(
            $this->views->adminPage('admin.payments.index', [
                'pageTitle' => 'Ödemeler',
                'csrf' => $this->csrf->token(),
                'gateways' => $gatewayViews,
                'transactions' => $this->paymentRepository->transactions(),
                'message' => $message,
                'error' => $error,
            ]),
            $status
        );
    }

    private function renderTransaction(
        int $id,
        ?string $message,
        ?string $error,
        int $status = 200
    ): Response {
        $transaction = $this->paymentRepository->findTransaction($id);
        if ($transaction === null) {
            throw new HttpException(
                404,
                'Payment transaction not found.',
                'payment_transaction_not_found'
            );
        }

        return Response::html(
            $this->views->adminPage('admin.payments.show', [
                'pageTitle' => 'Ödeme ' . (string) $transaction['public_id'],
                'csrf' => $this->csrf->token(),
                'refundKey' => bin2hex(random_bytes(16)),
                'transaction' => $transaction,
                'callbacks' => $this->paymentRepository->callbacksForTransaction($id),
                'refunds' => $this->paymentRepository->refundsForTransaction($id),
                'message' => $message,
                'error' => $error,
            ]),
            $status
        );
    }

    /**
     * @param array<string,mixed> $values
     * @return array<string,mixed>
     */
    private function stringMap(array $values): array
    {
        $result = [];
        foreach ($values as $key => $value) {
            if (is_array($value)) {
                $result[$key] = array_values(array_map('strval', $value));
                continue;
            }
            if (is_scalar($value) || $value === null) {
                $result[$key] = $value === null ? '' : (string) $value;
            }
        }

        return $result;
    }

    /** @param array<string,string> $params */
    private function transactionId(array $params): int
    {
        $raw = $params['id'] ?? '';
        if (!ctype_digit($raw) || (int) $raw <= 0) {
            throw new HttpException(
                404,
                'Payment transaction not found.',
                'payment_transaction_not_found'
            );
        }

        return (int) $raw;
    }

    private function requireActor(): int
    {
        $userId = $this->auth->currentUserId();
        if ($userId === null) {
            throw new HttpException(401, 'Authentication required.', 'auth_required');
        }

        return $userId;
    }
}
