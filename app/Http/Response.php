<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Http;

final class Response
{
    /** @param array<string,string|list<string>> $headers */
    public function __construct(
        private readonly string $body = '',
        private readonly int $status = 200,
        private array $headers = [],
    ) {
    }

    public static function html(string $body, int $status = 200): self
    {
        return new self($body, $status, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    /** @param array<string,mixed> $data */
    public static function json(array $data, int $status = 200): self
    {
        return new self(
            json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            $status,
            ['Content-Type' => 'application/json; charset=UTF-8']
        );
    }

    public static function redirect(string $location, int $status = 302): self
    {
        return new self('', $status, ['Location' => $location]);
    }

    public function withHeader(string $name, string $value): self
    {
        $clone = clone $this;
        if (strtolower($name) === 'set-cookie') {
            foreach ($clone->headers as $existingName => $existingValue) {
                if (strtolower($existingName) !== 'set-cookie') {
                    continue;
                }
                $cookies = is_array($existingValue) ? $existingValue : [$existingValue];
                $clone->headers[$existingName] = [...$cookies, $value];
                return $clone;
            }
            $clone->headers[$name] = [$value];
            return $clone;
        }

        $clone->headers[$name] = $value;
        return $clone;
    }

    public function status(): int { return $this->status; }
    public function body(): string { return $this->body; }

    /** @return array<string,string|list<string>> */
    public function headers(): array { return $this->headers; }

    public function send(): void
    {
        http_response_code($this->status);
        foreach ($this->headers as $name => $value) {
            if (is_array($value)) {
                foreach ($value as $headerValue) {
                    header($name . ': ' . $headerValue, false);
                }
                continue;
            }

            // PHP may already have queued the session cookie in session_start().
            // Replacing Set-Cookie here drops it and makes the next request anonymous.
            header($name . ': ' . $value, strtolower($name) !== 'set-cookie');
        }
        echo $this->body;
    }
}
