<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Logging;

final class Logger
{
    public function __construct(private readonly string $file)
    {
    }

    /** @param array<string,mixed> $context */
    public function log(string $level, string $message, array $context = []): void
    {
        $dir = dirname($this->file);
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            return;
        }

        $record = [
            'time' => gmdate('c'),
            'level' => strtoupper($level),
            'message' => $message,
            'context' => $this->redact($context),
        ];

        @file_put_contents(
            $this->file,
            json_encode($record, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );
    }

    /** @param array<string,mixed> $data
     *  @return array<string,mixed>
     */
    private function redact(array $data): array
    {
        $sensitive = ['password', 'secret', 'token', 'authorization', 'api_key', 'apikey', 'rcon'];
        foreach ($data as $key => $value) {
            $normalized = strtolower((string) $key);
            if (array_any($sensitive, static fn(string $needle): bool => str_contains($normalized, $needle))) {
                $data[$key] = '[REDACTED]';
                continue;
            }

            if (is_array($value)) {
                /** @var array<string,mixed> $value */
                $data[$key] = $this->redact($value);
            }
        }

        return $data;
    }
}
