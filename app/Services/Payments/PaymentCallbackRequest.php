<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Payments;

final readonly class PaymentCallbackRequest
{
    /**
     * @param array<string,mixed> $payload
     * @param array<string,string> $headers
     */
    public function __construct(
        public array $payload,
        public array $headers,
        public string $rawBody,
        public string $ipAddress,
    ) {
    }

    public function value(string $key, string $default = ''): string
    {
        $value = $this->payload[$key] ?? $default;

        return is_scalar($value) ? trim((string) $value) : $default;
    }

    public function header(string $name, string $default = ''): string
    {
        $needle = strtolower($name);
        foreach ($this->headers as $key => $value) {
            if (strtolower($key) === $needle) {
                return trim($value);
            }
        }

        return $default;
    }
}
