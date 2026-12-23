<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Integrations;

use Warext\MinecraftWeb\Session\SessionManager;
use Warext\MinecraftWeb\Repositories\SettingsRepository;
use Warext\MinecraftWeb\Security\AppKeyCipher;

final class SocialLoginService
{
    private const SESSION_PREFIX = '_social_login_';

    /** @param array<string,array{client_id:string,client_secret:string,redirect_uri:string}> $providers */
    public function __construct(
        private readonly SessionManager $session,
        private readonly array $providers,
        private readonly ?SettingsRepository $settings = null,
        private readonly ?AppKeyCipher $cipher = null,
    ) {
    }

    /** @return list<string> */
    public function configuredProviders(): array
    {
        $configured = [];
        foreach (['discord', 'google', 'github'] as $provider) {
            if ($this->isConfigured($provider)) {
                $configured[] = $provider;
            }
        }
        return $configured;
    }

    public function callbackUri(string $provider): string
    {
        return $this->config($provider)['redirect_uri'];
    }

    /** @return array{client_id:string,client_secret:string} */
    public function providerCredentials(string $provider): array
    {
        $config = $this->config($provider);
        return ['client_id' => $config['client_id'], 'client_secret' => $config['client_secret']];
    }

    public function authorizationUrl(string $provider, ?int $linkUserId = null): string
    {
        $config = $this->config($provider);
        if (!$this->isConfigured($provider)) {
            throw new \RuntimeException('Bu sosyal giriş sağlayıcısı yapılandırılmamış.');
        }

        $state = bin2hex(random_bytes(32));
        $verifier = rtrim(strtr(base64_encode(random_bytes(48)), '+/', '-_'), '=');
        $this->session->put(self::SESSION_PREFIX . $provider, [
            'state' => $state,
            'verifier' => $verifier,
            'created_at' => time(),
            'link_user_id' => $linkUserId,
        ]);

        $common = [
            'client_id' => $config['client_id'],
            'redirect_uri' => $config['redirect_uri'],
            'response_type' => 'code',
            'scope' => match ($provider) {
                'discord' => 'identify email',
                'github' => 'read:user user:email',
                default => 'openid email profile',
            },
            'state' => $state,
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
        ];

        if ($provider === 'google') {
            $common['prompt'] = 'select_account';
            return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($common, '', '&', PHP_QUERY_RFC3986);
        }
        if ($provider === 'discord') {
            $common['prompt'] = 'consent';
            return 'https://discord.com/oauth2/authorize?' . http_build_query($common, '', '&', PHP_QUERY_RFC3986);
        }
        return 'https://github.com/login/oauth/authorize?' . http_build_query($common, '', '&', PHP_QUERY_RFC3986);
    }

    /** @return array{email:string,subject:string,display_name:string,link_user_id:?int} */
    public function complete(string $provider, string $state, string $code): array
    {
        $config = $this->config($provider);
        $key = self::SESSION_PREFIX . $provider;
        $saved = $this->session->get($key);
        $this->session->forget($key);

        if (
            !$this->isConfigured($provider)
            || !is_array($saved)
            || !is_string($saved['state'] ?? null)
            || !is_string($saved['verifier'] ?? null)
            || preg_match('/^[a-f0-9]{64}$/', $state) !== 1
            || !hash_equals($saved['state'], $state)
            || time() - (int) ($saved['created_at'] ?? 0) > 600
            || trim($code) === ''
            || strlen($code) > 4096
        ) {
            throw new \InvalidArgumentException('Sosyal giriş isteği geçersiz veya zaman aşımına uğradı. Tekrar dene.');
        }

        $tokenUrl = match ($provider) {
            'google' => 'https://oauth2.googleapis.com/token',
            'discord' => 'https://discord.com/api/oauth2/token',
            'github' => 'https://github.com/login/oauth/access_token',
        };
        $token = $this->requestJson(
            $tokenUrl,
            [
                'client_id' => $config['client_id'],
                'client_secret' => $config['client_secret'],
                'grant_type' => 'authorization_code',
                'code' => $code,
                'redirect_uri' => $config['redirect_uri'],
                'code_verifier' => $saved['verifier'],
            ],
            true
        );
        $accessToken = $token['access_token'] ?? null;
        if (!is_string($accessToken) || $accessToken === '' || strlen($accessToken) > 8192) {
            throw new \RuntimeException('Sosyal giriş sağlayıcısından erişim anahtarı alınamadı.');
        }

        $identity = $this->requestJson(
            match ($provider) {
                'google' => 'https://openidconnect.googleapis.com/v1/userinfo',
                'discord' => 'https://discord.com/api/users/@me',
                'github' => 'https://api.github.com/user',
            },
            [], false, $accessToken
        );
        if ($provider === 'github') {
            $emails = $this->requestJson('https://api.github.com/user/emails', [], false, $accessToken);
            $verifiedEmail = null;
            foreach ($emails as $emailRow) {
                if (is_array($emailRow) && ($emailRow['verified'] ?? false) === true && ($emailRow['primary'] ?? false) === true) {
                    $verifiedEmail = $emailRow['email'] ?? null;
                    break;
                }
            }
            $email = $verifiedEmail;
            $verified = is_string($email);
            $subject = isset($identity['id']) && is_int($identity['id']) ? (string) $identity['id'] : null;
        } else {
            $email = $identity['email'] ?? null;
            $verified = $provider === 'google'
                ? ($identity['email_verified'] ?? false) === true || ($identity['email_verified'] ?? null) === 'true'
                : ($identity['verified'] ?? false) === true;
            $subject = $provider === 'google' ? ($identity['sub'] ?? null) : ($identity['id'] ?? null);
        }

        if (
            !$verified
            || !is_string($email)
            || filter_var($email, FILTER_VALIDATE_EMAIL) === false
            || !is_string($subject)
            || trim($subject) === ''
            || strlen($subject) > 128
        ) {
            throw new \RuntimeException('Sağlayıcı doğrulanmış e-posta adresi vermedi. E-posta ve parola ile giriş yap.');
        }

        $displayName = match ($provider) {
            'google' => $identity['name'] ?? '',
            'discord' => $identity['global_name'] ?? $identity['username'] ?? '',
            'github' => $identity['name'] ?? $identity['login'] ?? '',
        };
        return [
            'email' => mb_strtolower(trim($email)),
            'subject' => $subject,
            'display_name' => is_string($displayName) ? mb_substr(trim($displayName), 0, 100) : '',
            'link_user_id' => is_int($saved['link_user_id'] ?? null) && $saved['link_user_id'] > 0
                ? $saved['link_user_id']
                : null,
        ];
    }

    public function forgetState(string $provider): void
    {
        $this->session->forget(self::SESSION_PREFIX . $provider);
    }

    /** @return array{client_id:string,redirect_uri:string,secret_configured:bool,enabled:bool} */
    public function configurationView(string $provider): array
    {
        $config = $this->config($provider);
        return [
            'client_id' => $config['client_id'],
            'redirect_uri' => $config['redirect_uri'],
            'secret_configured' => $config['client_secret'] !== '',
            'enabled' => $this->settings?->get('auth', $provider . '.enabled') === null
                ? $config['client_id'] !== '' && $config['client_secret'] !== ''
                : $this->settings->bool('auth', $provider . '.enabled'),
        ];
    }

    public function saveConfiguration(string $provider, string $clientId, string $clientSecret, string $redirectUri, bool $enabled): void
    {
        if ($this->settings === null || $this->cipher === null || !in_array($provider, ['discord', 'google', 'github'], true)) {
            throw new \RuntimeException('Sosyal giriş ayar deposu kullanılamıyor.');
        }
        $clientId = trim($clientId);
        $clientSecret = trim($clientSecret);
        $redirectUri = trim($redirectUri);
        if (strlen($clientId) > 255 || ($clientId !== '' && preg_match('/^[A-Za-z0-9._-]+$/', $clientId) !== 1)) {
            throw new \InvalidArgumentException('OAuth istemci kimliği geçersiz.');
        }
        if (strlen($clientSecret) > 2048) {
            throw new \InvalidArgumentException('OAuth istemci sırrı çok uzun.');
        }
        if ($redirectUri !== '' && !$this->isAllowedRedirectUri($redirectUri)) {
            throw new \InvalidArgumentException('OAuth callback adresi HTTPS olmalı; yalnız yerel testte HTTP kullanılabilir.');
        }
        if ($enabled && ($clientId === '' || ($clientSecret === '' && !$this->configurationView($provider)['secret_configured']) || $redirectUri === '')) {
            throw new \InvalidArgumentException('Sağlayıcıyı etkinleştirmek için istemci kimliği, istemci sırrı ve callback adresi gerekir.');
        }
        $this->settings->set('auth', $provider . '.client_id', $clientId);
        $this->settings->set('auth', $provider . '.redirect_uri', $redirectUri);
        $this->settings->set('auth', $provider . '.enabled', $enabled ? '1' : '0');
        if ($clientSecret !== '') {
            $this->settings->set('auth', $provider . '.client_secret', $this->cipher->encrypt($clientSecret, 'social_login.' . $provider . '.client_secret'));
        }
    }

    private function isConfigured(string $provider): bool
    {
        if (!in_array($provider, ['discord', 'google', 'github'], true)) {
            return false;
        }
        $config = $this->config($provider);
        $enabled = $this->settings?->get('auth', $provider . '.enabled');
        return trim($config['client_id']) !== ''
            && trim($config['client_secret']) !== ''
            && ($enabled === null || $enabled === '1')
            && $this->isAllowedRedirectUri($config['redirect_uri']);
    }

    private function isAllowedRedirectUri(string $uri): bool
    {
        if (filter_var($uri, FILTER_VALIDATE_URL) === false) {
            return false;
        }
        $parts = parse_url($uri);
        if (!is_array($parts)) {
            return false;
        }
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        if ($scheme === 'https') {
            return $host !== '';
        }
        return $scheme === 'http'
            && in_array($host, ['localhost', '127.0.0.1', '::1'], true);
    }

    /** @return array{client_id:string,client_secret:string,redirect_uri:string} */
    private function config(string $provider): array
    {
        if (!in_array($provider, ['discord', 'google', 'github'], true)) {
            throw new \InvalidArgumentException('Desteklenmeyen sosyal giriş sağlayıcısı.');
        }
        $config = $this->providers[$provider] ?? [];
        $clientId = is_string($config['client_id'] ?? null) ? $config['client_id'] : '';
        $clientSecret = is_string($config['client_secret'] ?? null) ? $config['client_secret'] : '';
        $redirectUri = is_string($config['redirect_uri'] ?? null) ? $config['redirect_uri'] : '';
        if ($this->settings !== null) {
            $clientId = $this->settings->get('auth', $provider . '.client_id', $clientId) ?? $clientId;
            $redirectUri = $this->settings->get('auth', $provider . '.redirect_uri', $redirectUri) ?? $redirectUri;
            $encrypted = $this->settings->get('auth', $provider . '.client_secret');
            if (is_string($encrypted) && $encrypted !== '' && $this->cipher !== null) {
                try {
                    $clientSecret = $this->cipher->decrypt($encrypted, 'social_login.' . $provider . '.client_secret');
                } catch (\Throwable) {
                    $clientSecret = '';
                }
            }
        }
        return [
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'redirect_uri' => $redirectUri,
        ];
    }

    /** @param array<string,string> $payload @return array<string,mixed> */
    private function requestJson(string $url, array $payload, bool $post, ?string $bearer = null): array
    {
        $handle = curl_init($url);
        if ($handle === false) {
            throw new \RuntimeException('Sosyal giriş bağlantısı başlatılamadı.');
        }
        $headers = ['Accept: application/json'];
        if (str_starts_with($url, 'https://api.github.com/')) {
            $headers[] = 'User-Agent: Warext-Minecraft-Web-Script';
            $headers[] = 'X-GitHub-Api-Version: 2022-11-28';
        }
        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
        ];
        if ($post) {
            $options[CURLOPT_POST] = true;
            $options[CURLOPT_POSTFIELDS] = http_build_query($payload, '', '&', PHP_QUERY_RFC3986);
            $options[CURLOPT_HTTPHEADER][] = 'Content-Type: application/x-www-form-urlencoded';
        } elseif ($bearer !== null) {
            $options[CURLOPT_HTTPHEADER][] = 'Authorization: Bearer ' . $bearer;
        }
        curl_setopt_array($handle, $options);
        $body = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        if (!is_string($body) || strlen($body) > 65536 || $status < 200 || $status >= 300) {
            throw new \RuntimeException('Sosyal giriş sağlayıcısı isteği reddetti veya yanıt vermedi.');
        }
        try {
            $decoded = json_decode($body, true, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new \RuntimeException('Sosyal giriş sağlayıcısının yanıtı okunamadı.', 0, $exception);
        }
        if (!is_array($decoded)) {
            throw new \RuntimeException('Sosyal giriş sağlayıcısının yanıtı beklenen biçimde değil.');
        }
        return $decoded;
    }
}
