<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Minecraft;

use Warext\MinecraftWeb\Domain\Minecraft\ConnectorResult;
use Warext\MinecraftWeb\Domain\Minecraft\MinecraftConnectorInterface;
use Warext\MinecraftWeb\Domain\Minecraft\ServerConnection;

/** Legacy Waterflames Websend socket protocol (default SHA-512 password challenge). */
final class WebSendConnector implements MinecraftConnectorInterface
{
    public function execute(ServerConnection $connection, string $command): ConnectorResult
    {
        $started = hrtime(true);
        $stream = $this->connect($connection);
        if ($stream === false) {
            return new ConnectorResult(false, '', $this->duration($started), 'Websend bağlantısı kurulamadı.');
        }
        try {
            $this->writeAll($stream, "\x15");
            $this->writeUtf16String($stream, 'websendmagic');
            $seed = $this->readInt($stream);
            if ($seed >= 2147483648) {
                $seed -= 4294967296;
            }
            $this->writeUtf16String($stream, hash('sha512', (string) $seed . $connection->password));
            if ($this->readInt($stream) !== 1) {
                throw new \RuntimeException('Websend parolası reddedildi.');
            }

            $this->writeAll($stream, "\x02");
            $this->writeUtf16String($stream, $command);
            $accepted = $this->readInt($stream) === 1;
            $this->writeAll($stream, "\x14");
            return new ConnectorResult(
                $accepted,
                $accepted ? 'Komut Websend tarafından kabul edildi.' : '',
                $this->duration($started),
                $accepted ? null : 'Websend komutu çalıştırmayı reddetti.'
            );
        } catch (\Throwable $exception) {
            return new ConnectorResult(false, '', $this->duration($started), $exception->getMessage());
        } finally {
            fclose($stream);
        }
    }

    /** @return resource|false */
    private function connect(ServerConnection $connection)
    {
        $errno = 0;
        $error = '';
        $timeout = max(0.25, $connection->timeoutMs / 1000);
        $stream = @stream_socket_client(
            'tcp://' . $this->formatHost($connection->host) . ':' . $connection->port,
            $errno,
            $error,
            $timeout
        );
        if (is_resource($stream)) {
            stream_set_timeout($stream, (int) ceil($timeout), (int) (($timeout - floor($timeout)) * 1_000_000));
        }
        return $stream;
    }

    /** @param resource $stream */
    private function writeUtf16String($stream, string $value): void
    {
        $encoded = mb_convert_encoding($value, 'UTF-16BE', 'UTF-8');
        $this->writeAll($stream, pack('N', intdiv(strlen($encoded), 2)) . $encoded);
    }

    /** @param resource $stream */
    private function readInt($stream): int
    {
        $value = unpack('Nvalue', $this->readExact($stream, 4));
        if (!is_array($value) || !isset($value['value'])) {
            throw new \RuntimeException('Websend yanıtı okunamadı.');
        }
        return (int) $value['value'];
    }

    /** @param resource $stream */
    private function readExact($stream, int $length): string
    {
        $buffer = '';
        while (strlen($buffer) < $length && !feof($stream)) {
            $chunk = fread($stream, $length - strlen($buffer));
            if (!is_string($chunk) || $chunk === '') {
                $meta = stream_get_meta_data($stream);
                throw new \RuntimeException(!empty($meta['timed_out']) ? 'Websend bağlantısı zaman aşımına uğradı.' : 'Websend bağlantısı beklenmedik biçimde kapandı.');
            }
            $buffer .= $chunk;
        }
        if (strlen($buffer) !== $length) {
            throw new \RuntimeException('Websend yanıtı eksik geldi.');
        }
        return $buffer;
    }

    /** @param resource $stream */
    private function writeAll($stream, string $data): void
    {
        $offset = 0;
        while ($offset < strlen($data)) {
            $written = fwrite($stream, substr($data, $offset));
            if (!is_int($written) || $written < 1) {
                throw new \RuntimeException('Websend isteği gönderilemedi.');
            }
            $offset += $written;
        }
    }

    private function formatHost(string $host): string
    {
        return str_contains($host, ':') && !str_starts_with($host, '[') ? '[' . $host . ']' : $host;
    }

    private function duration(int $started): int
    {
        return (int) round((hrtime(true) - $started) / 1_000_000);
    }
}
