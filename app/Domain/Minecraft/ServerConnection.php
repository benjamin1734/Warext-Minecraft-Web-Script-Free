<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Domain\Minecraft;

final class ServerConnection
{
    public function __construct(
        public readonly string $host,
        public readonly int $port,
        public readonly string $password,
        public readonly int $timeoutMs,
        public readonly string $provider = 'rcon'
    ) {
    }
}
