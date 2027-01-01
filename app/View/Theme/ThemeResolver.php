<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\View\Theme;

use Warext\MinecraftWeb\Repositories\SettingsRepository;

final class ThemeResolver
{
    private ?ResolvedTheme $activeCache = null;

    public function __construct(
        private readonly ThemeRegistry $registry,
        private readonly SettingsRepository $settings,
        private readonly ?ThemePreviewSession $preview = null
    ) {
    }

    public function resolve(): ?ResolvedTheme
    {
        $previewKey = $this->preview?->currentKey();
        if ($previewKey !== null) {
            $manifest = $this->registry->get($previewKey);
            if ($manifest !== null) {
                return new ResolvedTheme($manifest, true);
            }
        }

        if ($this->activeCache !== null) {
            return $this->activeCache;
        }

        $requested = $this->settings->get('appearance', 'theme', 'default') ?? 'default';
        $manifest = $this->registry->get($requested)
            ?? $this->registry->get('default')
            ?? $this->registry->get('nameless-revamp')
            ?? $this->registry->get('dark');

        if ($manifest === null) {
            $first = $this->registry->all();
            $manifest = $first === [] ? null : reset($first);
            if (!$manifest instanceof ThemeManifest) {
                return null;
            }
        }

        return $this->activeCache = new ResolvedTheme($manifest, false);
    }

    public function startPreview(string $key): void
    {
        if ($this->preview === null) {
            throw new \RuntimeException('Theme preview is unavailable.');
        }
        $this->preview->start($key);
        $this->activeCache = null;
    }

    public function clearPreview(): void
    {
        if ($this->preview === null) {
            throw new \RuntimeException('Theme preview is unavailable.');
        }
        $this->preview->clear();
        $this->activeCache = null;
    }

    public function invalidate(): void
    {
        $this->activeCache = null;
        $this->registry->invalidate();
    }

    public function registry(): ThemeRegistry
    {
        return $this->registry;
    }
}
