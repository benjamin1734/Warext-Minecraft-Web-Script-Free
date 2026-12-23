<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Minecraft;

use Warext\MinecraftWeb\Domain\Minecraft\ConnectorResult;
use Warext\MinecraftWeb\Domain\Minecraft\MinecraftConnectorInterface;
use Warext\MinecraftWeb\Domain\Minecraft\ServerConnection;

final class FakeMinecraftConnector implements MinecraftConnectorInterface
{
    /** @var list<string> */
    public array $commands = [];

    /** @var list<ConnectorResult> */
    private array $results = [];

    public function pushResult(ConnectorResult $result): void
    {
        $this->results[] = $result;
    }

    public function execute(
        ServerConnection $connection,
        string $command
    ): ConnectorResult {
        $this->commands[] = $command;

        return array_shift($this->results)
            ?? new ConnectorResult(true, 'OK', 1);
    }
}
