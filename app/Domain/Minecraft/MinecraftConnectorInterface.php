<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Domain\Minecraft;

interface MinecraftConnectorInterface
{
    public function execute(
        ServerConnection $connection,
        string $command
    ): ConnectorResult;
}
