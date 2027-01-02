<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Mail;

final class PhpMailSender implements MailSenderInterface
{
    public function send(
        string $to,
        string $subject,
        string $body
    ): bool {
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        if (!\function_exists('mail')) {
            return false;
        }

        $cleanSubject = str_replace(
            ["\r", "\n"],
            '',
            $subject
        );

        try {
            return @\mail(
                $to,
                $cleanSubject,
                $body,
                [
                    'Content-Type' => 'text/plain; charset=UTF-8',
                    'X-Mailer' => 'Warext Minecraft Web Script',
                ]
            );
        } catch (\Throwable) {
            return false;
        }
    }
}
