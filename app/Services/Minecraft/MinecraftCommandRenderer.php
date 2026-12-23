<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Minecraft;

final class MinecraftCommandRenderer
{
    /** @param array<string,mixed> $payload */
    public function render(string $commandText, array $payload): string
    {
        if ($commandText === '' || strlen($commandText) > 1000 || str_contains($commandText, "\0")) {
            throw new \InvalidArgumentException('Delivery command is invalid.');
        }

        $username = $payload['username'] ?? null;
        if (!is_string($username)
            || preg_match('/^[A-Za-z0-9_]{3,16}$/', $username) !== 1) {
            throw new \InvalidArgumentException('Minecraft username is invalid.');
        }

        if (preg_match('/\{(?!username\})[A-Za-z_][A-Za-z0-9_]*\}/', $commandText) === 1) {
            throw new \InvalidArgumentException('Only the {username} command placeholder is supported.');
        }

        $command = trim(str_replace('{username}', $username, ltrim($commandText, '/')));
        if ($command === '' || preg_match('/[\x00-\x1F\x7F;]/', $command) === 1) {
            throw new \InvalidArgumentException('Delivery command contains unsafe characters.');
        }

        return $command;
    }
}
