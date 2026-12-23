<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Controllers\Web;

use Warext\MinecraftWeb\Auth\AuthService;
use Warext\MinecraftWeb\Http\HttpException;
use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;
use Warext\MinecraftWeb\Repositories\OrderRepository;
use Warext\MinecraftWeb\Security\Csrf;
use Warext\MinecraftWeb\Services\AuditService;
use Warext\MinecraftWeb\Services\Payments\PaymentCallbackRequest;
use Warext\MinecraftWeb\Services\Payments\PaymentGatewayRegistry;
use Warext\MinecraftWeb\Services\Payments\PaymentService;
use Warext\MinecraftWeb\View\ViewRenderer;

final class PaymentController
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly OrderRepository $orders,
        private readonly PaymentService $payments,
        private readonly PaymentGatewayRegistry $gateways,
        private readonly AuditService $audit,
        private readonly ViewRenderer $views,
        private readonly Csrf $csrf
    ) {
    }

    /** @param array<string,string> $params */
    public function choose(Request $request, array $params = []): Response
    {
        $userId = $this->requireUser();
        $order = $this->requireOrder($params, $userId);

        return $this->renderCheckout($order, null);
    }

    /** @param array<string,string> $params */
    public function form(Request $request, array $params = []): Response
    {
        $userId = $this->requireUser();
        $order = $this->requireOrder($params, $userId);
        $gatewayKey = trim((string) $request->body('gateway', $params['gateway'] ?? ''));
        try {
            $gateway = $this->gateway(['gateway' => $gatewayKey]);
        } catch (HttpException $exception) {
            if ($exception->status !== 404) {
                throw $exception;
            }
            return $this->renderCheckout($order, 'Geçerli bir ödeme yöntemi seç.');
        }

        return $this->renderCheckout($order, null, 200, $gateway['key']);
    }

    /** @param array<string,string> $params */
    public function start(Request $request, array $params = []): Response
    {
        $userId = $this->requireUser();
        $order = $this->requireOrder($params, $userId);
        try {
            $gateway = $this->gateway([
                'gateway' => trim((string) $request->body('gateway', $params['gateway'] ?? '')),
            ]);
        } catch (HttpException $exception) {
            if ($exception->status !== 404) {
                throw $exception;
            }
            return $this->renderCheckout($order, 'Geçerli bir ödeme yöntemi seç.', 422);
        }

        try {
            $transaction = $this->payments->start(
                (int) $order['id'],
                $userId,
                $gateway['key'],
                $this->buyer($request),
                $request->ip(),
                trim((string) $request->body('idempotency_key', ''))
            );

            $this->audit->record(
                $userId,
                'payment.start',
                'payment_transaction',
                (string) $transaction['id'],
                $request->ip(),
                $request->userAgent(),
                null,
                [
                    'gateway' => (string) $transaction['gateway_key'],
                    'order_id' => (int) $transaction['order_id'],
                    'amount_minor' => (int) $transaction['amount_minor'],
                    'currency' => (string) $transaction['currency'],
                ]
            );

            if ((string) $transaction['render_mode'] === 'redirect') {
                return Response::redirect((string) $transaction['checkout_url']);
            }

            return Response::redirect(
                '/odemeler/' . rawurlencode((string) $transaction['public_id'])
            );
        } catch (\Throwable $exception) {
            return $this->renderCheckout($order, $exception->getMessage(), 422, $gateway['key']);
        }
    }

    /** @param array<string,string> $params */
    public function checkout(Request $request, array $params = []): Response
    {
        $userId = $this->requireUser();
        $publicId = trim((string) ($params['publicId'] ?? ''));
        $transaction = $this->payments->transactionForUser($publicId, $userId);

        if ((string) $transaction['render_mode'] === 'redirect') {
            return Response::redirect((string) $transaction['checkout_url']);
        }

        return Response::html(
            $this->views->page('payments.checkout', [
                'pageTitle' => 'Güvenli Ödeme',
                'transaction' => $transaction,
            ])
        );
    }

    /** @param array<string,string> $params */
    public function bankTransferInstructions(Request $request, array $params = []): Response
    {
        $userId = $this->requireUser();
        $transaction = $this->payments->transactionForUser(
            trim((string) ($params['publicId'] ?? '')),
            $userId
        );
        if ((string) $transaction['gateway_key'] !== 'bank_transfer') {
            throw new HttpException(404, 'Payment transaction not found.', 'payment_transaction_not_found');
        }

        $config = $this->payments->gatewayConfiguration('bank_transfer');
        return Response::html($this->views->page('payments.bank-transfer', [
            'pageTitle' => 'Havale / EFT bilgileri',
            'transaction' => $transaction,
            'bankTransfer' => $config,
        ]));
    }

    /** @param array<string,string> $params */
    public function callback(Request $request, array $params = []): Response
    {
        $gatewayKey = trim((string) ($params['gateway'] ?? ''));
        if ($gatewayKey === '') {
            throw new HttpException(404, 'Payment gateway not found.', 'payment_gateway_not_found');
        }

        try {
            $payload = $request->allBody();
            if ($request->rawBody() !== '') {
                $jsonPayload = json_decode($request->rawBody(), true);
                if (is_array($jsonPayload)) {
                    $payload = $jsonPayload;
                }
            }
            $outcome = $this->payments->callback(
                $gatewayKey,
                new PaymentCallbackRequest(
                    $payload,
                    $request->headers(),
                    $request->rawBody(),
                    $request->ip()
                )
            );
        } catch (\Throwable) {
            return new Response(
                'Payment callback processing failed.',
                500,
                ['Content-Type' => 'text/plain; charset=UTF-8']
            );
        }

        if (!$outcome['accepted']) {
            return new Response(
                $outcome['error'] ?? 'Payment callback rejected.',
                400,
                ['Content-Type' => 'text/plain; charset=UTF-8']
            );
        }

        if ($outcome['browser_redirect'] && $outcome['order_id'] !== null) {
            return Response::redirect('/siparisler/' . $outcome['order_id']);
        }

        return new Response(
            $outcome['ack'],
            200,
            ['Content-Type' => 'text/plain; charset=UTF-8']
        );
    }

    /** @param array<string,string> $params */
    public function returnPage(Request $request, array $params = []): Response
    {
        $userId = $this->requireUser();
        $publicId = trim((string) ($params['publicId'] ?? ''));
        $transaction = $this->payments->transactionForUser($publicId, $userId);

        return Response::html(
            $this->views->page('payments.return', [
                'pageTitle' => 'Ödeme Durumu',
                'transaction' => $transaction,
                'reportedResult' => (string) ($params['result'] ?? ''),
            ])
        );
    }

    /**
     * @param array<string,mixed> $order
     */
    private function renderCheckout(
        array $order,
        ?string $error,
        int $status = 200,
        ?string $selectedGateway = null
    ): Response
    {
        return Response::html(
            $this->views->page('payments.choose', [
                'pageTitle' => 'Güvenli Ödeme',
                'order' => $order,
                'items' => $this->orders->items((int) $order['id']),
                'gateways' => $this->payments->availableGateways(),
                'csrf' => $this->csrf->token(),
                'idempotencyKey' => bin2hex(random_bytes(16)),
                'error' => $error,
                'selectedGateway' => $selectedGateway,
            ]),
            $status
        );
    }

    /**
     * @param array<string,string> $params
     * @return array<string,mixed>
     */
    private function requireOrder(array $params, int $userId): array
    {
        $raw = $params['id'] ?? '';
        if (!ctype_digit($raw)) {
            throw new HttpException(404, 'Order not found.', 'order_not_found');
        }

        $order = $this->orders->findForUser((int) $raw, $userId);
        if ($order === null) {
            throw new HttpException(404, 'Order not found.', 'order_not_found');
        }
        if (!in_array((string) $order['status'], ['pending_payment', 'payment_failed'], true)) {
            throw new HttpException(409, 'Order is not awaiting payment.', 'order_not_payable');
        }

        return $order;
    }

    /**
     * @param array<string,string> $params
     * @return array{key:string,name:string}
     */
    private function gateway(array $params): array
    {
        $key = trim((string) ($params['gateway'] ?? ''));
        try {
            $gateway = $this->gateways->get($key);
        } catch (\InvalidArgumentException) {
            throw new HttpException(
                404,
                'Payment gateway is unavailable.',
                'payment_gateway_unavailable'
            );
        }
        $available = array_column($this->payments->availableGateways(), null, 'key');
        if (!isset($available[$key])) {
            throw new HttpException(404, 'Payment gateway is unavailable.', 'payment_gateway_unavailable');
        }

        return ['key' => $gateway->key(), 'name' => $gateway->name()];
    }

    /** @return array<string,string> */
    private function buyer(Request $request): array
    {
        $fields = [
            'name',
            'surname',
            'phone',
            'address',
            'city',
            'country',
            'zip',
            'identity_number',
        ];
        $buyer = [];
        foreach ($fields as $field) {
            $buyer[$field] = trim((string) $request->body($field, ''));
        }

        return $buyer;
    }

    private function requireUser(): int
    {
        $userId = $this->auth->currentUserId();
        if ($userId === null) {
            throw new HttpException(401, 'Authentication required.', 'auth_required');
        }

        return $userId;
    }
}
