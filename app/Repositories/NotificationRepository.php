<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Repositories;

final class NotificationRepository
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    /**
     * @param array<string,mixed> $payload
     */
    public function createNotification(
        int $userId,
        ?int $sourceUserId,
        string $eventType,
        string $title,
        string $message,
        ?string $actionUrl,
        array $payload,
        ?string $idempotencyKey = null
    ): int {
        $statement = $this->pdo->prepare(
            'INSERT INTO notifications
                (user_id, source_user_id, event_type, title, message, action_url, payload_json, idempotency_key)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)'
        );
        $statement->execute([
            $userId,
            $sourceUserId,
            $eventType,
            $title,
            $message,
            $actionUrl,
            $payload === [] ? null : json_encode(
                $payload,
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
            ),
            $idempotencyKey,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /** @return list<array<string,mixed>> */
    public function forUser(int $userId, int $limit = 50): array
    {
        $limit = max(1, min(200, $limit));
        $statement = $this->pdo->prepare(
            'SELECT n.*, source.username AS source_username
             FROM notifications n
             LEFT JOIN users source ON source.id = n.source_user_id
             WHERE n.user_id = ?
             ORDER BY n.id DESC
             LIMIT ' . $limit
        );
        $statement->execute([$userId]);
        return array_values(array_filter($statement->fetchAll(), 'is_array'));
    }

    public function unreadCount(int $userId): int
    {
        $statement = $this->pdo->prepare(
            'SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL'
        );
        $statement->execute([$userId]);
        return (int) $statement->fetchColumn();
    }

    public function markRead(int $userId, int $notificationId): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE notifications
             SET read_at = COALESCE(read_at, UTC_TIMESTAMP())
             WHERE id = ? AND user_id = ?'
        );
        $statement->execute([$notificationId, $userId]);
    }

    public function markAllRead(int $userId): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE notifications SET read_at = UTC_TIMESTAMP()
             WHERE user_id = ? AND read_at IS NULL'
        );
        $statement->execute([$userId]);
    }

    public function preferenceEnabled(
        int $userId,
        string $eventType,
        string $channel,
        bool $default
    ): bool {
        $statement = $this->pdo->prepare(
            "SELECT enabled
             FROM notification_preferences
             WHERE user_id = ? AND channel = ? AND event_type IN (?, '*')
             ORDER BY CASE WHEN event_type = ? THEN 0 ELSE 1 END
             LIMIT 1"
        );
        $statement->execute([$userId, $channel, $eventType, $eventType]);
        $value = $statement->fetchColumn();

        return $value === false ? $default : (int) $value === 1;
    }

    public function savePreference(
        int $userId,
        string $eventType,
        string $channel,
        bool $enabled
    ): void {
        $statement = $this->pdo->prepare(
            'INSERT INTO notification_preferences (user_id, event_type, channel, enabled)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE enabled = VALUES(enabled), updated_at = UTC_TIMESTAMP()'
        );
        $statement->execute([$userId, $eventType, $channel, $enabled ? 1 : 0]);
    }

    /** @return list<array<string,mixed>> */
    public function preferencesForUser(int $userId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM notification_preferences
             WHERE user_id = ?
             ORDER BY event_type ASC, channel ASC'
        );
        $statement->execute([$userId]);
        return array_values(array_filter($statement->fetchAll(), 'is_array'));
    }

    public function userEmail(int $userId): ?string
    {
        $statement = $this->pdo->prepare(
            "SELECT email FROM users WHERE id = ? AND status = 'active' LIMIT 1"
        );
        $statement->execute([$userId]);
        $email = $statement->fetchColumn();
        return is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL)
            ? $email
            : null;
    }

    /** @return array<string,mixed>|null */
    public function template(string $eventType, string $channel): ?array
    {
        $statement = $this->pdo->prepare(
            "SELECT *
             FROM notification_templates
             WHERE channel = ? AND event_type IN (?, '*') AND is_active = 1
             ORDER BY CASE WHEN event_type = ? THEN 0 ELSE 1 END
             LIMIT 1"
        );
        $statement->execute([$channel, $eventType, $eventType]);
        $row = $statement->fetch();
        return is_array($row) ? $row : null;
    }

    /** @return list<array<string,mixed>> */
    public function templates(): array
    {
        $statement = $this->pdo->query(
            'SELECT * FROM notification_templates ORDER BY channel ASC, event_type ASC, id ASC'
        );
        return array_values(array_filter($statement->fetchAll(), 'is_array'));
    }

    public function saveTemplate(
        ?int $id,
        string $eventType,
        string $channel,
        ?string $subject,
        string $bodyText,
        bool $isActive
    ): int {
        if ($id === null) {
            $statement = $this->pdo->prepare(
                'INSERT INTO notification_templates
                    (event_type, channel, subject, body_text, is_active)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $statement->execute([$eventType, $channel, $subject, $bodyText, $isActive ? 1 : 0]);
            return (int) $this->pdo->lastInsertId();
        }

        $statement = $this->pdo->prepare(
            'UPDATE notification_templates
             SET event_type = ?, channel = ?, subject = ?, body_text = ?,
                 is_active = ?, updated_at = UTC_TIMESTAMP()
             WHERE id = ?'
        );
        $statement->execute([
            $eventType,
            $channel,
            $subject,
            $bodyText,
            $isActive ? 1 : 0,
            $id,
        ]);
        return $id;
    }

    /** @return list<array<string,mixed>> */
    public function webhooks(bool $activeOnly = false): array
    {
        $statement = $this->pdo->query(
            'SELECT * FROM webhooks'
            . ($activeOnly ? ' WHERE is_active = 1' : '')
            . ' ORDER BY id DESC'
        );
        return array_values(array_filter($statement->fetchAll(), 'is_array'));
    }

    /** @return array<string,mixed>|null */
    public function webhookById(int $id): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM webhooks WHERE id = ? LIMIT 1');
        $statement->execute([$id]);
        $row = $statement->fetch();
        return is_array($row) ? $row : null;
    }

    public function saveWebhook(
        ?int $id,
        string $name,
        string $kind,
        string $encryptedUrl,
        string $urlDisplay,
        ?string $encryptedSecret,
        string $eventsJson,
        bool $isActive,
        int $timeoutSeconds,
        int $maxAttempts,
        int $actorUserId
    ): int {
        if ($id === null) {
            $statement = $this->pdo->prepare(
                'INSERT INTO webhooks
                    (name, kind, encrypted_url, url_display, encrypted_secret, events_json, is_active,
                     timeout_seconds, max_attempts, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $statement->execute([
                $name,
                $kind,
                $encryptedUrl,
                $urlDisplay,
                $encryptedSecret,
                $eventsJson,
                $isActive ? 1 : 0,
                $timeoutSeconds,
                $maxAttempts,
                $actorUserId,
            ]);
            return (int) $this->pdo->lastInsertId();
        }

        $statement = $this->pdo->prepare(
            'UPDATE webhooks
             SET name = ?, kind = ?, encrypted_url = ?, url_display = ?, encrypted_secret = ?,
                 events_json = ?, is_active = ?, timeout_seconds = ?, max_attempts = ?,
                 updated_at = UTC_TIMESTAMP()
             WHERE id = ?'
        );
        $statement->execute([
            $name,
            $kind,
            $encryptedUrl,
            $urlDisplay,
            $encryptedSecret,
            $eventsJson,
            $isActive ? 1 : 0,
            $timeoutSeconds,
            $maxAttempts,
            $id,
        ]);
        return $id;
    }

    public function createDelivery(
        ?int $notificationId,
        ?int $userId,
        ?int $webhookId,
        string $channel,
        string $destination,
        string $eventType,
        ?string $subject,
        string $bodyText,
        ?string $payloadJson,
        string $idempotencyKey,
        int $maxAttempts
    ): int {
        $statement = $this->pdo->prepare(
            'INSERT INTO notification_deliveries
                (notification_id, user_id, webhook_id, channel, destination, event_type,
                 subject, body_text, payload_json, idempotency_key, max_attempts)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)'
        );
        $statement->execute([
            $notificationId,
            $userId,
            $webhookId,
            $channel,
            $destination,
            $eventType,
            $subject,
            $bodyText,
            $payloadJson,
            $idempotencyKey,
            $maxAttempts,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    /** @return list<array<string,mixed>> */
    public function dueDeliveries(int $limit): array
    {
        $limit = max(1, min(200, $limit));
        $statement = $this->pdo->query(
            "SELECT * FROM notification_deliveries
             WHERE status IN ('pending', 'retrying')
               AND next_attempt_at <= UTC_TIMESTAMP()
             ORDER BY next_attempt_at ASC, id ASC
             LIMIT " . $limit
        );
        return array_values(array_filter($statement->fetchAll(), 'is_array'));
    }

    public function claimDelivery(int $id): bool
    {
        $statement = $this->pdo->prepare(
            "UPDATE notification_deliveries
             SET status = 'processing', attempt_count = attempt_count + 1,
                 updated_at = UTC_TIMESTAMP()
             WHERE id = ?
               AND status IN ('pending', 'retrying')
               AND next_attempt_at <= UTC_TIMESTAMP()"
        );
        $statement->execute([$id]);
        return $statement->rowCount() === 1;
    }

    /** @return array<string,mixed>|null */
    public function deliveryById(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM notification_deliveries WHERE id = ? LIMIT 1'
        );
        $statement->execute([$id]);
        $row = $statement->fetch();
        return is_array($row) ? $row : null;
    }

    public function markDelivered(
        int $id,
        ?int $responseCode = null,
        ?string $responseExcerpt = null
    ): void {
        $statement = $this->pdo->prepare(
            "UPDATE notification_deliveries
             SET status = 'delivered', response_code = ?, response_excerpt = ?,
                 last_error = NULL, delivered_at = UTC_TIMESTAMP(),
                 updated_at = UTC_TIMESTAMP()
             WHERE id = ?"
        );
        $statement->execute([$responseCode, $responseExcerpt, $id]);
    }

    public function markFailedOrRetry(
        int $id,
        bool $terminal,
        string $error,
        int $delaySeconds,
        ?int $responseCode = null,
        ?string $responseExcerpt = null
    ): void {
        $statement = $this->pdo->prepare(
            "UPDATE notification_deliveries
             SET status = ?, last_error = ?, response_code = ?, response_excerpt = ?,
                 next_attempt_at = DATE_ADD(UTC_TIMESTAMP(), INTERVAL ? SECOND),
                 updated_at = UTC_TIMESTAMP()
             WHERE id = ?"
        );
        $statement->execute([
            $terminal ? 'failed' : 'retrying',
            mb_substr($error, 0, 1000),
            $responseCode,
            $responseExcerpt === null ? null : mb_substr($responseExcerpt, 0, 1000),
            max(0, $delaySeconds),
            $id,
        ]);
    }

    /** @return list<array<string,mixed>> */
    public function recentDeliveries(int $limit = 100): array
    {
        $limit = max(1, min(300, $limit));
        $statement = $this->pdo->query(
            'SELECT d.*, w.name AS webhook_name
             FROM notification_deliveries d
             LEFT JOIN webhooks w ON w.id = d.webhook_id
             ORDER BY d.id DESC
             LIMIT ' . $limit
        );
        return array_values(array_filter($statement->fetchAll(), 'is_array'));
    }
}
