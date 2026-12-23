<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Notifications;

use Warext\MinecraftWeb\Repositories\NotificationRepository;
use Warext\MinecraftWeb\Security\AppKeyCipher;
use Warext\MinecraftWeb\Services\Mail\MailSenderInterface;

final class NotificationDeliveryService
{
    public function __construct(
        private readonly NotificationRepository $notifications,
        private readonly MailSenderInterface $mail,
        private readonly WebhookHttpClientInterface $http,
        private readonly AppKeyCipher $cipher
    ) {
    }

    /** @return array{processed:int,delivered:int,retrying:int,failed:int} */
    public function processDue(int $limit = 50): array
    {
        $summary = ['processed' => 0, 'delivered' => 0, 'retrying' => 0, 'failed' => 0];

        foreach ($this->notifications->dueDeliveries($limit) as $candidate) {
            $id = (int) $candidate['id'];
            if (!$this->notifications->claimDelivery($id)) {
                continue;
            }

            $delivery = $this->notifications->deliveryById($id);
            if ($delivery === null) {
                continue;
            }
            $summary['processed']++;

            try {
                $this->deliver($delivery);
                $summary['delivered']++;
            } catch (\Throwable $exception) {
                $attempt = (int) $delivery['attempt_count'];
                $maxAttempts = max(1, (int) $delivery['max_attempts']);
                $terminal = $attempt >= $maxAttempts;
                $delay = min(3600, 30 * (2 ** max(0, $attempt - 1)));
                $this->notifications->markFailedOrRetry(
                    $id,
                    $terminal,
                    $exception->getMessage(),
                    $terminal ? 0 : $delay
                );
                $summary[$terminal ? 'failed' : 'retrying']++;
            }
        }

        return $summary;
    }

    /** @param array<string,mixed> $delivery */
    private function deliver(array $delivery): void
    {
        $channel = (string) $delivery['channel'];
        if ($channel === 'email') {
            $sent = $this->mail->send(
                (string) $delivery['destination'],
                (string) ($delivery['subject'] ?? 'Bildirim'),
                (string) $delivery['body_text']
            );
            if (!$sent) {
                throw new \RuntimeException('Mail transport rejected the message.');
            }
            $this->notifications->markDelivered((int) $delivery['id']);
            return;
        }

        if (!in_array($channel, ['discord', 'webhook'], true)) {
            throw new \RuntimeException('Unknown notification delivery channel.');
        }

        $webhookId = (int) ($delivery['webhook_id'] ?? 0);
        $webhook = $webhookId > 0 ? $this->notifications->webhookById($webhookId) : null;
        if ($webhook === null || (int) $webhook['is_active'] !== 1) {
            throw new \RuntimeException('Webhook is unavailable or disabled.');
        }

        $body = $channel === 'discord'
            ? json_encode(
                ['content' => (string) $delivery['body_text']],
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
            )
            : (is_string($delivery['payload_json'] ?? null)
                ? (string) $delivery['payload_json']
                : json_encode(
                    [
                        'event_type' => (string) $delivery['event_type'],
                        'message' => (string) $delivery['body_text'],
                    ],
                    JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
                ));

        $headers = [
            'Content-Type' => 'application/json; charset=utf-8',
            'X-Warext-Event' => (string) $delivery['event_type'],
            'X-Warext-Delivery' => (string) $delivery['id'],
        ];

        $encryptedSecret = $webhook['encrypted_secret'] ?? null;
        if ($channel === 'webhook' && is_string($encryptedSecret) && $encryptedSecret !== '') {
            $secret = $this->cipher->decrypt(
                $encryptedSecret,
                'integration.webhook.secret'
            );
            $headers['X-Warext-Signature'] = 'sha256=' . hash_hmac('sha256', $body, $secret);
        }

        $encryptedUrl = $webhook['encrypted_url'] ?? null;
        if (!is_string($encryptedUrl) || $encryptedUrl === '') {
            throw new \RuntimeException('Encrypted webhook URL is unavailable.');
        }
        $url = $this->cipher->decrypt(
            $encryptedUrl,
            'integration.webhook.url'
        );

        $result = $this->http->post(
            $url,
            $body,
            $headers,
            max(1, min(30, (int) $webhook['timeout_seconds']))
        );

        if ($result['status'] < 200 || $result['status'] >= 300) {
            throw new \RuntimeException('Webhook returned HTTP ' . $result['status'] . '.');
        }

        $this->notifications->markDelivered(
            (int) $delivery['id'],
            $result['status'],
            mb_substr($result['body'], 0, 1000)
        );
    }
}
