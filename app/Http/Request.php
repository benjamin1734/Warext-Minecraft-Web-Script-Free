<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Http;

final class Request
{
    /** @var list<string> */
    private static array $trustedProxyCidrs = [];

    public static function configureTrustedProxyCidrs(string $value): void
    {
        $cidrs = preg_split('/[\\s,;]+/', trim($value), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        self::$trustedProxyCidrs = array_values(array_filter(
            $cidrs,
            static fn (string $cidr): bool => self::isValidCidr($cidr)
        ));
    }

    /**
     * @param array<string,mixed> $query
     * @param array<string,mixed> $body
     * @param array<string,mixed> $files
     * @param array<string,mixed> $server
     * @param array<string,mixed> $cookies
     */
    public function __construct(
        private readonly string $method,
        private readonly string $path,
        private readonly array $query = [],
        private readonly array $body = [],
        private readonly array $files = [],
        private readonly array $server = [],
        private readonly array $cookies = [],
        private readonly string $rawBody = '',
    ) {
    }

    public static function capture(): self
    {
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $path = rawurldecode(
            (string) (parse_url($uri, PHP_URL_PATH) ?: '/')
        );

        return new self(
            strtoupper(
                (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')
            ),
            '/' . ltrim($path, '/'),
            $_GET,
            $_POST,
            $_FILES,
            $_SERVER,
            $_COOKIE,
            (string) file_get_contents('php://input'),
        );
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path === '//' ? '/' : $this->path;
    }

    public function input(
        string $key,
        mixed $default = null
    ): mixed {
        return $this->body[$key]
            ?? $this->query[$key]
            ?? $default;
    }

    public function query(
        string $key,
        mixed $default = null
    ): mixed {
        return $this->query[$key] ?? $default;
    }

    public function body(
        string $key,
        mixed $default = null
    ): mixed {
        return $this->body[$key] ?? $default;
    }

    /** @return array<string,mixed> */
    public function allBody(): array
    {
        return $this->body;
    }

    public function file(
        string $key,
        mixed $default = null
    ): mixed {
        return $this->files[$key] ?? $default;
    }

    /** @return array<string,mixed> */
    public function allFiles(): array
    {
        return $this->files;
    }

    public function cookie(
        string $key,
        ?string $default = null
    ): ?string {
        $value = $this->cookies[$key] ?? null;

        return is_scalar($value)
            ? (string) $value
            : $default;
    }

    public function header(
        string $name,
        ?string $default = null
    ): ?string {
        $key = 'HTTP_'
            . strtoupper(
                str_replace('-', '_', $name)
            );
        $value = $this->server[$key] ?? null;

        return is_scalar($value)
            ? (string) $value
            : $default;
    }

    public function server(
        string $key,
        mixed $default = null
    ): mixed {
        return $this->server[$key] ?? $default;
    }

    public function rawBody(): string
    {
        return $this->rawBody;
    }

    /** @return array<string,string> */
    public function headers(): array
    {
        $headers = [];
        foreach ($this->server as $key => $value) {
            if (!is_scalar($value)) {
                continue;
            }
            if (str_starts_with($key, 'HTTP_')) {
                $name = strtolower(str_replace('_', '-', substr($key, 5)));
                $headers[$name] = (string) $value;
            }
        }

        return $headers;
    }

    public function ip(): string
    {
        $value = $this->server['REMOTE_ADDR'] ?? '';
        if (!is_string($value) || filter_var($value, FILTER_VALIDATE_IP) === false) {
            return '0.0.0.0';
        }
        foreach (self::$trustedProxyCidrs as $cidr) {
            if (self::ipMatchesCidr($value, $cidr)) {
                $forwarded = $this->server['HTTP_CF_CONNECTING_IP'] ?? '';
                if (is_string($forwarded) && filter_var($forwarded, FILTER_VALIDATE_IP) !== false) {
                    return $forwarded;
                }
                break;
            }
        }
        return $value;
    }

    private static function isValidCidr(string $cidr): bool
    {
        $parts = explode('/', $cidr, 2);
        $packed = @inet_pton($parts[0]);
        if ($packed === false) {
            return false;
        }
        if (!isset($parts[1])) {
            return true;
        }
        if (!ctype_digit($parts[1])) {
            return false;
        }
        $bits = (int) $parts[1];
        return $bits >= 0 && $bits <= strlen($packed) * 8;
    }

    private static function ipMatchesCidr(string $ip, string $cidr): bool
    {
        $parts = explode('/', $cidr, 2);
        $network = @inet_pton($parts[0]);
        $address = @inet_pton($ip);
        if ($network === false || $address === false || strlen($network) !== strlen($address)) {
            return false;
        }
        $bits = isset($parts[1]) ? (int) $parts[1] : strlen($network) * 8;
        $wholeBytes = intdiv($bits, 8);
        $remainingBits = $bits % 8;
        if ($wholeBytes > 0 && substr($network, 0, $wholeBytes) !== substr($address, 0, $wholeBytes)) {
            return false;
        }
        if ($remainingBits === 0) {
            return true;
        }
        $mask = (0xff << (8 - $remainingBits)) & 0xff;
        return (ord($network[$wholeBytes]) & $mask) === (ord($address[$wholeBytes]) & $mask);
    }

    public function userAgent(): string
    {
        $value = $this->server['HTTP_USER_AGENT'] ?? '';

        return is_string($value)
            ? mb_substr($value, 0, 255)
            : '';
    }
}
