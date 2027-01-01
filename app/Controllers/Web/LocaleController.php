<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Controllers\Web;

use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;
use Warext\MinecraftWeb\Repositories\SettingsRepository;
use Warext\MinecraftWeb\Services\Localization\LocalePackManager;

final class LocaleController
{
    public function __construct(
        private readonly ?LocalePackManager $locales = null,
        private readonly ?SettingsRepository $settings = null
    ) {}

    /** @param array<string,string> $params */
    public function choose(Request $request, array $params = []): Response
    {
        $locale = $params['locale'] ?? '';
        $locales = $this->locales ?? new LocalePackManager(dirname(__DIR__, 3));
        if (!$locales->supports($locale)) {
            return Response::redirect('/', 303);
        }

        $returnTo = $request->query('return_to', '/');
        $returnTo = is_string($returnTo)
            && str_starts_with($returnTo, '/')
            && !str_starts_with($returnTo, '//')
            && !str_contains($returnTo, "\r")
            && !str_contains($returnTo, "\n")
                ? $returnTo
                : '/';
        $secure = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== '' && $_SERVER['HTTPS'] !== 'off')
            || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
        $cookie = 'warext_locale=' . $locale . '; Max-Age=31536000; Path=/; SameSite=Lax; HttpOnly'
            . ($secure ? '; Secure' : '');

        return Response::redirect($returnTo, 303)->withHeader('Set-Cookie', $cookie);
    }

    /** @param array<string,string> $params */
    public function manifest(Request $request, array $params = []): Response
    {
        $locale = (string) ($params['locale'] ?? 'tr');
        $locales = $this->locales ?? new LocalePackManager(dirname(__DIR__, 3));
        if (!$locales->supports($locale)) {
            return Response::json(['error' => 'Language not found.'], 404);
        }
        $root = dirname(__DIR__, 3);
        $path = $locale === 'tr' ? $root . '/public/manifest.webmanifest' : $root . '/public/manifest.en.webmanifest';
        $raw = file_get_contents($path);
        $manifest = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($manifest)) {
            return Response::json(['error' => 'Manifest unavailable.'], 500);
        }
        $manifest['lang'] = str_replace('_', '-', $locale);
        $manifest['start_url'] = '/dil/' . rawurlencode($locale) . '?return_to=%2F';
        if ($this->settings !== null) {
            $siteName = trim((string) ($this->settings->get('appearance', 'site_name', '') ?? ''));
            $brandShort = trim((string) ($this->settings->get('appearance', 'brand_short', '') ?? ''));
            $tagline = trim((string) ($this->settings->get('appearance', 'tagline', '') ?? ''));
            $icon = trim((string) ($this->settings->get('appearance', 'favicon_url', '') ?? ''));
            if ($icon === '') {
                $icon = trim((string) ($this->settings->get('appearance', 'logo_url', '') ?? ''));
            }
            if ($siteName !== '') {
                $manifest['name'] = $siteName;
            }
            if ($brandShort !== '') {
                $manifest['short_name'] = mb_substr($brandShort, 0, 12);
            }
            if ($tagline !== '') {
                $manifest['description'] = $tagline;
            }
            if ($icon !== '' && ((str_starts_with($icon, '/') && !str_starts_with($icon, '//')) || preg_match('#^https://#i', $icon) === 1)) {
                $manifest['icons'] = [[
                    'src' => $icon,
                    'sizes' => '256x256',
                    'purpose' => 'any maskable',
                ]];
            }
        }
        if ($locale !== 'tr' && $locale !== 'en') {
            $pack = $locales->customPack($locale) ?? [];
            $manifest['name'] = trim((string) ($pack['app_name'] ?? '')) ?: (string) ($pack['name'] ?? $manifest['name']);
            $manifest['short_name'] = mb_substr((string) ($pack['native_name'] ?? $manifest['short_name']), 0, 12);
        }
        return Response::json($manifest)->withHeader('Content-Type', 'application/manifest+json; charset=UTF-8')->withHeader('Cache-Control', 'no-store');
    }
}
