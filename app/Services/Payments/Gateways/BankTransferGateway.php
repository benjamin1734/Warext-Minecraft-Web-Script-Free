<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Payments\Gateways;

use Warext\MinecraftWeb\Services\Payments\PaymentCallbackLookup;
use Warext\MinecraftWeb\Services\Payments\PaymentCallbackRequest;
use Warext\MinecraftWeb\Services\Payments\PaymentCallbackResult;
use Warext\MinecraftWeb\Services\Payments\PaymentCreateRequest;
use Warext\MinecraftWeb\Services\Payments\PaymentGatewayInterface;
use Warext\MinecraftWeb\Services\Payments\PaymentInitiation;
use Warext\MinecraftWeb\Services\Payments\PaymentRefundRequest;
use Warext\MinecraftWeb\Services\Payments\PaymentRefundResult;

/** Manual EFT/IBAN payments. Funds are never marked paid automatically. */
final class BankTransferGateway implements PaymentGatewayInterface
{
    public function __construct(private readonly string $baseUrl)
    {
    }

    public function key(): string { return 'bank_transfer'; }
    public function name(): string { return 'Havale / EFT (IBAN)'; }

    public function configSchema(): array
    {
        return [
            'public' => [
                ['key' => 'bank_name', 'label' => 'Banka adı', 'type' => 'text', 'required' => true],
                ['key' => 'account_holder', 'label' => 'Hesap sahibi', 'type' => 'text', 'required' => true],
                ['key' => 'iban', 'label' => 'IBAN', 'type' => 'text', 'required' => true],
                ['key' => 'instructions', 'label' => 'Ödeme notu', 'type' => 'textarea', 'required' => false],
            ],
            'secret' => [],
        ];
    }

    public function validateConfig(array $config): void
    {
        foreach (['bank_name', 'account_holder', 'iban'] as $key) {
            if (trim((string) ($config[$key] ?? '')) === '') {
                throw new \InvalidArgumentException('Havale ayarlarında ' . $key . ' alanı zorunludur.');
            }
        }

        $iban = strtoupper((string) preg_replace('/\s+/', '', (string) $config['iban']));
        if (preg_match('/^TR[0-9]{24}$/', $iban) !== 1 || !$this->validIbanChecksum($iban)) {
            throw new \InvalidArgumentException('Türkiye IBAN biçimi veya kontrol basamağı geçersiz.');
        }
    }

    public function createPayment(PaymentCreateRequest $request, array $config): PaymentInitiation
    {
        $this->validateConfig($config);
        if (!str_starts_with($this->baseUrl, 'https://')
            && !str_starts_with($this->baseUrl, 'http://127.0.0.1')
            && !str_starts_with($this->baseUrl, 'http://localhost')) {
            throw new \RuntimeException('APP_URL must use HTTPS for payment links.');
        }

        return new PaymentInitiation(
            'manual-' . $request->orderPublicId,
            null,
            $request->transactionPublicId,
            $this->baseUrl . '/payments/bank-transfer/' . rawurlencode($request->transactionPublicId),
            'redirect',
            ['payment_type' => 'manual_bank_transfer']
        );
    }

    public function callbackLookup(PaymentCallbackRequest $request, array $config): PaymentCallbackLookup
    {
        throw new \InvalidArgumentException('Manual bank transfers do not use payment callbacks.');
    }

    public function verifyCallback(PaymentCallbackRequest $request, array $config): bool { return false; }

    public function handleCallback(PaymentCallbackRequest $request, array $config, array $transaction): PaymentCallbackResult
    {
        return new PaymentCallbackResult(false, 'pending', null, null, null, null, 'manual_payment', 'Manual bank transfer requires admin confirmation.', 'rejected');
    }

    public function queryPayment(array $transaction, array $config): ?array { return null; }

    public function refund(PaymentRefundRequest $request, array $config): PaymentRefundResult
    {
        return new PaymentRefundResult('failed', null, 'manual_refund', 'Havale iadeleri banka üzerinden elle yapılmalıdır.');
    }

    public function healthCheck(array $config): array
    {
        try {
            $this->validateConfig($config);
            return ['ok' => true, 'message' => 'Havale bilgileri geçerli. Ödeme admin onayıyla işaretlenir.'];
        } catch (\Throwable $exception) {
            return ['ok' => false, 'message' => $exception->getMessage()];
        }
    }

    private function validIbanChecksum(string $iban): bool
    {
        $rearranged = substr($iban, 4) . substr($iban, 0, 4);
        $remainder = 0;
        foreach (str_split($rearranged) as $character) {
            $digits = ctype_alpha($character) ? (string) (ord($character) - 55) : $character;
            foreach (str_split($digits) as $digit) {
                $remainder = ($remainder * 10 + (int) $digit) % 97;
            }
        }
        return $remainder === 1;
    }
}
