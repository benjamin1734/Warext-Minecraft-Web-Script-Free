<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Controllers\Admin;

use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;
use Warext\MinecraftWeb\Security\Csrf;
use Warext\MinecraftWeb\Services\Localization\LocalePackManager;
use Warext\MinecraftWeb\View\ViewRenderer;

final class LanguageController
{
    public function __construct(
        private readonly LocalePackManager $locales,
        private readonly ViewRenderer $views,
        private readonly Csrf $csrf
    ) {}

    /** @param array<string,string> $params */
    public function index(Request $request, array $params = []): Response
    {
        return Response::html($this->views->adminPage('admin.languages', [
            'pageTitle' => 'Diller ve Çeviriler',
            'csrf' => $this->csrf->token(),
            'locales' => $this->locales->available(),
            'message' => (string) $request->query('message', ''),
            'error' => (string) $request->query('error', ''),
        ]));
    }

    /** @param array<string,string> $params */
    public function install(Request $request, array $params = []): Response
    {
        try {
            $file = $request->file('language_pack');
            if (!is_array($file)) {
                throw new \InvalidArgumentException('JSON dil paketi seç.');
            }
            $installed = $this->locales->installUpload($file);
            return Response::redirect('/admin/languages?message=' . rawurlencode($installed['name'] . ' dil paketi yüklendi.'), 303);
        } catch (\Throwable $error) {
            return Response::redirect('/admin/languages?error=' . rawurlencode($error->getMessage()), 303);
        }
    }

    /** @param array<string,string> $params */
    public function remove(Request $request, array $params = []): Response
    {
        try {
            $this->locales->remove((string) ($params['locale'] ?? ''));
            return Response::redirect('/admin/languages?message=' . rawurlencode('Harici dil paketi kaldırıldı.'), 303);
        } catch (\Throwable $error) {
            return Response::redirect('/admin/languages?error=' . rawurlencode($error->getMessage()), 303);
        }
    }

    /** @param array<string,string> $params */
    public function template(Request $request, array $params = []): Response
    {
        $contents = json_encode($this->locales->template(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . "\n";
        return new Response($contents, 200, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="warext-language-template.json"',
            'Cache-Control' => 'no-store',
        ]);
    }
}
