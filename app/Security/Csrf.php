<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Security;

final class Csrf
{
    public function __construct(private readonly string $sessionKey = '_csrf')
    {
    }

    public function token(): string
    {
        if (!isset($_SESSION[$this->sessionKey]) || !is_string($_SESSION[$this->sessionKey])) {
            $_SESSION[$this->sessionKey] = bin2hex(random_bytes(32));
        }

        return $_SESSION[$this->sessionKey];
    }

    public function verify(?string $token): bool
    {
        $stored = $_SESSION[$this->sessionKey] ?? null;
        return is_string($stored) && is_string($token) && hash_equals($stored, $token);
    }

    public function rotate(): void
    {
        $_SESSION[$this->sessionKey] = bin2hex(random_bytes(32));
    }
}
