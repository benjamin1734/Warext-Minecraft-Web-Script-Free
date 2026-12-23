<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Minecraft;

use Warext\MinecraftWeb\Domain\Minecraft\MinecraftConnectorInterface;
use Warext\MinecraftWeb\Domain\Minecraft\ServerConnection;
use Warext\MinecraftWeb\Repositories\MinecraftServerRepository;
use Warext\MinecraftWeb\Security\AppKeyCipher;

final class MinecraftHealthService
{
    public function __construct(
        private readonly MinecraftServerRepository $servers,
        private readonly AppKeyCipher $cipher,
        private readonly MinecraftConnectorInterface $connector
    ) {
    }

    /** @return array{status:string,latency_ms:?int,response:?string,error:?string,online_players:?int,max_players:?int} */
    public function check(int $serverId): array
    {
        $server = $this->servers->find($serverId);
        if ($server === null) {
            throw new \InvalidArgumentException('Minecraft server not found.');
        }

        if ((int) $server['enabled'] !== 1) {
            throw new \InvalidArgumentException('Minecraft server is disabled.');
        }

        $connection = new ServerConnection(
            (string) $server['host'],
            (int) $server['rcon_port'],
            $this->cipher->decrypt(
                (string) $server['rcon_password_encrypted'],
                'warext:minecraft:rcon:v1'
            ),
            (int) $server['timeout_ms'],
            (string) ($server['provider'] ?? 'rcon')
        );

        $result = $this->connector->execute($connection, 'list');
        $status = $result->success ? 'online' : 'offline';
        [$onlinePlayers, $maxPlayers] = $result->success
            ? $this->playerList($result->response)
            : [null, null];

        if ($result->success && $onlinePlayers === null) {
            [$slpOnline, $slpMax] = $this->pingServerList(
                (string) $server['host'],
                max(1, min(65535, (int) ($server['port'] ?? 25565))),
                max(250, min(5000, (int) ($server['timeout_ms'] ?? 3000)))
            );
            if ($slpOnline !== null) {
                $onlinePlayers = $slpOnline;
                $maxPlayers = $slpMax;
            }
        }

        $this->servers->recordHealth(
            $serverId,
            $status,
            $result->durationMs,
            $result->success ? mb_substr($result->response, 0, 500) : null,
            $result->error,
            $onlinePlayers,
            $maxPlayers
        );

        return [
            'status' => $status,
            'latency_ms' => $result->durationMs,
            'response' => $result->success ? $result->response : null,
            'error' => $result->error,
            'online_players' => $onlinePlayers,
            'max_players' => $maxPlayers,
        ];
    }

    /** @return array{0:?int,1:?int} */
    private function playerList(string $response): array
    {
        if (preg_match(
            '/There are\\s+(\\d+)\\s+of a max of\\s+(\\d+)\\s+players online/i',
            $response,
            $matches
        ) !== 1) {
            return [null, null];
        }

        $online = max(0, (int) $matches[1]);
        $max = max(0, (int) $matches[2]);
        if ($max > 0 && $online > $max) {
            $online = $max;
        }

        return [$online, $max];
    }

    /**
     * Minecraft Server List Ping (SLP 1.7+) fallback for WebSender/WebSend connectors.
     * @return array{0:?int,1:?int}
     */
    private function pingServerList(string $host, int $port, int $timeoutMs): array
    {
        $formattedHost = str_contains($host, ':') && !str_starts_with($host, '[') ? '[' . $host . ']' : $host;
        $errno = 0;
        $errstr = '';
        $timeout = max(0.25, $timeoutMs / 1000);
        $stream = @stream_socket_client('tcp://' . $formattedHost . ':' . $port, $errno, $errstr, $timeout);
        if (!is_resource($stream)) {
            return [null, null];
        }

        try {
            stream_set_timeout($stream, (int) ceil($timeout), (int) (($timeout - floor($timeout)) * 1_000_000));
            $hostBytes = $host;
            $handshakeData = "\x00"
                . $this->packVarInt(763)
                . $this->packVarInt(strlen($hostBytes)) . $hostBytes
                . pack('n', $port)
                . "\x01";
            fwrite($stream, $this->packVarInt(strlen($handshakeData)) . $handshakeData);
            fwrite($stream, "\x01\x00");

            $packetLen = $this->readVarInt($stream);
            $packetId = $this->readVarInt($stream);
            if ($packetLen <= 0 || $packetId !== 0) {
                return [null, null];
            }
            $jsonLen = $this->readVarInt($stream);
            if ($jsonLen <= 0 || $jsonLen > 65536) {
                return [null, null];
            }
            $json = '';
            while (strlen($json) < $jsonLen && !feof($stream)) {
                $chunk = fread($stream, $jsonLen - strlen($json));
                if (!is_string($chunk) || $chunk === '') {
                    break;
                }
                $json .= $chunk;
            }
            $decoded = json_decode($json, true);
            if (!is_array($decoded) || !is_array($decoded['players'] ?? null)) {
                return [null, null];
            }
            $online = isset($decoded['players']['online']) && is_numeric($decoded['players']['online'])
                ? max(0, (int) $decoded['players']['online'])
                : null;
            $max = isset($decoded['players']['max']) && is_numeric($decoded['players']['max'])
                ? max(0, (int) $decoded['players']['max'])
                : null;
            return [$online, $max];
        } catch (\Throwable) {
            return [null, null];
        } finally {
            fclose($stream);
        }
    }

    private function packVarInt(int $value): string
    {
        $out = '';
        do {
            $temp = $value & 0x7F;
            $value >>= 7;
            if ($value !== 0) {
                $temp |= 0x80;
            }
            $out .= chr($temp);
        } while ($value !== 0);
        return $out;
    }

    /** @param resource $stream */
    private function readVarInt($stream): int
    {
        $numRead = 0;
        $result = 0;
        do {
            $byte = fread($stream, 1);
            if (!is_string($byte) || $byte === '') {
                throw new \RuntimeException('SLP read failed.');
            }
            $val = ord($byte);
            $result |= ($val & 0x7F) << (7 * $numRead);
            $numRead++;
            if ($numRead > 5) {
                throw new \RuntimeException('VarInt too big.');
            }
        } while (($val & 0x80) !== 0);
        return $result;
    }
}
