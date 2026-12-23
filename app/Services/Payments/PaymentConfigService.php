<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Payments;

use Warext\MinecraftWeb\Repositories\PaymentRepository;
use Warext\MinecraftWeb\Security\AppKeyCipher;

final class PaymentConfigService
{
    public function __construct(
        private readonly PaymentRepository $payments,
        private readonly PaymentGatewayRegistry $registry,
        private readonly AppKeyCipher $cipher
    ) {
    }

    /** @return array<string,mixed> */
    public function config(string $gatewayKey, bool $requireEnabled = true): array
    {
        $row = $this->payments->gatewaySetting($gatewayKey);
        if ($row === null) {
            throw new \InvalidArgumentException('Payment gateway setting was not found.');
        }
        if ($requireEnabled && (int) $row['enabled'] !== 1) {
            throw new \RuntimeException('Payment gateway is disabled.');
        }

        $public = $this->decodeObject($row['public_config'] ?? null);
        $secrets = [];
        $encrypted = $row['encrypted_secrets'] ?? null;
        if (is_string($encrypted) && $encrypted !== '') {
            $decoded = $this->cipher->decrypt(
                $encrypted,
                'payment.gateway.' . $gatewayKey . '.secrets'
            );
            $secrets = $this->decodeObject($decoded);
        }

        $config = array_merge(
            $public,
            $secrets,
            ['environment' => (string) $row['environment']]
        );
        $this->registry->get($gatewayKey)->validateConfig($config);

        return $config;
    }

    /** @return list<array<string,mixed>> */
    public function availableGateways(): array
    {
        $result = [];
        foreach ($this->payments->gatewaySettings() as $row) {
            if ((int) $row['enabled'] !== 1) {
                continue;
            }
            try {
                $gateway = $this->registry->get((string) $row['gateway_key']);
            } catch (\InvalidArgumentException) {
                continue;
            }
            try {
                $this->config($gateway->key(), true);
            } catch (\Throwable) {
                continue;
            }
            $result[] = [
                'key' => $gateway->key(),
                'name' => $gateway->name(),
                'environment' => (string) $row['environment'],
            ];
        }

        return $result;
    }

    /**
     * @param array<string,mixed> $public
     * @param array<string,mixed> $secrets
     */
    public function save(
        string $gatewayKey,
        bool $enabled,
        string $environment,
        array $public,
        array $secrets,
        int $actorUserId
    ): void {
        if (!in_array($environment, ['sandbox', 'production'], true)) {
            throw new \InvalidArgumentException('Gateway environment must be sandbox or production.');
        }

        $gateway = $this->registry->get($gatewayKey);
        $existing = $this->payments->gatewaySetting($gatewayKey);
        $existingSecrets = [];

        if ($existing !== null && is_string($existing['encrypted_secrets'] ?? null)
            && (string) $existing['encrypted_secrets'] !== '') {
            $existingSecrets = $this->decodeObject(
                $this->cipher->decrypt(
                    (string) $existing['encrypted_secrets'],
                    'payment.gateway.' . $gatewayKey . '.secrets'
                )
            );
        }

        foreach ($secrets as $key => $value) {
            if ($value === null || trim((string) $value) === '') {
                unset($secrets[$key]);
            }
        }
        $mergedSecrets = array_merge($existingSecrets, $secrets);
        $config = array_merge($public, $mergedSecrets, ['environment' => $environment]);

        if ($enabled) {
            $gateway->validateConfig($config);
        }

        $publicJson = json_encode(
            $public,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );
        $secretJson = json_encode(
            $mergedSecrets,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );

        $this->payments->saveGatewaySetting(
            $gatewayKey,
            $gateway->name(),
            $enabled,
            $environment,
            $publicJson,
            $mergedSecrets !== []
                ? $this->cipher->encrypt(
                    $secretJson,
                    'payment.gateway.' . $gatewayKey . '.secrets'
                )
                : null,
            $actorUserId
        );
    }

    /** @return array<string,mixed> */
    public function adminView(string $gatewayKey): array
    {
        $gateway = $this->registry->get($gatewayKey);
        $row = $this->payments->gatewaySetting($gatewayKey);
        if ($row === null) {
            throw new \InvalidArgumentException('Gateway setting not found.');
        }

        return [
            'key' => $gateway->key(),
            'name' => $gateway->name(),
            'schema' => $gateway->configSchema(),
            'enabled' => (int) $row['enabled'] === 1,
            'environment' => (string) $row['environment'],
            'public' => $this->decodeObject($row['public_config'] ?? null),
            'has_secrets' => is_string($row['encrypted_secrets'] ?? null)
                && (string) $row['encrypted_secrets'] !== '',
        ];
    }

    /** @return array<string,mixed> */
    private function decodeObject(mixed $value): array
    {
        if (!is_string($value) || trim($value) === '') {
            return [];
        }

        $decoded = json_decode($value, true, 64, JSON_THROW_ON_ERROR);

        return is_array($decoded) ? $decoded : [];
    }
}
