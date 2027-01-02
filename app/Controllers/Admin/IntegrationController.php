<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Controllers\Admin;

use Warext\MinecraftWeb\Auth\AuthService;
use Warext\MinecraftWeb\Http\HttpException;
use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;
use Warext\MinecraftWeb\Repositories\NotificationRepository;
use Warext\MinecraftWeb\Services\Api\ApiTokenService;
use Warext\MinecraftWeb\Security\Csrf;
use Warext\MinecraftWeb\Services\AuditService;
use Warext\MinecraftWeb\Services\Notifications\IntegrationService;
use Warext\MinecraftWeb\Services\Notifications\NotificationDeliveryService;
use Warext\MinecraftWeb\Services\Integrations\DiscordRoleSyncService;
use Warext\MinecraftWeb\Services\Integrations\SocialLoginService;
use Warext\MinecraftWeb\Services\Integrations\CloudflareTurnstileService;
use Warext\MinecraftWeb\Services\Mail\MailSettingsService;
use Warext\MinecraftWeb\View\ViewRenderer;

final class IntegrationController
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly NotificationRepository $notifications,
        private readonly IntegrationService $integrations,
        private readonly DiscordRoleSyncService $discordRoleSync,
        private readonly ApiTokenService $apiTokens,
        private readonly NotificationDeliveryService $deliveries,
        private readonly AuditService $audit,
        private readonly ViewRenderer $views,
        private readonly Csrf $csrf,
        private readonly ?SocialLoginService $socialLogin = null,
        private readonly ?CloudflareTurnstileService $turnstile = null,
        private readonly ?MailSettingsService $mailSettings = null
    ) {
    }

    /** @param array<string,string> $params */
    public function security(Request $request, array $params = []): Response
    {
        $this->actorId();
        return $this->renderSecurity();
    }

    public function index(Request $request, array $params = []): Response
    {
        $this->actorId();
        return $this->render(
            null,
            null,
            200,
            (string) $request->query('edit_type', ''),
            (string) $request->query('edit_id', '')
        );
    }

    /** @param array<string,string> $params */
    public function saveWebhook(Request $request, array $params = []): Response
    {
        $actorId = $this->actorId();
        try {
            $events = preg_split(
                '/[\s,]+/',
                trim((string) $request->body('events', '*')),
                -1,
                PREG_SPLIT_NO_EMPTY
            );
            $id = $this->integrations->saveWebhook(
                $actorId,
                $this->optionalId($request->body('id')),
                (string) $request->body('name', ''),
                (string) $request->body('kind', 'webhook'),
                (string) $request->body('url', ''),
                is_array($events) ? $events : ['*'],
                $this->bool($request->body('is_active')),
                (int) $request->body('timeout_seconds', 10),
                (int) $request->body('max_attempts', 5),
                $this->nullable($request->body('secret'))
            );
            $this->audit->record(
                $actorId,
                'integration.webhook.save',
                'webhook',
                (string) $id,
                $request->ip(),
                $request->userAgent()
            );
            return $this->render(null, 'Webhook kaydedildi.');
        } catch (\Throwable $exception) {
            return $this->render($exception->getMessage(), null, 422);
        }
    }

    /** @param array<string,string> $params */
    public function saveTemplate(Request $request, array $params = []): Response
    {
        $actorId = $this->actorId();
        try {
            $id = $this->integrations->saveTemplate(
                $actorId,
                $this->optionalId($request->body('id')),
                (string) $request->body('event_type', ''),
                (string) $request->body('channel', ''),
                $this->nullable($request->body('subject')),
                (string) $request->body('body_text', ''),
                $this->bool($request->body('is_active'))
            );
            $this->audit->record(
                $actorId,
                'integration.template.save',
                'notification_template',
                (string) $id,
                $request->ip(),
                $request->userAgent()
            );
            return $this->render(null, 'Bildirim şablonu kaydedildi.');
        } catch (\Throwable $exception) {
            return $this->render($exception->getMessage(), null, 422);
        }
    }

    /** @param array<string,string> $params */
    public function saveDiscordRoleMappings(Request $request, array $params = []): Response
    {
        $actorId = $this->actorId();
        try {
            $raw = $request->body('mappings', []);
            if (!is_array($raw)) {
                throw new \InvalidArgumentException('Discord rol eşlemeleri geçersiz biçimde gönderildi.');
            }
            $this->discordRoleSync->saveMappings($actorId, $raw);
            $this->audit->record(
                $actorId,
                'integration.discord_role_mappings.save',
                'discord_role_mapping',
                null,
                $request->ip(),
                $request->userAgent()
            );
            return $this->render(null, 'Discord rol eşlemeleri kaydedildi.');
        } catch (\Throwable $exception) {
            return $this->render($exception->getMessage(), null, 422);
        }
    }

    /** @param array<string,string> $params */
    public function saveDiscordBotConfiguration(Request $request, array $params = []): Response
    {
        $actorId = $this->actorId();
        try {
            $guildId = $request->body('guild_id', '');
            $botToken = $request->body('bot_token', '');
            if (!is_scalar($guildId) || !is_scalar($botToken)) {
                throw new \InvalidArgumentException('Discord bot ayarları geçersiz biçimde gönderildi.');
            }
            $this->discordRoleSync->saveConfiguration(
                $actorId,
                (string) $guildId,
                (string) $botToken
            );
            $this->audit->record(
                $actorId,
                'integration.discord_bot.configure',
                'discord_role_sync',
                null,
                $request->ip(),
                $request->userAgent(),
                null,
                ['guild_id' => (string) $guildId, 'token_updated' => trim((string) $botToken) !== '']
            );
            return $this->render(null, 'Discord bot ayarları kaydedildi.');
        } catch (\Throwable $exception) {
            return $this->render($exception->getMessage(), null, 422);
        }
    }

    /** @param array<string,string> $params */
    public function saveSocialLoginConfiguration(Request $request, array $params = []): Response
    {
        $actorId = $this->actorId();
        try {
            if ($this->socialLogin === null) {
                throw new \RuntimeException('Sosyal giriş ayarları kullanılamıyor.');
            }
            $provider = (string) $request->body('provider', '');
            $clientId = $request->body('client_id', '');
            $clientSecret = $request->body('client_secret', '');
            $redirectUri = $request->body('redirect_uri', '');
            if (!is_scalar($clientId) || !is_scalar($clientSecret) || !is_scalar($redirectUri)) {
                throw new \InvalidArgumentException('OAuth form değerleri geçersiz.');
            }
            $enabled = (string) $request->body('enabled', '0') === '1';
            $this->socialLogin->saveConfiguration($provider, (string) $clientId, (string) $clientSecret, (string) $redirectUri, $enabled);
            $this->audit->record(
                $actorId,
                'integration.social_login.configure',
                'oauth_provider',
                $provider,
                $request->ip(),
                $request->userAgent(),
                null,
                ['enabled' => $enabled, 'secret_updated' => trim((string) $clientSecret) !== '']
            );
            return $this->render(null, 'Sosyal giriş sağlayıcısı ayarları kaydedildi.');
        } catch (\Throwable $exception) {
            return $this->render($exception->getMessage(), null, 422);
        }
    }

    /** @param array<string,string> $params */
    public function saveTurnstileConfiguration(Request $request, array $params = []): Response
    {
        $actorId = $this->actorId();
        try {
            if ($this->turnstile === null) {
                throw new \RuntimeException('Cloudflare Turnstile ayarları kullanılamıyor.');
            }
            $siteKey = $request->body('site_key', '');
            $secretKey = $request->body('secret_key', '');
            if (!is_scalar($siteKey) || !is_scalar($secretKey)) {
                throw new \InvalidArgumentException('Turnstile form değerleri geçersiz.');
            }
            $enabled = (string) $request->body('enabled', '0') === '1';
            $this->turnstile->saveConfiguration((string) $siteKey, (string) $secretKey, $enabled);
            $this->audit->record(
                $actorId,
                'integration.cloudflare_turnstile.configure',
                'captcha_provider',
                'cloudflare_turnstile',
                $request->ip(),
                $request->userAgent(),
                null,
                ['enabled' => $enabled, 'secret_updated' => trim((string) $secretKey) !== '']
            );
            return $this->renderSecurity(null, 'Cloudflare Turnstile ayarları kaydedildi.');
        } catch (\Throwable $exception) {
            return $this->renderSecurity($exception->getMessage(), null, 422);
        }
    }

    /** @param array<string,string> $params */
    public function saveSmtpConfiguration(Request $request, array $params = []): Response
    {
        $actorId = $this->actorId();
        try {
            if ($this->mailSettings === null) {
                throw new \RuntimeException('SMTP ayarları şu anda kullanılamıyor.');
            }
            $host = $request->body('host', '');
            $portRaw = $request->body('port', '587');
            $encryption = $request->body('encryption', 'tls');
            $username = $request->body('username', '');
            $password = $request->body('password', '');
            $fromEmail = $request->body('from_email', '');
            $fromName = $request->body('from_name', 'Warext');
            if (!is_scalar($host) || !is_scalar($portRaw) || !is_scalar($encryption) || !is_scalar($username) || !is_scalar($password) || !is_scalar($fromEmail) || !is_scalar($fromName)) {
                throw new \InvalidArgumentException('SMTP form değerleri geçersiz.');
            }
            $enabled = (string) $request->body('enabled', '0') === '1';
            $verifyPeer = (string) $request->body('verify_peer', '1') !== '0';
            $this->mailSettings->saveConfiguration(
                $enabled,
                (string) $host,
                (int) $portRaw,
                (string) $encryption,
                (string) $username,
                (string) $password,
                (string) $fromEmail,
                (string) $fromName,
                $verifyPeer
            );
            $this->audit->record(
                $actorId,
                'integration.smtp.configure',
                'mail',
                'smtp',
                $request->ip(),
                $request->userAgent(),
                null,
                ['enabled' => $enabled, 'host' => trim((string) $host), 'port' => (int) $portRaw, 'password_updated' => trim((string) $password) !== '']
            );
            return $this->render(null, 'SMTP e-posta ayarları kaydedildi.');
        } catch (\Throwable $exception) {
            return $this->render($exception->getMessage(), null, 422);
        }
    }

    /** @param array<string,string> $params */
    public function testSmtpConnection(Request $request, array $params = []): Response
    {
        $actorId = $this->actorId();
        try {
            if ($this->mailSettings === null) {
                throw new \RuntimeException('SMTP servisi şu anda kullanılamıyor.');
            }
            $recipient = $request->body('test_recipient', '');
            if (!is_scalar($recipient)) {
                throw new \InvalidArgumentException('Test alıcı e-postası geçersiz.');
            }
            $this->mailSettings->sendTestEmail((string) $recipient);
            $this->audit->record(
                $actorId,
                'integration.smtp.test',
                'mail',
                'smtp',
                $request->ip(),
                $request->userAgent(),
                null,
                ['recipient' => trim((string) $recipient)]
            );
            return $this->render(null, 'Test e-postası gönderildi: ' . trim((string) $recipient));
        } catch (\Throwable $exception) {
            return $this->render($exception->getMessage(), null, 422);
        }
    }

    /** @param array<string,string> $params */
    public function testDiscordBotConnection(Request $request, array $params = []): Response
    {
        $actorId = $this->actorId();
        try {
            $result = $this->discordRoleSync->testConnection($actorId);
            $this->audit->record(
                $actorId,
                'integration.discord_bot.test',
                'discord_role_sync',
                null,
                $request->ip(),
                $request->userAgent(),
                null,
                ['guild_name' => $result['guild_name'], 'can_manage_roles' => $result['can_manage_roles']]
            );
            return $this->render(null, 'Discord bot bağlantısı doğrulandı.', 200, '', '', null, $result);
        } catch (\Throwable $exception) {
            return $this->render($exception->getMessage(), null, 422);
        }
    }

    /** @param array<string,string> $params */
    public function synchronizeDiscordRoles(Request $request, array $params = []): Response
    {
        $actorId = $this->actorId();
        try {
            $afterRaw = $request->body('after_id', '0');
            if (!is_scalar($afterRaw) || !ctype_digit((string) $afterRaw)) {
                throw new \InvalidArgumentException('Son kullanıcı kimliği geçersiz.');
            }
            $summary = $this->discordRoleSync->synchronizeBatch($actorId, (int) $afterRaw, 5);
            $this->audit->record(
                $actorId,
                'integration.discord_roles.sync',
                'discord_role_sync',
                null,
                $request->ip(),
                $request->userAgent(),
                null,
                $summary
            );
            return $this->render(null, 'Discord rol eşitleme grubu tamamlandı.', 200, '', '', null, null, $summary);
        } catch (\Throwable $exception) {
            return $this->render($exception->getMessage(), null, 422);
        }
    }

    /** @param array<string,string> $params */
    public function createDiscordSyncToken(Request $request, array $params = []): Response
    {
        $actorId = $this->actorId();
        try {
            $name = $this->nullable($request->body('name')) ?? 'Discord Bot';
            $created = $this->apiTokens->createToken(
                $actorId,
                $name,
                ['discord:sync'],
                365,
                $request->ip(),
                $request->userAgent()
            );
            $this->audit->record(
                $actorId,
                'integration.discord_sync_token.create',
                'api_token',
                (string) $created['id'],
                $request->ip(),
                $request->userAgent(),
                null,
                ['name' => $name, 'expires_at' => $created['expires_at']]
            );
            return $this->render(null, 'Discord bot API tokenı oluşturuldu. Tam değer yalnızca bu ekranda gösterilir.', 200, '', '', $created);
        } catch (\Throwable $exception) {
            return $this->render($exception->getMessage(), null, 422);
        }
    }

    /** @param array<string,string> $params */
    public function revokeDiscordSyncToken(Request $request, array $params = []): Response
    {
        $actorId = $this->actorId();
        try {
            $id = $this->optionalId($request->body('id'));
            if ($id === null) {
                throw new \InvalidArgumentException('API token kimliği geçersiz.');
            }
            $ownedDiscordToken = false;
            foreach ($this->apiTokens->listForUser($actorId) as $token) {
                if ((int) ($token['id'] ?? 0) === $id
                    && in_array('discord:sync', $token['scopes'] ?? [], true)) {
                    $ownedDiscordToken = true;
                    break;
                }
            }
            if (!$ownedDiscordToken || !$this->apiTokens->revoke($actorId, $id, $request->ip(), $request->userAgent())) {
                throw new \InvalidArgumentException('Discord bot tokenı bulunamadı.');
            }
            return $this->render(null, 'Discord bot API tokenı iptal edildi.');
        } catch (\Throwable $exception) {
            return $this->render($exception->getMessage(), null, 422);
        }
    }

    /** @param array<string,string> $params */
    public function process(Request $request, array $params = []): Response
    {
        $actorId = $this->actorId();
        $summary = $this->deliveries->processDue(100);
        $this->audit->record(
            $actorId,
            'integration.delivery.process',
            'notification_delivery',
            null,
            $request->ip(),
            $request->userAgent(),
            null,
            $summary
        );
        return $this->render(
            null,
            sprintf(
                '%d teslimat işlendi: %d başarılı, %d tekrar denenecek, %d başarısız.',
                $summary['processed'],
                $summary['delivered'],
                $summary['retrying'],
                $summary['failed']
            )
        );
    }

    private function renderSecurity(?string $error = null, ?string $success = null, int $status = 200): Response
    {
        $turnstileConfiguration = $this->turnstile?->configurationView() ?? ['site_key' => '', 'secret_configured' => false, 'enabled' => false];
        return Response::html(
            $this->views->page('admin.security.turnstile', [
                'pageTitle' => 'Güvenlik · Turnstile',
                'csrf' => $this->csrf->token(),
                'turnstileConfiguration' => $turnstileConfiguration,
                'error' => $error,
                'success' => $success,
            ], 'layouts.admin'),
            $status
        );
    }

    private function render(
        ?string $error = null,
        ?string $success = null,
        int $status = 200,
        string $editType = '',
        string $editIdRaw = '',
        ?array $issuedDiscordToken = null,
        ?array $discordConnectionResult = null,
        ?array $discordSyncResult = null
    ): Response {
        $webhooks = $this->integrations->webhookAdminView();
        $templates = $this->notifications->templates();
        $discordRoles = $this->discordRoleSync->roles();
        $discordMappings = $this->discordRoleSync->mappings();
        $discordApiTokens = array_values(array_filter(
            $this->apiTokens->listForUser($this->actorId()),
            static fn (array $token): bool => in_array('discord:sync', $token['scopes'] ?? [], true)
        ));
        $discordMappingValues = [];
        foreach ($discordMappings as $mapping) {
            $key = (string) $mapping['role_key'];
            $discordMappingValues[$key][] = (string) $mapping['discord_role_id'];
        }
        $discordConfiguration = $this->discordRoleSync->configurationView();
        $turnstileConfiguration = $this->turnstile?->configurationView() ?? ['site_key' => '', 'secret_configured' => false, 'enabled' => false];
        $socialLoginConfigurations = [];
        if ($this->socialLogin !== null) {
            foreach (['discord', 'google', 'github'] as $provider) {
                $socialLoginConfigurations[$provider] = $this->socialLogin->configurationView($provider);
            }
        }
        $editRecord = null;
        if (ctype_digit($editIdRaw) && (int) $editIdRaw > 0) {
            $editId = (int) $editIdRaw;
            $records = match ($editType) {
                'webhook' => $webhooks,
                'template' => $templates,
                default => [],
            };
            foreach ($records as $record) {
                if ((int) ($record['id'] ?? 0) === $editId) {
                    $editRecord = $record;
                    break;
                }
            }
        }
        if ($editRecord === null) {
            $editType = '';
        }

        $response = Response::html(
            $this->views->page('admin.integrations.index', [
                'pageTitle' => 'Bildirim ve Entegrasyonlar',
                'csrf' => $this->csrf->token(),
                'webhooks' => $webhooks,
                'templates' => $templates,
                'discordRoles' => $discordRoles,
                'discordMappingValues' => $discordMappingValues,
                'discordApiTokens' => $discordApiTokens,
                'issuedDiscordToken' => $issuedDiscordToken,
                'discordConfiguration' => $discordConfiguration,
                'turnstileConfiguration' => $turnstileConfiguration,
                'smtpConfiguration' => $this->mailSettings?->configurationView() ?? ['enabled' => false, 'host' => '', 'port' => 587, 'encryption' => 'tls', 'username' => '', 'password_configured' => false, 'from_email' => '', 'from_name' => 'Warext', 'verify_peer' => true],
                'socialLoginConfigurations' => $socialLoginConfigurations,
                'discordConnectionResult' => $discordConnectionResult,
                'discordSyncResult' => $discordSyncResult,
                'editType' => $editType,
                'editRecord' => $editRecord,
                'deliveries' => $this->notifications->recentDeliveries(100),
                'error' => $error,
                'success' => $success,
            ], 'layouts.admin'),
            $status
        );
        if ($issuedDiscordToken !== null) {
            return $response
                ->withHeader('Cache-Control', 'private, no-store, max-age=0')
                ->withHeader('Pragma', 'no-cache');
        }
        return $response;
    }

    private function actorId(): int
    {
        $userId = $this->auth->currentUserId();
        if ($userId === null) {
            throw new HttpException(401, 'Authentication required.', 'auth_required');
        }
        return $userId;
    }

    private function optionalId(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_scalar($value) || !ctype_digit((string) $value) || (int) $value <= 0) {
            throw new \InvalidArgumentException('ID is invalid.');
        }
        return (int) $value;
    }

    private function nullable(mixed $value): ?string
    {
        if (!is_scalar($value)) {
            return null;
        }
        $value = trim((string) $value);
        return $value === '' ? null : $value;
    }

    private function bool(mixed $value): bool
    {
        return in_array($value, ['1', 1, true, 'on', 'yes'], true);
    }
}


