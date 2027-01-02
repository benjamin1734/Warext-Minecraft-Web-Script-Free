<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Mail;

final class PhpMailSender implements MailSenderInterface
{
    public function __construct(
        private readonly ?MailSettingsService $mailSettings = null,
        private readonly ?SmtpClient $smtpClient = null
    ) {
    }

    public function send(
        string $to,
        string $subject,
        string $body
    ): bool {
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $cleanSubject = str_replace(
            ["\r", "\n"],
            '',
            $subject
        );

        if ($this->mailSettings !== null && $this->mailSettings->isSmtpEnabled()) {
            try {
                ($this->smtpClient ?? new SmtpClient())->send(
                    $this->mailSettings->runtimeConfig(),
                    $to,
                    $cleanSubject,
                    $body
                );
                return true;
            } catch (\Throwable) {
                return false;
            }
        }

        if (!\function_exists('mail')) {
            return false;
        }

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
