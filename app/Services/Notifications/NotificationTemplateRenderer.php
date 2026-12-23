<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Notifications;

final class NotificationTemplateRenderer
{
    /**
     * @param array<string,mixed>|null $template
     * @param array<string,mixed> $payload
     * @return array{subject:?string,body:string}
     */
    public function render(
        ?array $template,
        string $eventType,
        string $title,
        string $message,
        array $payload = []
    ): array {
        $variables = [
            'event_type' => $eventType,
            'title' => $title,
            'message' => $message,
        ];

        foreach ($payload as $key => $value) {
            if (preg_match('/^[A-Za-z0-9_.-]{1,64}$/', $key) !== 1) {
                continue;
            }
            if (is_scalar($value) || $value === null) {
                $variables[$key] = $value === null ? '' : (string) $value;
            }
        }

        $subject = $template === null || !is_string($template['subject'] ?? null)
            ? $title
            : (string) $template['subject'];
        $body = $template === null
            ? $message
            : (string) ($template['body_text'] ?? $message);

        foreach ($variables as $key => $value) {
            $subject = str_replace('{' . $key . '}', $value, $subject);
            $body = str_replace('{' . $key . '}', $value, $body);
        }

        return [
            'subject' => trim($subject) === '' ? null : mb_substr($subject, 0, 190),
            'body' => mb_substr($body, 0, 20000),
        ];
    }
}
