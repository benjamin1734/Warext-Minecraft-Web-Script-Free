<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Http;

final class HttpException extends \RuntimeException
{
    public function __construct(
        public readonly int $status,
        string $message,
        public readonly string $errorCode = 'http_error',
    ) {
        parent::__construct($message);
    }
}
