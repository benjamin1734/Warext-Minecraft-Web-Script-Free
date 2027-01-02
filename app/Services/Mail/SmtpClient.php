<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Mail;

final class SmtpClient
{
    /**
     * @param array{
     *   host:string,
     *   port:int,
     *   encryption:string,
     *   username:string,
     *   password:string,
     *   from_email:string,
     *   from_name:string,
     *   verify_peer?:bool
     * } $config
     */
    public function send(
        array $config,
        string $to,
        string $subject,
        string $body,
        int $timeoutSeconds = 12
    ): void {
        $host = trim((string) ($config['host'] ?? ''));
        $port = (int) ($config['port'] ?? 587);
        $encryption = strtolower(trim((string) ($config['encryption'] ?? 'tls')));
        $username = (string) ($config['username'] ?? '');
        $password = (string) ($config['password'] ?? '');
        $fromEmail = trim((string) ($config['from_email'] ?? ''));
        $fromName = str_replace(["\r", "\n"], '', trim((string) ($config['from_name'] ?? 'Warext')));
        $verifyPeer = ($config['verify_peer'] ?? true) !== false;

        if ($host === '' || preg_match('/[\r\n\s]/', $host) === 1) {
            throw new \InvalidArgumentException('SMTP sunucu adresi geçersiz.');
        }
        if ($port < 1 || $port > 65535) {
            throw new \InvalidArgumentException('SMTP port numarası geçersiz.');
        }
        if (!in_array($encryption, ['tls', 'ssl', 'none'], true)) {
            throw new \InvalidArgumentException('SMTP şifreleme türü geçersiz.');
        }
        if (!filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Gönderen e-posta adresi geçersiz.');
        }
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Alıcı e-posta adresi geçersiz.');
        }

        $scheme = $encryption === 'ssl' ? 'ssl://' : 'tcp://';
        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => $verifyPeer,
                'verify_peer_name' => $verifyPeer,
                'allow_self_signed' => !$verifyPeer,
                'peer_name' => $host,
            ],
        ]);

        $errno = 0;
        $errstr = '';
        $socket = @stream_socket_client(
            $scheme . $host . ':' . $port,
            $errno,
            $errstr,
            $timeoutSeconds,
            STREAM_CLIENT_CONNECT,
            $context
        );

        if (!is_resource($socket)) {
            throw new \RuntimeException(
                'SMTP bağlantısı kurulamadı (' . $host . ':' . $port . '): ' . ($errstr !== '' ? $errstr : 'Hata #' . $errno)
            );
        }

        stream_set_timeout($socket, $timeoutSeconds);

        try {
            $this->expectCode($socket, [220], 'Sunucu karşılama');
            $ehloHost = $this->localHostname();
            $ehloResponse = $this->command($socket, 'EHLO ' . $ehloHost, [250]);

            if ($encryption === 'tls') {
                $this->command($socket, 'STARTTLS', [220]);
                $cryptoFlags = STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
                if (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT')) {
                    $cryptoFlags |= STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
                }
                if (!@stream_socket_enable_crypto($socket, true, $cryptoFlags)) {
                    throw new \RuntimeException('STARTTLS güvenli bağlantısı başlatılamadı.');
                }
                $ehloResponse = $this->command($socket, 'EHLO ' . $ehloHost, [250]);
            }

            if ($username !== '') {
                $this->authenticate($socket, $username, $password, $ehloResponse);
            }

            $this->command($socket, 'MAIL FROM:<' . $fromEmail . '>', [250]);
            $this->command($socket, 'RCPT TO:<' . $to . '>', [250, 251]);
            $this->command($socket, 'DATA', [354]);

            $payload = $this->buildMessage($fromEmail, $fromName, $to, $subject, $body);
            $this->writeRaw($socket, $payload . "\r\n.\r\n");
            $this->expectCode($socket, [250], 'Mesaj kabulü');

            @fwrite($socket, "QUIT\r\n");
        } finally {
            @fclose($socket);
        }
    }

    public function buildMessage(
        string $fromEmail,
        string $fromName,
        string $to,
        string $subject,
        string $body
    ): string {
        $cleanSubject = str_replace(["\r", "\n"], '', $subject);
        $cleanFromName = str_replace(["\r", "\n"], '', $fromName);
        $encodedFrom = $cleanFromName !== ''
            ? $this->encodeHeader($cleanFromName) . ' <' . $fromEmail . '>'
            : $fromEmail;
        $domain = substr(strrchr($fromEmail, '@') ?: '@localhost', 1) ?: 'localhost';
        $messageId = '<' . bin2hex(random_bytes(12)) . '@' . $domain . '>';

        $headers = [
            'Date: ' . gmdate('D, d M Y H:i:s +0000'),
            'From: ' . $encodedFrom,
            'To: <' . $to . '>',
            'Subject: ' . $this->encodeHeader($cleanSubject),
            'Message-ID: ' . $messageId,
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
            'X-Mailer: Warext Minecraft Web Script',
        ];

        $normalizedBody = str_replace(["\r\n", "\r"], "\n", $body);
        $lines = explode("\n", $normalizedBody);
        foreach ($lines as $i => $line) {
            if (str_starts_with($line, '.')) {
                $lines[$i] = '.' . $line;
            }
        }

        return implode("\r\n", $headers) . "\r\n\r\n" . implode("\r\n", $lines);
    }

    /** @param resource $socket */
    private function authenticate($socket, string $username, string $password, string $ehloResponse): void
    {
        if (stripos($ehloResponse, 'PLAIN') !== false && stripos($ehloResponse, 'LOGIN') === false) {
            $token = base64_encode("\0" . $username . "\0" . $password);
            $this->command($socket, 'AUTH PLAIN ' . $token, [235]);
            return;
        }

        $this->command($socket, 'AUTH LOGIN', [334]);
        $this->command($socket, base64_encode($username), [334]);
        $this->command($socket, base64_encode($password), [235]);
    }

    /** @param resource $socket @param list<int> $expectedCodes */
    private function command($socket, string $cmd, array $expectedCodes): string
    {
        $this->writeRaw($socket, $cmd . "\r\n");
        $label = preg_replace('/\s.*/', '', $cmd) ?: 'CMD';
        return $this->expectCode($socket, $expectedCodes, $label);
    }

    /** @param resource $socket */
    private function writeRaw($socket, string $data): void
    {
        $total = strlen($data);
        $sent = 0;
        while ($sent < $total) {
            $written = @fwrite($socket, substr($data, $sent));
            if ($written === false || $written === 0) {
                throw new \RuntimeException('SMTP soketine veri yazılamadı.');
            }
            $sent += $written;
        }
    }

    /** @param resource $socket @param list<int> $expectedCodes */
    private function expectCode($socket, array $expectedCodes, string $step): string
    {
        $full = '';
        $code = 0;
        while (!feof($socket)) {
            $line = @fgets($socket, 2048);
            if ($line === false) {
                $meta = stream_get_meta_data($socket);
                if (!empty($meta['timed_out'])) {
                    throw new \RuntimeException('SMTP zaman aşımı (' . $step . ').');
                }
                break;
            }
            $full .= $line;
            if (preg_match('/^(\d{3})([ \-])/', $line, $matches) === 1) {
                $code = (int) $matches[1];
                if ($matches[2] === ' ') {
                    break;
                }
            } else {
                break;
            }
        }

        if (!in_array($code, $expectedCodes, true)) {
            $summary = trim(str_replace(["\r", "\n"], ' ', $full));
            throw new \RuntimeException(
                'SMTP hatası (' . $step . ', kod ' . $code . '): ' . ($summary !== '' ? mb_substr($summary, 0, 220) : 'Yanıt yok')
            );
        }

        return $full;
    }

    private function encodeHeader(string $value): string
    {
        if ($value === '' || preg_match('/^[\x20-\x7E]+$/', $value) === 1) {
            return $value;
        }
        return '=?UTF-8?B?' . base64_encode($value) . '?=';
    }

    private function localHostname(): string
    {
        $candidate = (string) ($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost');
        $candidate = preg_replace('/[^A-Za-z0-9.\-]/', '', explode(':', $candidate)[0] ?? 'localhost') ?: 'localhost';
        return $candidate;
    }
}
