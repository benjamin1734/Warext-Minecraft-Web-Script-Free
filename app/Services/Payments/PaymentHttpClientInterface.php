<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Payments;

interface PaymentHttpClientInterface
{
    /**
     * @param array<string,string|int> $data
     * @return array{status:int,body:string}
     */
    public function postForm(string $url, array $data, int $timeoutSeconds = 20, array $headers = []): array;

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
    ): array;

    /** @param array<string,string> $headers @return array{status:int,body:string} */
    public function getJson(string $url, array $headers = [], int $timeoutSeconds = 20): array;
}
