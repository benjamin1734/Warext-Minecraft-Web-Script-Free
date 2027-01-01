<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Admin;

/**
 * Generates traceable error codes, appends redacted records to storage/logs/app.log,
 * and returns structured JSON payloads for top-right toast notifications.
 */
final class AdminToastLogger
{
    public function __construct(private readonly string $basePath) {}

    /** @param array<string,mixed> $context */
    public function logError(string $scope, string $message, array $context = []): string
    {
        $code = 'ERR-' . gmdate('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $logDir = $this->basePath . '/storage/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0775, true);
        }
        $entry = [
            'ts' => gmdate('c'),
            'level' => 'error',
            'code' => $code,
            'scope' => $scope,
            'message' => mb_substr($message, 0, 500),
            'context' => $this->redact($context),
        ];
        @file_put_contents(
            $logDir . '/app.log',
            json_encode($entry, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n",
            FILE_APPEND | LOCK_EX
        );
        return $code;
    }

    /** @return array{ok:true,message:string,data?:array<string,mixed>} */
    public function ok(string $message = 'İşlem kaydedildi.', array $data = []): array
    {
        $payload = ['ok' => true, 'message' => $message];
        if ($data !== []) {
            $payload['data'] = $data;
        }
        return $payload;
    }

    /**
     * @param array<string,mixed> $context
     * @return array{ok:false,message:string,error_code:string}
     */
    public function fail(string $scope, string $message, array $context = []): array
    {
        $code = $this->logError($scope, $message, $context);
        return [
            'ok' => false,
            'message' => $message,
            'error_code' => $code,
        ];
    }

    /** @param array<string,mixed> $context @return array<string,mixed> */
    private function redact(array $context): array
    {
        $out = [];
        foreach ($context as $key => $value) {
            if (preg_match('/pass|secret|token|key|auth|csrf/i', (string) $key) === 1) {
                $out[$key] = '[redacted]';
                continue;
            }
            $out[$key] = is_array($value) ? $this->redact($value) : (is_scalar($value) || $value === null ? $value : '[object]');
        }
        return $out;
    }
}
