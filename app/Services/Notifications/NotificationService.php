<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Notifications;

use Warext\MinecraftWeb\Repositories\NotificationRepository;

final class NotificationService
{
    public function __construct(
        private readonly NotificationRepository $notifications,
        private readonly NotificationTemplateRenderer $templates
    ) {
    }

    /**
     * @param array<string,mixed> $payload
     */
    public function notifyUser(
        int $userId,
        string $eventType,
        string $title,
        string $message,
        ?string $actionUrl = null,
        array $payload = [],
        ?int $sourceUserId = null,
        ?string $idempotencyKey = null
    ): ?int {
        $eventType = $this->eventType($eventType);
        $title = $this->text($title, 190, 'Notification title');
        $message = $this->text($message, 500, 'Notification message');
        $actionUrl = $this->actionUrl($actionUrl);

        if ($sourceUserId !== null && $sourceUserId === $userId) {
            return null;
        }

        $notificationId = null;
        if ($this->notifications->preferenceEnabled($userId, $eventType, 'in_app', true)) {
            $notificationId = $this->notifications->createNotification(
                $userId,
                $sourceUserId,
                $eventType,
                $title,
                $message,
                $actionUrl,
                $payload,
                $idempotencyKey === null ? null : 'notification:' . hash('sha256', $userId . '|' . $idempotencyKey)
            );
        }

        if ($this->notifications->preferenceEnabled($userId, $eventType, 'email', false)) {
            $email = $this->notifications->userEmail($userId);
            if ($email !== null) {
                $rendered = $this->templates->render(
                    $this->notifications->template($eventType, 'email'),
                    $eventType,
                    $title,
                    $message,
                    $payload
                );
                $baseKey = $idempotencyKey ?? bin2hex(random_bytes(16));
                $this->notifications->createDelivery(
                    $notificationId,
                    $userId,
                    null,
                    'email',
                    $email,
                    $eventType,
                    $rendered['subject'],
                    $rendered['body'],
                    null,
                    'mail:' . hash('sha256', $userId . '|' . $baseKey),
                    5
                );
            }
        }

        return $notificationId;
    }

    /**
     * @param array<string,mixed> $payload
     */
    public function publishEvent(
        string $eventType,
        string $title,
        string $message,
        array $payload = [],
        ?string $idempotencyKey = null
    ): int {
        $eventType = $this->eventType($eventType);
        $title = $this->text($title, 190, 'Event title');
        $message = $this->text($message, 500, 'Event message');
        $count = 0;
        $baseKey = $idempotencyKey ?? bin2hex(random_bytes(16));

        foreach ($this->notifications->webhooks(true) as $webhook) {
            if (!$this->subscribed($webhook['events_json'] ?? null, $eventType)) {
                continue;
            }
            $kind = (string) ($webhook['kind'] ?? '');
            if (!in_array($kind, ['discord', 'webhook'], true)) {
                continue;
            }

            $rendered = $this->templates->render(
                $this->notifications->template($eventType, $kind),
                $eventType,
                $title,
                $message,
                $payload
            );

            $payloadJson = json_encode(
                [
                    'event_type' => $eventType,
                    'title' => $title,
                    'message' => $message,
                    'subject' => $rendered['subject'],
                    'body' => $rendered['body'],
                    'payload' => $payload,
                ],
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
            );

            $this->notifications->createDelivery(
                null,
                null,
                (int) $webhook['id'],
                $kind,
                (string) ($webhook['url_display'] ?? 'webhook'),
                $eventType,
                $rendered['subject'],
                $rendered['body'],
                $payloadJson,
                'webhook:' . hash('sha256', (string) $webhook['id'] . '|' . $baseKey),
                max(1, min(10, (int) ($webhook['max_attempts'] ?? 5)))
            );
            $count++;
        }

        return $count;
    }

    public function setGlobalPreferences(int $userId, bool $inApp, bool $email): void
    {
        $this->notifications->savePreference($userId, '*', 'in_app', $inApp);
        $this->notifications->savePreference($userId, '*', 'email', $email);
    }

    private function eventType(string $eventType): string
    {
        $eventType = trim($eventType);
        if (preg_match('/^[a-z0-9_.:-]{1,96}$/', $eventType) !== 1) {
            throw new \InvalidArgumentException('Notification event type is invalid.');
        }
        return $eventType;
    }

    private function text(string $value, int $max, string $label): string
    {
        $value = trim(strip_tags($value));
        if ($value === '') {
            throw new \InvalidArgumentException($label . ' is required.');
        }
        return mb_substr($value, 0, $max);
    }

    private function actionUrl(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }
        $value = trim($value);
        if (!str_starts_with($value, '/') || str_starts_with($value, '//')) {
            throw new \InvalidArgumentException('Notification action URL must be site-relative.');
        }
        return mb_substr($value, 0, 500);
    }

    private function subscribed(mixed $json, string $eventType): bool
    {
        if (!is_string($json) || $json === '') {
            return false;
        }
        $decoded = json_decode($json, true);
        if (!is_array($decoded)) {
            return false;
        }
        foreach ($decoded as $event) {
            if (is_string($event) && ($event === '*' || hash_equals($event, $eventType))) {
                return true;
            }
        }
        return false;
    }
}
