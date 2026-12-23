<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Integrations;

use Warext\MinecraftWeb\Repositories\SettingsRepository;
use Warext\MinecraftWeb\Security\AppKeyCipher;

final class CloudflareTurnstileService
{
    private const SECRET_KEY = 'turnstile.secret_key';
    private const SITE_KEY = 'turnstile.site_key';
    private const ENABLED_KEY = 'turnstile.enabled';
    private const CIPHER_CONTEXT = 'cloudflare_turnstile.secret_key';

    public function __construct(
        private readonly SettingsRepository $settings,
        private readonly AppKeyCipher $cipher
    ) {
    }

    public function enabled(): bool
    {
        return $this->settings->bool('security', self::ENABLED_KEY);
    }

    /** @return array{site_key:string,secret_configured:bool,enabled:bool} */
    public function configurationView(): array
    {
        return [
            'site_key' => $this->siteKey(),
            'secret_configured' => $this->secretKey() !== '',
            'enabled' => $this->enabled(),
        ];
    }

    /** @return array{site_key:string}|array{} */
    public function publicWidgetConfig(): array
    {
        return $this->enabled() && $this->siteKey() !== '' && $this->secretKey() !== ''
            ? ['site_key' => $this->siteKey()]
            : [];
    }

    public function saveConfiguration(string $siteKey, string $secretKey, bool $enabled): void
    {
        $siteKey = trim($siteKey);
        $secretKey = trim($secretKey);
        if ($siteKey !== '' && (strlen($siteKey) > 255 || preg_match('/^[A-Za-z0-9_-]+$/', $siteKey) !== 1)) {
            throw new \InvalidArgumentException('Cloudflare Turnstile site key geçersiz.');
        }
        if (strlen($secretKey) > 2048) {
            throw new \InvalidArgumentException('Cloudflare Turnstile secret key çok uzun.');
        }
        if ($enabled && ($siteKey === '' || ($secretKey === '' && !$this->configurationView()['secret_configured']))) {
            throw new \InvalidArgumentException('Turnstile’ı açmak için site key ve secret key gerekir.');
        }

        $this->settings->set('security', self::SITE_KEY, $siteKey);
        $this->settings->set('security', self::ENABLED_KEY, $enabled ? '1' : '0');
        if ($secretKey !== '') {
            $this->settings->set('security', self::SECRET_KEY, $this->cipher->encrypt($secretKey, self::CIPHER_CONTEXT));
        }
    }

    public function verify(string $token, string $remoteIp): bool
    {
        if (!$this->enabled()) {
            return true;
        }
        if ($this->siteKey() === '' || $this->secretKey() === '') {
            return false;
        }
        $token = trim($token);
        if ($token === '' || strlen($token) > 2048 || !function_exists('curl_init')) {
            return false;
        }

        $handle = curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');
        if ($handle === false) {
            return false;
        }
        curl_setopt_array($handle, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'secret' => $this->secretKey(),
                'response' => $token,
                'remoteip' => filter_var($remoteIp, FILTER_VALIDATE_IP) ? $remoteIp : '',
            ], '', '&', PHP_QUERY_RFC3986),
            CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        try {
            $body = curl_exec($handle);
            if (!is_string($body) || curl_getinfo($handle, CURLINFO_RESPONSE_CODE) !== 200) {
                return false;
            }
            $payload = json_decode($body, true, 8, JSON_THROW_ON_ERROR);
            return is_array($payload) && ($payload['success'] ?? false) === true;
        } catch (\Throwable) {
            return false;
        } finally {
        }
    }

    private function siteKey(): string
    {
        return $this->settings->get('security', self::SITE_KEY, '') ?? '';
    }

    private function secretKey(): string
    {
        $encrypted = $this->settings->get('security', self::SECRET_KEY);
        if (!is_string($encrypted) || $encrypted === '') {
            return '';
        }
        try {
            return $this->cipher->decrypt($encrypted, self::CIPHER_CONTEXT);
        } catch (\Throwable) {
            return '';
        }
    }
}
