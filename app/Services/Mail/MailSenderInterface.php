<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Mail;

interface MailSenderInterface
{
    public function send(
        string $to,
        string $subject,
        string $body
    ): bool;
}
