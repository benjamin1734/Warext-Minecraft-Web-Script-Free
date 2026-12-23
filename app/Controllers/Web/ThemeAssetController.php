<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Controllers\Web;

use Warext\MinecraftWeb\Http\HttpException;
use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;
use Warext\MinecraftWeb\Services\Theme\ThemeSvgPolicy;
use Warext\MinecraftWeb\View\Theme\ThemeAssetResolver;

final class ThemeAssetController
{
    /** @var array<string,string> */
    private const MIME = [
        'css' => 'text/css; charset=UTF-8',
        'js' => 'application/javascript; charset=UTF-8',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
        'avif' => 'image/avif',
        'gif' => 'image/gif',
        'svg' => 'image/svg+xml',
        'woff2' => 'font/woff2',
        'woff' => 'font/woff',
        'ttf' => 'font/ttf',
        'otf' => 'font/otf',
    ];

    public function __construct(private readonly ThemeAssetResolver $assets)
    {
    }

    /** @param array<string,string> $params */
    public function show(Request $request, array $params = []): Response
    {
        $theme = trim((string) $request->query('theme', ''));
        $asset = trim((string) $request->query('asset', ''));
        $extension = strtolower(pathinfo($asset, PATHINFO_EXTENSION));

        if ($theme === '' || $asset === '' || !isset(self::MIME[$extension])) {
            throw new HttpException(404, 'Theme asset not found.', 'theme_asset_not_found');
        }

        $file = $this->assets->file($theme, $asset);
        if ($file === null) {
            throw new HttpException(404, 'Theme asset not found.', 'theme_asset_not_found');
        }

        $body = file_get_contents($file);
        if (!is_string($body)) {
            throw new HttpException(404, 'Theme asset not found.', 'theme_asset_not_found');
        }

        if ($extension === 'svg') {
            try {
                ThemeSvgPolicy::assertSafe($body);
            } catch (\InvalidArgumentException) {
                throw new HttpException(404, 'Theme asset not found.', 'theme_asset_not_found');
            }
        }

        return (new Response($body, 200, [
            'Content-Type' => self::MIME[$extension],
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]));
    }
}
