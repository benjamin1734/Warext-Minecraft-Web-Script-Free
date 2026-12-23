<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Notifications;

use Warext\MinecraftWeb\Repositories\NotificationRepository;
use Warext\MinecraftWeb\Security\AppKeyCipher;
use Warext\MinecraftWeb\Services\PermissionService;

final class IntegrationService
{
    public function __construct(
        private readonly NotificationRepository $notifications,
        private readonly PermissionService $permissions,
        private readonly AppKeyCipher $cipher,
        private readonly OutboundUrlPolicy $urlPolicy
    ) {
    }

    /**
     * @param list<string> $events
     */
    public function saveWebhook(
        int $actorUserId,
        ?int $id,
        string $name,
        string $kind,
        string $url,
        array $events,
        bool $isActive,
        int $timeoutSeconds,
        int $maxAttempts,
        ?string $secret
    ): int {
        $this->assertManage($actorUserId);
        $name = trim(strip_tags($name));
        if ($name === '' || mb_strlen($name) > 160) {
            throw new \InvalidArgumentException('Webhook name is required and must be at most 160 characters.');
        }
        if (!in_array($kind, ['discord', 'webhook'], true)) {
            throw new \InvalidArgumentException('Webhook kind must be discord or webhook.');
        }

        $existing = $id === null ? null : $this->notifications->webhookById($id);
        if ($id !== null && $existing === null) {
            throw new \InvalidArgumentException('Webhook to update was not found.');
        }

        $url = trim($url);
        if ($url === '' && $existing !== null) {
            // The existing destination can contain an encrypted private token.
            // Keep it server-side when the administrator edits unrelated fields.
            $encryptedUrl = (string) ($existing['encrypted_url'] ?? '');
            $urlDisplay = (string) ($existing['url_display'] ?? '');
            if ($encryptedUrl === '' || $urlDisplay === '') {
                throw new \InvalidArgumentException('Existing webhook destination is missing.');
            }
        } else {
            $this->urlPolicy->assertSafe($url);
            $encryptedUrl = $this->cipher->encrypt($url, 'integration.webhook.url');
            $parts = parse_url($url);
            $scheme = is_array($parts) ? (string) ($parts['scheme'] ?? 'https') : 'https';
            $host = is_array($parts) ? (string) ($parts['host'] ?? '') : '';
            $port = is_array($parts) && isset($parts['port']) ? ':' . (int) $parts['port'] : '';
            $urlDisplay = $scheme . '://' . $host . $port;
        }

        $events = $this->normalizeEvents($events);
        $timeoutSeconds = max(1, min(30, $timeoutSeconds));
        $maxAttempts = max(1, min(10, $maxAttempts));

        $encryptedSecret = null;
        if ($existing !== null && is_string($existing['encrypted_secret'] ?? null)) {
            $encryptedSecret = (string) $existing['encrypted_secret'];
        }

        if ($kind === 'webhook' && $secret !== null && trim($secret) !== '') {
            $secret = trim($secret);
            if (strlen($secret) < 16 || strlen($secret) > 512) {
                throw new \InvalidArgumentException('Webhook secret must be between 16 and 512 bytes.');
            }
            $encryptedSecret = $this->cipher->encrypt(
                $secret,
                'integration.webhook.secret'
            );
        }
        if ($kind === 'discord') {
            $encryptedSecret = null;
        }

        return $this->notifications->saveWebhook(
            $id,
            $name,
            $kind,
            $encryptedUrl,
            $urlDisplay,
            $encryptedSecret,
            json_encode($events, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
            $isActive,
            $timeoutSeconds,
            $maxAttempts,
            $actorUserId
        );
    }

    public function saveTemplate(
        int $actorUserId,
        ?int $id,
        string $eventType,
        string $channel,
        ?string $subject,
        string $bodyText,
        bool $isActive
    ): int {
        $this->assertManage($actorUserId);
        $eventType = trim($eventType);
        if ($eventType !== '*' && preg_match('/^[a-z0-9_.:-]{1,96}$/', $eventType) !== 1) {
            throw new \InvalidArgumentException('Template event type is invalid.');
        }
        if (!in_array($channel, ['email', 'discord', 'webhook'], true)) {
            throw new \InvalidArgumentException('Template channel is invalid.');
        }

        $subject = $subject === null ? null : trim(strip_tags($subject));
        if ($subject === '') {
            $subject = null;
        }
        if ($subject !== null && mb_strlen($subject) > 190) {
            throw new \InvalidArgumentException('Template subject is too long.');
        }

        $bodyText = trim($bodyText);
        if ($bodyText === '' || mb_strlen($bodyText) > 20000) {
            throw new \InvalidArgumentException('Template body is required and must be at most 20000 characters.');
        }

        return $this->notifications->saveTemplate(
            $id,
            $eventType,
            $channel,
            $subject,
            $bodyText,
            $isActive
        );
    }

    /** @return list<array<string,mixed>> */
    public function webhookAdminView(): array
    {
        $rows = [];
        foreach ($this->notifications->webhooks(false) as $row) {
            $row['has_secret'] = is_string($row['encrypted_secret'] ?? null)
                && (string) $row['encrypted_secret'] !== '';
            unset($row['encrypted_secret'], $row['encrypted_url']);
            $rows[] = $row;
        }
        return $rows;
    }

    private function assertManage(int $userId): void
    {
        if (!$this->permissions->can($userId, 'integrations.webhooks.manage')) {
            throw new \RuntimeException('Integration management permission is required.');
        }
    }

    /**
     * @param list<string> $events
     * @return list<string>
     */
    private function normalizeEvents(array $events): array
    {
        $normalized = [];
        foreach ($events as $event) {
            $event = trim($event);
            if ($event === '') {
                continue;
            }
            if ($event !== '*' && preg_match('/^[a-z0-9_.:-]{1,96}$/', $event) !== 1) {
                throw new \InvalidArgumentException('Webhook event filter is invalid.');
            }
            $normalized[$event] = true;
        }
        if ($normalized === []) {
            $normalized['*'] = true;
        }
        return array_keys($normalized);
    }
}
