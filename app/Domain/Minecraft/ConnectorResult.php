<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Domain\Minecraft;

final class ConnectorResult
{
    public function __construct(
        public readonly bool $success,
        public readonly string $response,
        public readonly int $durationMs,
        public readonly ?string $error = null
    ) {
    }
}
