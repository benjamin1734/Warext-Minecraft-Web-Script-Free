<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Mail;

use Warext\MinecraftWeb\Repositories\SettingsRepository;
use Warext\MinecraftWeb\Security\AppKeyCipher;

final class MailSettingsService
{
    private const GROUP = 'mail';
    private const CIPHER_CONTEXT = 'mail.smtp_password';

    public function __construct(
        private readonly SettingsRepository $settings,
        private readonly AppKeyCipher $cipher,
        private readonly ?SmtpClient $client = null
    ) {
    }

    public function isSmtpEnabled(): bool
    {
        return $this->settings->bool(self::GROUP, 'smtp_enabled');
    }

    /**
     * @return array{
     *   enabled:bool,
     *   host:string,
     *   port:int,
     *   encryption:string,
     *   username:string,
     *   password_configured:bool,
     *   from_email:string,
     *   from_name:string,
     *   verify_peer:bool
     * }
     */
    public function configurationView(): array
    {
        $encryption = strtolower((string) ($this->settings->get(self::GROUP, 'smtp_encryption', 'tls') ?? 'tls'));
        if (!in_array($encryption, ['tls', 'ssl', 'none'], true)) {
            $encryption = 'tls';
        }
        $port = $this->settings->int(self::GROUP, 'smtp_port', 587);
        if ($port < 1 || $port > 65535) {
            $port = 587;
        }
        $verifyPeerRaw = $this->settings->get(self::GROUP, 'verify_peer', '1');

        return [
            'enabled' => $this->isSmtpEnabled(),
            'host' => (string) ($this->settings->get(self::GROUP, 'smtp_host', '') ?? ''),
            'port' => $port,
            'encryption' => $encryption,
            'username' => (string) ($this->settings->get(self::GROUP, 'smtp_username', '') ?? ''),
            'password_configured' => $this->decryptPassword() !== '',
            'from_email' => (string) ($this->settings->get(self::GROUP, 'from_email', '') ?? ''),
            'from_name' => (string) ($this->settings->get(self::GROUP, 'from_name', 'Warext') ?? 'Warext'),
            'verify_peer' => $verifyPeerRaw !== '0',
        ];
    }

    /**
     * @return array{
     *   enabled:bool,
     *   host:string,
     *   port:int,
     *   encryption:string,
     *   username:string,
     *   password:string,
     *   from_email:string,
     *   from_name:string,
     *   verify_peer:bool
     * }
     */
    public function runtimeConfig(): array
    {
        $view = $this->configurationView();
        $fromEmail = $view['from_email'] !== '' ? $view['from_email'] : $view['username'];

        return [
            'enabled' => $view['enabled'],
            'host' => $view['host'],
            'port' => $view['port'],
            'encryption' => $view['encryption'],
            'username' => $view['username'],
            'password' => $this->decryptPassword(),
            'from_email' => $fromEmail,
            'from_name' => $view['from_name'] !== '' ? $view['from_name'] : 'Warext',
            'verify_peer' => $view['verify_peer'],
        ];
    }

    public function saveConfiguration(
        bool $enabled,
        string $host,
        int $port,
        string $encryption,
        string $username,
        string $password,
        string $fromEmail,
        string $fromName,
        bool $verifyPeer
    ): void {
        $host = trim($host);
        $encryption = strtolower(trim($encryption));
        $username = trim($username);
        $fromEmail = trim($fromEmail);
        $fromName = str_replace(["\r", "\n"], '', trim($fromName));

        if ($host !== '' && (strlen($host) > 255 || preg_match('/[\r\n\s]/', $host) === 1)) {
            throw new \InvalidArgumentException('SMTP sunucu adresi geçersiz.');
        }
        if ($port < 1 || $port > 65535) {
            throw new \InvalidArgumentException('SMTP port numarası 1 ile 65535 arasında olmalıdır.');
        }
        if (!in_array($encryption, ['tls', 'ssl', 'none'], true)) {
            throw new \InvalidArgumentException('SMTP şifreleme türü tls, ssl veya none olmalıdır.');
        }
        if (strlen($username) > 255) {
            throw new \InvalidArgumentException('SMTP kullanıcı adı çok uzun.');
        }
        if (strlen($password) > 2048) {
            throw new \InvalidArgumentException('SMTP parolası çok uzun.');
        }
        if ($fromEmail !== '' && !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Gönderen e-posta adresi geçersiz.');
        }
        if (strlen($fromName) > 120) {
            throw new \InvalidArgumentException('Gönderen adı en fazla 120 karakter olabilir.');
        }

        $effectiveFrom = $fromEmail !== '' ? $fromEmail : $username;
        if ($enabled) {
            if ($host === '') {
                throw new \InvalidArgumentException('SMTP açmak için sunucu adresini girmelisiniz.');
            }
            if (!filter_var($effectiveFrom, FILTER_VALIDATE_EMAIL)) {
                throw new \InvalidArgumentException('SMTP açmak için geçerli bir Gönderen E-posta adresi girmelisiniz.');
            }
        }

        $this->settings->set(self::GROUP, 'smtp_enabled', $enabled ? '1' : '0');
        $this->settings->set(self::GROUP, 'smtp_host', $host);
        $this->settings->set(self::GROUP, 'smtp_port', (string) $port);
        $this->settings->set(self::GROUP, 'smtp_encryption', $encryption);
        $this->settings->set(self::GROUP, 'smtp_username', $username);
        $this->settings->set(self::GROUP, 'from_email', $fromEmail);
        $this->settings->set(self::GROUP, 'from_name', $fromName !== '' ? $fromName : 'Warext');
        $this->settings->set(self::GROUP, 'verify_peer', $verifyPeer ? '1' : '0');

        if ($password !== '') {
            $this->settings->set(self::GROUP, 'smtp_password', $this->cipher->encrypt($password, self::CIPHER_CONTEXT));
        }
    }

    public function sendTestEmail(string $recipient): void
    {
        $recipient = trim($recipient);
        if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Test için geçerli bir alıcı e-posta adresi girin.');
        }

        $config = $this->runtimeConfig();
        if ($config['enabled']) {
            ($this->client ?? new SmtpClient())->send(
                $config,
                $recipient,
                'Warext SMTP Test E-postası',
                "Merhaba,\n\nBu mesaj Warext Yönetim Paneli üzerinden SMTP bağlantısını doğrulamak için gönderildi.\nTarih (UTC): " . gmdate('Y-m-d H:i:s')
            );
            return;
        }

        if (!\function_exists('mail')) {
            throw new \RuntimeException('SMTP kapalı ve bu sunucuda PHP mail() fonksiyonu devre dışı. Lütfen yukarıdan SMTP ayarlarını açıp kaydedin.');
        }

        $sent = @\mail(
            $recipient,
            'Warext PHP Mail Test',
            "Bu mesaj PHP mail() testi için gönderildi.",
            ['Content-Type' => 'text/plain; charset=UTF-8']
        );
        if (!$sent) {
            throw new \RuntimeException('PHP mail() çağrısı başarısız döndü. Lütfen SMTP kullanmayı deneyin.');
        }
    }

    private function decryptPassword(): string
    {
        $stored = $this->settings->get(self::GROUP, 'smtp_password');
        if (!is_string($stored) || trim($stored) === '') {
            return '';
        }
        return $this->cipher->decrypt($stored, self::CIPHER_CONTEXT);
    }
}
