<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Notifications;

final class CurlWebhookHttpClient implements WebhookHttpClientInterface
{
    public function __construct(private readonly OutboundUrlPolicy $policy)
    {
    }

    /**
     * @param array<string,string> $headers
     * @return array{status:int,body:string}
     */
    public function post(
        string $url,
        string $body,
        array $headers,
        int $timeoutSeconds
    ): array {
        $resolution = $this->policy->resolve($url);

        $handle = curl_init($url);
        if ($handle === false) {
            throw new \RuntimeException('Unable to initialize webhook HTTP client.');
        }

        $headerLines = [];
        foreach ($headers as $name => $value) {
            $headerLines[] = $name . ': ' . $value;
        }

        curl_setopt_array($handle, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => min(10, max(1, $timeoutSeconds)),
            CURLOPT_TIMEOUT => max(1, min(30, $timeoutSeconds)),
            CURLOPT_HTTPHEADER => $headerLines,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_USERAGENT => 'Warext-Minecraft-Web-Script/Notification',
            CURLOPT_RESOLVE => [sprintf(
                '%s:%d:%s',
                $resolution['host'],
                $resolution['port'],
                $resolution['ip']
            )],
        ]);

        $response = curl_exec($handle);
        if ($response === false) {
            $error = curl_error($handle);
            throw new \RuntimeException('Webhook request failed: ' . $error);
        }

        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        return [
            'status' => $status,
            'body' => mb_substr((string) $response, 0, 4000),
        ];
    }
}
