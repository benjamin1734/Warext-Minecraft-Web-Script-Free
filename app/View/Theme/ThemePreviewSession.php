<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\View\Theme;

use Warext\MinecraftWeb\Session\SessionManager;

final class ThemePreviewSession
{
    private const SESSION_KEY = 'theme.preview.key';

    /** @param \Closure():?int $userIdProvider
     *  @param \Closure(int,string):bool $permissionChecker
     */
    public function __construct(
        private readonly SessionManager $session,
        private readonly ThemeRegistry $registry,
        private readonly \Closure $userIdProvider,
        private readonly \Closure $permissionChecker
    ) {
    }

    public function currentKey(): ?string
    {
        if (!$this->authorized()) {
            $this->session->forget(self::SESSION_KEY);
            return null;
        }

        $key = $this->session->get(self::SESSION_KEY);
        if (!is_string($key) || $this->registry->get($key) === null) {
            $this->session->forget(self::SESSION_KEY);
            return null;
        }

        return $key;
    }

    public function start(string $key): void
    {
        if (!$this->authorized()) {
            throw new \RuntimeException('Theme preview requires themes.manage permission.');
        }
        if ($this->registry->get($key) === null) {
            throw new \InvalidArgumentException('Theme is missing or incompatible.');
        }

        $this->session->put(self::SESSION_KEY, $key);
    }

    public function clear(): void
    {
        if (!$this->authorized()) {
            throw new \RuntimeException('Theme preview requires themes.manage permission.');
        }
        $this->session->forget(self::SESSION_KEY);
    }

    public function active(): bool
    {
        return $this->currentKey() !== null;
    }

    private function authorized(): bool
    {
        $userId = ($this->userIdProvider)();
        return is_int($userId)
            && $userId > 0
            && (bool) ($this->permissionChecker)($userId, 'themes.manage');
    }
}
