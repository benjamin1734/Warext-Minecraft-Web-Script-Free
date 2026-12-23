<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Minecraft;

use Warext\MinecraftWeb\Domain\Minecraft\ConnectorResult;
use Warext\MinecraftWeb\Domain\Minecraft\MinecraftConnectorInterface;
use Warext\MinecraftWeb\Domain\Minecraft\ServerConnection;

final class RconConnector implements MinecraftConnectorInterface
{
    private const AUTH_TYPE = 3;
    private const EXEC_TYPE = 2;
    private const MAX_PACKET_BYTES = 4_194_304;

    public function execute(
        ServerConnection $connection,
        string $command
    ): ConnectorResult {
        $started = hrtime(true);
        $address = 'tcp://' . $this->formatHost($connection->host) . ':' . $connection->port;
        $timeoutSeconds = max(0.25, $connection->timeoutMs / 1000);

        $errno = 0;
        $error = '';
        $stream = @stream_socket_client(
            $address,
            $errno,
            $error,
            $timeoutSeconds,
            STREAM_CLIENT_CONNECT
        );

        if (!is_resource($stream)) {
            return new ConnectorResult(
                false,
                '',
                $this->durationMs($started),
                'RCON connection failed.'
            );
        }

        try {
            stream_set_timeout(
                $stream,
                (int) floor($timeoutSeconds),
                (int) (($timeoutSeconds - floor($timeoutSeconds)) * 1_000_000)
            );

            $authId = random_int(1, 2_000_000_000);
            $this->writePacket($stream, $authId, self::AUTH_TYPE, $connection->password);
            $auth = $this->readPacket($stream);

            if ($auth['id'] === -1 || $auth['id'] !== $authId) {
                return new ConnectorResult(
                    false,
                    '',
                    $this->durationMs($started),
                    'RCON authentication failed.'
                );
            }

            $commandId = random_int(1, 2_000_000_000);
            $this->writePacket($stream, $commandId, self::EXEC_TYPE, $command);
            $response = $this->readPacket($stream);

            if ($response['id'] !== $commandId) {
                return new ConnectorResult(
                    false,
                    '',
                    $this->durationMs($started),
                    'RCON response ID mismatch.'
                );
            }

            return new ConnectorResult(
                true,
                $response['body'],
                $this->durationMs($started)
            );
        } catch (\Throwable $exception) {
            return new ConnectorResult(
                false,
                '',
                $this->durationMs($started),
                mb_substr($exception->getMessage(), 0, 500)
            );
        } finally {
            fclose($stream);
        }
    }

    /** @param resource $stream */
    private function writePacket(
        $stream,
        int $id,
        int $type,
        string $body
    ): void {
        if (str_contains($body, "\0")) {
            throw new \RuntimeException('RCON packet body contains NUL.');
        }

        $payload = pack('V2', $id, $type) . $body . "\0\0";
        $packet = pack('V', strlen($payload)) . $payload;
        $written = 0;
        $length = strlen($packet);

        while ($written < $length) {
            $count = fwrite($stream, substr($packet, $written));
            if ($count === false || $count === 0) {
                throw new \RuntimeException('RCON socket write failed.');
            }
            $written += $count;
        }
    }

    /**
     * @param resource $stream
     * @return array{id:int,type:int,body:string}
     */
    private function readPacket($stream): array
    {
        $header = $this->readExact($stream, 4);
        $size = unpack('Vsize', $header)['size'] ?? 0;

        if ($size < 10 || $size > self::MAX_PACKET_BYTES) {
            throw new \RuntimeException('RCON packet size is invalid.');
        }

        $payload = $this->readExact($stream, $size);
        $unpacked = unpack('Vid/Vtype', substr($payload, 0, 8));
        $id = (int) ($unpacked['id'] ?? 0);
        if ($id > 0x7fffffff) {
            $id -= 0x100000000;
        }

        return [
            'id' => $id,
            'type' => (int) ($unpacked['type'] ?? 0),
            'body' => substr($payload, 8, -2),
        ];
    }

    /** @param resource $stream */
    private function readExact($stream, int $length): string
    {
        $buffer = '';

        while (strlen($buffer) < $length) {
            $chunk = fread($stream, $length - strlen($buffer));
            if ($chunk === false || $chunk === '') {
                $meta = stream_get_meta_data($stream);
                throw new \RuntimeException(
                    !empty($meta['timed_out'])
                        ? 'RCON socket timed out.'
                        : 'RCON socket closed unexpectedly.'
                );
            }
            $buffer .= $chunk;
        }

        return $buffer;
    }

    private function durationMs(int $started): int
    {
        return max(0, (int) round((hrtime(true) - $started) / 1_000_000));
    }

    private function formatHost(string $host): string
    {
        return str_contains($host, ':') && !str_starts_with($host, '[')
            ? '[' . $host . ']'
            : $host;
    }
}
