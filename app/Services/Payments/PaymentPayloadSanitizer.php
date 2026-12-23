<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Payments;

final class PaymentPayloadSanitizer
{
    /**
     * @param array<string,mixed> $payload
     * @return array<string,mixed>
     */
    public function sanitize(array $payload): array
    {
        $clean = [];
        foreach ($payload as $key => $value) {
            $name = strtolower((string) $key);
            if ($this->sensitive($name)) {
                $clean[(string) $key] = '[REDACTED]';
                continue;
            }

            if (is_array($value)) {
                $clean[(string) $key] = $this->sanitize($value);
                continue;
            }

            if (is_scalar($value) || $value === null) {
                $clean[(string) $key] = $value;
            } else {
                $clean[(string) $key] = '[NON_SCALAR]';
            }
        }

        return $clean;
    }

    private function sensitive(string $key): bool
    {
        foreach (['secret', 'password', 'authorization', 'merchant_key', 'merchant_salt', 'signature', 'hash', 'token'] as $needle) {
            if (str_contains($key, $needle)) {
                return true;
            }
        }

        return false;
    }
}
