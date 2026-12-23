<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Payments;

final class CurlPaymentHttpClient implements PaymentHttpClientInterface
{
    /**
     * @param array<string,string|int> $data
     * @return array{status:int,body:string}
     */
    public function postForm(string $url, array $data, int $timeoutSeconds = 20, array $headers = []): array
    {
        return $this->request(
            $url,
            http_build_query($data, '', '&', PHP_QUERY_RFC3986),
            array_merge(['Content-Type: application/x-www-form-urlencoded'], $this->formatHeaders($headers)),
            $timeoutSeconds
        );
    }

    /**
     * @param array<string,mixed> $data
     * @param array<string,string> $headers
     * @return array{status:int,body:string}
     */
    public function postJson(
        string $url,
        array $data,
        array $headers = [],
        int $timeoutSeconds = 20
    ): array {
        $encoded = json_encode(
            $data,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );
        $headerLines = ['Content-Type: application/json'];
        $headerLines = array_merge($headerLines, $this->formatHeaders($headers));

        return $this->request($url, $encoded, $headerLines, $timeoutSeconds);
    }

    public function getJson(string $url, array $headers = [], int $timeoutSeconds = 20): array
    {
        return $this->request($url, '', $this->formatHeaders($headers), $timeoutSeconds, 'GET');
    }

    /**
     * @param list<string> $headers
     * @return array{status:int,body:string}
     */
    private function request(
        string $url,
        string $body,
        array $headers,
        int $timeoutSeconds,
        string $method = 'POST'
    ): array {
        if (!str_starts_with($url, 'https://')) {
            throw new \InvalidArgumentException('Payment provider URL must use HTTPS.');
        }

        $curl = curl_init($url);
        if ($curl === false) {
            throw new \RuntimeException('Unable to initialize payment HTTP client.');
        }

        curl_setopt_array($curl, [
            CURLOPT_POST => $method === 'POST',
            CURLOPT_POSTFIELDS => $method === 'POST' ? $body : null,
            CURLOPT_HTTPGET => $method === 'GET',
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => min(10, max(1, $timeoutSeconds)),
            CURLOPT_TIMEOUT => max(1, $timeoutSeconds),
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT => 'WarextMinecraftWebScript/Payments',
        ]);

        $response = curl_exec($curl);
        if (!is_string($response)) {
            $error = curl_error($curl);
            throw new \RuntimeException('Payment provider request failed: ' . $error);
        }

        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        if ($status < 200 || $status >= 300) {
            throw new \RuntimeException('Payment provider returned HTTP ' . $status . '.');
        }

        return ['status' => $status, 'body' => $response];
    }

    /** @param array<string,string> $headers @return list<string> */
    private function formatHeaders(array $headers): array
    {
        $lines = [];
        foreach ($headers as $name => $value) {
            if (preg_match('/^[A-Za-z0-9-]{1,64}$/', $name) !== 1 || str_contains($value, "\r") || str_contains($value, "\n")) {
                throw new \InvalidArgumentException('Payment HTTP header is invalid.');
            }
            $lines[] = $name . ': ' . $value;
        }
        return $lines;
    }
}
