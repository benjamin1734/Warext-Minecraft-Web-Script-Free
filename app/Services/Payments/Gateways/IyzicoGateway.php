<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Payments\Gateways;

use Warext\MinecraftWeb\Services\Payments\PaymentCallbackLookup;
use Warext\MinecraftWeb\Services\Payments\PaymentCallbackRequest;
use Warext\MinecraftWeb\Services\Payments\PaymentCallbackResult;
use Warext\MinecraftWeb\Services\Payments\PaymentCreateRequest;
use Warext\MinecraftWeb\Services\Payments\PaymentGatewayInterface;
use Warext\MinecraftWeb\Services\Payments\PaymentHttpClientInterface;
use Warext\MinecraftWeb\Services\Payments\PaymentInitiation;
use Warext\MinecraftWeb\Services\Payments\PaymentRefundRequest;
use Warext\MinecraftWeb\Services\Payments\PaymentRefundResult;

final class IyzicoGateway implements PaymentGatewayInterface
{
    private const INITIALIZE_PATH = '/payment/iyzipos/checkoutform/initialize/auth/ecom';
    private const RETRIEVE_PATH = '/payment/iyzipos/checkoutform/auth/ecom/detail';
    private const REFUND_PATH = '/v2/payment/refund';

    public function __construct(private readonly PaymentHttpClientInterface $http)
    {
    }

    public function key(): string
    {
        return 'iyzico';
    }

    public function name(): string
    {
        return 'iyzico';
    }

    public function configSchema(): array
    {
        return [
            'public' => [
                ['key' => 'enabled_installments', 'label' => 'İzin verilen taksit sayıları', 'type' => 'text', 'required' => false],
            ],
            'secret' => [
                ['key' => 'api_key', 'label' => 'API anahtarı', 'type' => 'password', 'required' => true],
                ['key' => 'secret_key', 'label' => 'Gizli anahtar', 'type' => 'password', 'required' => true],
            ],
        ];
    }

    public function validateConfig(array $config): void
    {
        foreach (['api_key', 'secret_key'] as $key) {
            if (trim((string) ($config[$key] ?? '')) === '') {
                throw new \InvalidArgumentException('iyzico configuration is missing ' . $key . '.');
            }
        }

        $environment = (string) ($config['environment'] ?? 'sandbox');
        if (!in_array($environment, ['sandbox', 'production'], true)) {
            throw new \InvalidArgumentException('iyzico environment is invalid.');
        }

        $this->installments($config);
    }

    public function createPayment(
        PaymentCreateRequest $request,
        array $config
    ): PaymentInitiation {
        $this->validateConfig($config);
        $this->assertBuyer($request->buyer);

        $basketItems = [];
        foreach ($request->items as $index => $item) {
            $quantity = max(1, (int) $item['quantity']);
            $lineMinor = (int) $item['unit_price_minor'] * $quantity;
            $basketItems[] = [
                'id' => $request->orderPublicId . '-' . ($index + 1),
                'name' => mb_substr(
                    (string) $item['name'] . ($quantity > 1 ? ' x' . $quantity : ''),
                    0,
                    120
                ),
                'category1' => 'Minecraft',
                'itemType' => 'VIRTUAL',
                'price' => $this->minorToDecimal($lineMinor),
            ];
        }

        $buyerId = $request->transactionPublicId;
        $address = [
            'contactName' => $this->buyerName($request->buyer),
            'city' => (string) $request->buyer['city'],
            'country' => (string) $request->buyer['country'],
            'address' => (string) $request->buyer['address'],
            'zipCode' => (string) $request->buyer['zip'],
        ];

        $payload = [
            'locale' => 'tr',
            'conversationId' => $request->transactionPublicId,
            'price' => $request->amountDecimal(),
            'paidPrice' => $request->amountDecimal(),
            'currency' => strtoupper($request->currency),
            'basketId' => $request->orderPublicId,
            'paymentGroup' => 'PRODUCT',
            'callbackUrl' => $request->callbackUrl,
            'enabledInstallments' => $this->installments($config),
            'buyer' => [
                'id' => $buyerId,
                'name' => (string) $request->buyer['name'],
                'surname' => (string) $request->buyer['surname'],
                'gsmNumber' => (string) $request->buyer['phone'],
                'email' => $request->email,
                'identityNumber' => (string) $request->buyer['identity_number'],
                'lastLoginDate' => gmdate('Y-m-d H:i:s'),
                'registrationDate' => gmdate('Y-m-d H:i:s'),
                'registrationAddress' => (string) $request->buyer['address'],
                'ip' => $request->ipAddress,
                'city' => (string) $request->buyer['city'],
                'country' => (string) $request->buyer['country'],
                'zipCode' => (string) $request->buyer['zip'],
            ],
            'billingAddress' => $address,
            'basketItems' => $basketItems,
        ];

        $decoded = $this->signedPost(self::INITIALIZE_PATH, $payload, $config);
        if (($decoded['status'] ?? null) !== 'success') {
            throw new \RuntimeException(
                'iyzico payment initialization failed: '
                . trim((string) ($decoded['errorMessage'] ?? 'unknown_error'))
            );
        }

        $token = trim((string) ($decoded['token'] ?? ''));
        $paymentPageUrl = trim((string) ($decoded['paymentPageUrl'] ?? ''));
        if ($token === '' || $paymentPageUrl === '') {
            throw new \RuntimeException('iyzico payment initialization returned incomplete data.');
        }

        if (!$this->verifyResponseSignature(
            $decoded,
            ['conversationId', 'token'],
            (string) $config['secret_key']
        )) {
            throw new \RuntimeException('iyzico initialize response signature validation failed.');
        }

        return new PaymentInitiation(
            $request->transactionPublicId,
            null,
            $token,
            $paymentPageUrl,
            'redirect',
            [
                'conversation_id' => (string) ($decoded['conversationId'] ?? ''),
            ]
        );
    }

    public function callbackLookup(
        PaymentCallbackRequest $request,
        array $config
    ): PaymentCallbackLookup {
        return new PaymentCallbackLookup('provider_token', $request->value('token'));
    }

    public function verifyCallback(
        PaymentCallbackRequest $request,
        array $config
    ): bool {
        $token = $request->value('token');

        return $token !== '' && preg_match('/^[A-Za-z0-9._-]{8,255}$/', $token) === 1;
    }

    /**
     * @param array<string,mixed> $config
     * @param array<string,mixed> $transaction
     */
    public function handleCallback(
        PaymentCallbackRequest $request,
        array $config,
        array $transaction
    ): PaymentCallbackResult {
        $this->validateConfig($config);
        if (!$this->verifyCallback($request, $config)) {
            return new PaymentCallbackResult(
                false,
                'failed',
                null,
                null,
                null,
                null,
                'invalid_token',
                'iyzico callback token is missing or malformed.',
                '',
                true
            );
        }

        $token = $request->value('token');
        $decoded = $this->signedPost(self::RETRIEVE_PATH, [
            'locale' => 'tr',
            'conversationId' => (string) $transaction['public_id'],
            'token' => $token,
        ], $config);

        $signatureValid = $this->verifyResponseSignature(
            $decoded,
            [
                'paymentStatus',
                'paymentId',
                'currency',
                'basketId',
                'conversationId',
                'paidPrice',
                'price',
                'token',
            ],
            (string) $config['secret_key']
        );

        $status = strtoupper((string) ($decoded['paymentStatus'] ?? ''));
        $fraudStatus = is_numeric($decoded['fraudStatus'] ?? null)
            ? (int) $decoded['fraudStatus']
            : null;
        $resultStatus = match (true) {
            $status === 'FAILURE' => 'failed',
            $status === 'SUCCESS' && $fraudStatus === 1 => 'succeeded',
            $fraudStatus === -1 => 'failed',
            default => 'pending',
        };

        return new PaymentCallbackResult(
            $signatureValid,
            $resultStatus,
            $this->decimalToMinor($decoded['price'] ?? null),
            is_scalar($decoded['currency'] ?? null)
                ? strtoupper((string) $decoded['currency'])
                : null,
            is_scalar($decoded['paymentId'] ?? null)
                ? (string) $decoded['paymentId']
                : null,
            is_scalar($decoded['paymentId'] ?? null)
                ? 'iyzico-payment-' . (string) $decoded['paymentId']
                : null,
            is_scalar($decoded['errorCode'] ?? null) ? (string) $decoded['errorCode'] : null,
            is_scalar($decoded['errorMessage'] ?? null) ? (string) $decoded['errorMessage'] : null,
            '',
            true,
            $decoded
        );
    }

    /**
     * @param array<string,mixed> $transaction
     * @param array<string,mixed> $config
     * @return array<string,mixed>|null
     */
    public function queryPayment(array $transaction, array $config): ?array
    {
        $token = trim((string) ($transaction['provider_token'] ?? ''));
        if ($token === '') {
            return null;
        }

        return $this->signedPost(self::RETRIEVE_PATH, [
            'locale' => 'tr',
            'conversationId' => (string) $transaction['public_id'],
            'token' => $token,
        ], $config);
    }

    public function refund(
        PaymentRefundRequest $request,
        array $config
    ): PaymentRefundResult {
        $this->validateConfig($config);
        $paymentId = trim((string) $request->providerPaymentId);
        if ($paymentId === '') {
            throw new \InvalidArgumentException('iyzico provider payment ID is required for refunds.');
        }

        $decoded = $this->signedPost(self::REFUND_PATH, [
            'locale' => 'tr',
            'conversationId' => $request->reference,
            'paymentId' => $paymentId,
            'price' => $request->amountDecimal(),
            'currency' => strtoupper($request->currency),
        ], $config);

        $signatureValid = $this->verifyResponseSignature(
            $decoded,
            ['paymentId', 'price', 'currency', 'conversationId'],
            (string) $config['secret_key']
        );

        if (($decoded['status'] ?? null) === 'success' && $signatureValid) {
            return new PaymentRefundResult(
                'succeeded',
                is_scalar($decoded['refundHostReference'] ?? null)
                    ? (string) $decoded['refundHostReference']
                    : (
                        is_scalar($decoded['paymentId'] ?? null)
                            ? (string) $decoded['paymentId']
                            : null
                    ),
                null,
                null,
                $decoded
            );
        }

        return new PaymentRefundResult(
            'failed',
            null,
            is_scalar($decoded['errorCode'] ?? null)
                ? (string) $decoded['errorCode']
                : ($signatureValid ? null : 'invalid_signature'),
            is_scalar($decoded['errorMessage'] ?? null)
                ? (string) $decoded['errorMessage']
                : (
                    $signatureValid
                        ? 'iyzico refund failed.'
                        : 'iyzico refund response signature validation failed.'
                ),
            $decoded
        );
    }

    /**
     * @param array<string,mixed> $config
     * @return array{ok:bool,message:string}
     */
    public function healthCheck(array $config): array
    {
        try {
            $this->validateConfig($config);
            return ['ok' => true, 'message' => 'iyzico configuration is structurally valid.'];
        } catch (\Throwable $exception) {
            return ['ok' => false, 'message' => $exception->getMessage()];
        }
    }

    /**
     * @param array<string,mixed> $payload
     * @param array<string,mixed> $config
     * @return array<string,mixed>
     */
    private function signedPost(string $path, array $payload, array $config): array
    {
        $json = json_encode(
            $payload,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );
        $randomKey = (string) ((int) floor(microtime(true) * 1000))
            . bin2hex(random_bytes(8));
        $signature = hash_hmac(
            'sha256',
            $randomKey . $path . $json,
            (string) $config['secret_key']
        );
        $authorization = 'IYZWSv2 ' . base64_encode(
            'apiKey:' . (string) $config['api_key']
            . '&randomKey:' . $randomKey
            . '&signature:' . $signature
        );

        $response = $this->http->postJson(
            $this->baseUrl($config) . $path,
            $payload,
            [
                'Authorization' => $authorization,
                'x-iyzi-rnd' => $randomKey,
            ],
            20
        );

        $decoded = json_decode($response['body'], true, 64, JSON_THROW_ON_ERROR);
        if (!is_array($decoded)) {
            throw new \RuntimeException('iyzico returned an invalid JSON response.');
        }

        return $decoded;
    }

    /**
     * @param array<string,mixed> $response
     * @param list<string> $fields
     */
    private function verifyResponseSignature(
        array $response,
        array $fields,
        string $secretKey
    ): bool {
        $received = strtolower(trim((string) ($response['signature'] ?? '')));
        if ($received === '') {
            return false;
        }

        $values = [];
        foreach ($fields as $field) {
            if (!array_key_exists($field, $response) || !is_scalar($response[$field])) {
                return false;
            }

            $value = (string) $response[$field];
            if (in_array($field, ['price', 'paidPrice'], true)) {
                $value = $this->normalizeDecimal($value);
            }
            $values[] = $value;
        }

        $expected = hash_hmac('sha256', implode(':', $values), $secretKey);

        return hash_equals($expected, $received);
    }

    /** @param array<string,string> $buyer */
    private function assertBuyer(array $buyer): void
    {
        foreach (
            ['name', 'surname', 'phone', 'address', 'city', 'country', 'zip', 'identity_number']
            as $key
        ) {
            if (trim((string) ($buyer[$key] ?? '')) === '') {
                throw new \InvalidArgumentException('iyzico buyer field is missing: ' . $key . '.');
            }
        }
    }

    /** @param array<string,string> $buyer */
    private function buyerName(array $buyer): string
    {
        return trim((string) $buyer['name'] . ' ' . (string) $buyer['surname']);
    }

    /**
     * @param array<string,mixed> $config
     * @return list<int>
     */
    private function installments(array $config): array
    {
        $raw = $config['enabled_installments'] ?? '1';
        if (is_array($raw)) {
            $parts = $raw;
        } else {
            $parts = preg_split('/[\s,;]+/', trim((string) $raw)) ?: [];
        }

        $allowed = [1, 2, 3, 4, 6, 9, 12];
        $result = [];
        foreach ($parts as $part) {
            $value = is_int($part) ? $part : (ctype_digit((string) $part) ? (int) $part : 0);
            if ($value > 0 && in_array($value, $allowed, true) && !in_array($value, $result, true)) {
                $result[] = $value;
            }
        }

        if ($result === []) {
            $result = [1];
        }

        sort($result);

        return $result;
    }

    /** @param array<string,mixed> $config */
    private function baseUrl(array $config): string
    {
        return (string) ($config['environment'] ?? 'sandbox') === 'production'
            ? 'https://api.iyzipay.com'
            : 'https://sandbox-api.iyzipay.com';
    }

    private function minorToDecimal(int $minor): string
    {
        if ($minor < 0) {
            throw new \InvalidArgumentException('Payment amount cannot be negative.');
        }

        return sprintf('%d.%02d', intdiv($minor, 100), $minor % 100);
    }

    private function decimalToMinor(mixed $value): ?int
    {
        if (!is_scalar($value)) {
            return null;
        }

        $text = trim((string) $value);
        if (preg_match('/^\d+(?:\.\d{1,8})?$/', $text) !== 1) {
            return null;
        }

        [$whole, $fraction] = array_pad(explode('.', $text, 2), 2, '');
        $fraction = str_pad($fraction, 2, '0');
        $thirdAndAfter = substr($fraction, 2);
        if (trim($thirdAndAfter, '0') !== '') {
            return null;
        }

        return ((int) $whole * 100) + (int) substr($fraction, 0, 2);
    }

    private function normalizeDecimal(string $value): string
    {
        if (!str_contains($value, '.')) {
            return ltrim($value, '+');
        }

        $value = rtrim($value, '0');
        $value = rtrim($value, '.');

        return $value === '' ? '0' : $value;
    }
}
