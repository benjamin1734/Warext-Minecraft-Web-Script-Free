<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Minecraft;

use Warext\MinecraftWeb\Domain\Minecraft\ConnectorResult;
use Warext\MinecraftWeb\Domain\Minecraft\MinecraftConnectorInterface;
use Warext\MinecraftWeb\Domain\Minecraft\ServerConnection;

/** WebSender / WebSender Reloaded socket protocol. */
final class WebSenderConnector implements MinecraftConnectorInterface
{
    public function execute(ServerConnection $connection, string $command): ConnectorResult
    {
        $started = hrtime(true);
        $stream = $this->connect($connection);
        if ($stream === false) {
            return new ConnectorResult(false, '', $this->duration($started), 'WebSender bağlantısı kurulamadı.');
        }
        try {
            $this->writeAll($stream, "\x01");
            $challenge = unpack('Nvalue', $this->readExact($stream, 4));
            if (!is_array($challenge) || !isset($challenge['value'])) {
                throw new \RuntimeException('WebSender doğrulama yanıtı geçersiz.');
            }
            $signedChallenge = (int) $challenge['value'];
            if ($signedChallenge >= 2147483648) {
                $signedChallenge -= 4294967296;
            }
            $this->writeUtf16String($stream, $this->javaSha512((string) $signedChallenge . $connection->password));
            if ($this->readInt($stream) !== 1) {
                throw new \RuntimeException('WebSender parolası reddedildi.');
            }

            $encodedCommand = base64_encode($command);
            $this->writeAll($stream, "\x02");
            $this->writeUtf16String($stream, $encodedCommand);
            $accepted = $this->readInt($stream) === 1;
            $this->writeAll($stream, "\x03");
            return new ConnectorResult(
                $accepted,
                $accepted ? 'Komut WebSender tarafından kabul edildi.' : '',
                $this->duration($started),
                $accepted ? null : 'WebSender komutu çalıştırmayı reddetti.'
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

    private function javaSha512(string $value): string
    {
        $hex = ltrim(hash('sha512', $value), '0');
        if ($hex === '') {
            return '0';
        }
        return strlen($hex) % 2 === 1 ? '0' . $hex : $hex;
    }

    /** @param resource $stream */
    private function readInt($stream): int
    {
        $value = unpack('Nvalue', $this->readExact($stream, 4));
        if (!is_array($value) || !isset($value['value'])) {
            throw new \RuntimeException('WebSender yanıtı okunamadı.');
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
                throw new \RuntimeException(!empty($meta['timed_out']) ? 'WebSender bağlantısı zaman aşımına uğradı.' : 'WebSender bağlantısı beklenmedik biçimde kapandı.');
            }
            $buffer .= $chunk;
        }
        if (strlen($buffer) !== $length) {
            throw new \RuntimeException('WebSender yanıtı eksik geldi.');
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
                throw new \RuntimeException('WebSender isteği gönderilemedi.');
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
