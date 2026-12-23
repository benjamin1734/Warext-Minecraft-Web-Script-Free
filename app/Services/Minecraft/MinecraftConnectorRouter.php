<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Minecraft;

use Warext\MinecraftWeb\Domain\Minecraft\ConnectorResult;
use Warext\MinecraftWeb\Domain\Minecraft\MinecraftConnectorInterface;
use Warext\MinecraftWeb\Domain\Minecraft\ServerConnection;

final class MinecraftConnectorRouter implements MinecraftConnectorInterface
{
    public function __construct(
        private readonly MinecraftConnectorInterface $rcon,
        private readonly MinecraftConnectorInterface $websend,
        private readonly MinecraftConnectorInterface $websender
    ) {
    }

    public function execute(ServerConnection $connection, string $command): ConnectorResult
    {
        $connector = match ($connection->provider) {
            'rcon' => $this->rcon,
            'websend' => $this->websend,
            'websender' => $this->websender,
            default => null,
        };
        if ($connector === null) {
            return new ConnectorResult(false, '', 0, 'Minecraft bağlantı türü desteklenmiyor.');
        }
        return $connector->execute($connection, $command);
    }
}
