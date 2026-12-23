<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Integrations;

use Warext\MinecraftWeb\Repositories\DiscordAccountRepository;
use Warext\MinecraftWeb\Session\SessionManager;

final class DiscordAccountLinkService
{
    private const STATE_KEY = '_discord_account_link_state';

    public function __construct(
        private readonly DiscordAccountRepository $accounts,
        private readonly SessionManager $session,
        private readonly string $clientId,
        private readonly string $clientSecret,
        private readonly string $redirectUri,
        private readonly ?SocialLoginService $socialLogin = null
    ) {
    }

    public function configured(): bool
    {
        $credentials = $this->credentials();
        return trim($credentials['client_id']) !== ''
            && trim($credentials['client_secret']) !== ''
            && filter_var($this->redirectUri, FILTER_VALIDATE_URL) !== false
            && str_starts_with(strtolower($this->redirectUri), 'https://');
    }

    public function callbackUri(): string
    {
        return $this->redirectUri;
    }

    public function authorizationUrl(int $userId): string
    {
        if ($userId < 1 || !$this->configured()) {
            throw new \RuntimeException('Discord bağlantısı henüz yapılandırılmadı.');
        }
        $state = bin2hex(random_bytes(32));
        $this->session->put(self::STATE_KEY, [
            'value' => $state,
            'user_id' => $userId,
            'created_at' => time(),
        ]);

        $credentials = $this->credentials();
        return 'https://discord.com/oauth2/authorize?' . http_build_query([
            'client_id' => $credentials['client_id'],
            'redirect_uri' => $this->redirectUri,
            'response_type' => 'code',
            'scope' => 'identify',
            'state' => $state,
            'prompt' => 'consent',
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /** @return array{discord_user_id:string,discord_username:string} */
    public function complete(int $userId, string $state, string $code): array
    {
        $saved = $this->session->get(self::STATE_KEY);
        $this->session->forget(self::STATE_KEY);
        if (
            !$this->configured()
            || $userId < 1
            || !is_array($saved)
            || (int) ($saved['user_id'] ?? 0) !== $userId
            || !is_string($saved['value'] ?? null)
            || preg_match('/^[a-f0-9]{64}$/', $state) !== 1
            || !hash_equals((string) $saved['value'], $state)
            || time() - (int) ($saved['created_at'] ?? 0) > 600
            || trim($code) === ''
            || strlen($code) > 4096
        ) {
            throw new \InvalidArgumentException('Discord bağlantı isteği geçersiz veya zaman aşımına uğradı. Tekrar dene.');
        }

        $credentials = $this->credentials();
        $token = $this->requestJson('https://discord.com/api/oauth2/token', [
            'client_id' => $credentials['client_id'],
            'client_secret' => $credentials['client_secret'],
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $this->redirectUri,
        ], true);
        $accessToken = $token['access_token'] ?? null;
        if (!is_string($accessToken) || $accessToken === '') {
            throw new \RuntimeException('Discord kimlik doğrulaması tamamlanamadı.');
        }

        $identity = $this->requestJson('https://discord.com/api/users/@me', [], false, $accessToken);
        $discordId = $identity['id'] ?? null;
        $username = $identity['global_name'] ?? $identity['username'] ?? null;
        if (
            !is_string($discordId)
            || preg_match('/^[0-9]{17,20}$/', $discordId) !== 1
            || !is_string($username)
            || trim($username) === ''
        ) {
            throw new \RuntimeException('Discord hesabından geçerli kimlik bilgisi alınamadı.');
        }

        $this->accounts->link($userId, $discordId, mb_substr(trim($username), 0, 100));
        return ['discord_user_id' => $discordId, 'discord_username' => mb_substr(trim($username), 0, 100)];
    }

    /** @return array{discord_user_id:string,discord_username:string,linked_at:string}|null */
    public function forUser(int $userId): ?array
    {
        return $this->accounts->forUser($userId);
    }

    public function unlink(int $userId): void
    {
        $this->accounts->unlink($userId);
    }

    /** @return array{client_id:string,client_secret:string} */
    private function credentials(): array
    {
        return $this->socialLogin?->providerCredentials('discord')
            ?? ['client_id' => $this->clientId, 'client_secret' => $this->clientSecret];
    }

    /** @param array<string,string> $payload @return array<string,mixed> */
    private function requestJson(string $url, array $payload, bool $post, ?string $bearer = null): array
    {
        $handle = curl_init($url);
        if ($handle === false) {
            throw new \RuntimeException('Discord bağlantısı başlatılamadı.');
        }
        $headers = ['Accept: application/json'];
        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => $headers,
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
        if (!is_string($body) || $status < 200 || $status >= 300) {
            throw new \RuntimeException('Discord servisine ulaşılamadı veya kimlik doğrulaması reddedildi.');
        }
        try {
            $decoded = json_decode($body, true, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new \RuntimeException('Discord yanıtı okunamadı.', 0, $exception);
        }
        if (!is_array($decoded)) {
            throw new \RuntimeException('Discord yanıtı beklenen biçimde değil.');
        }
        return $decoded;
    }
}
