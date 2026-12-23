<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\View\Theme;

final readonly class ResolvedTheme
{
    public function __construct(
        public ThemeManifest $manifest,
        public bool $preview
    ) {
    }
}
