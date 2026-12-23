<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Notifications;

interface WebhookHttpClientInterface
{
    /**
     * @param array<string,string> $headers
     * @return array{status:int,body:string}
     */
    public function post(
        string $url,
        string $body,
        array $headers,
        int $timeoutSeconds
    ): array;
}
