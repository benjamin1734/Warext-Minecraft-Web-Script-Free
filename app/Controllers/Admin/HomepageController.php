<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Controllers\Admin;

use Warext\MinecraftWeb\Auth\AuthService;
use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;
use Warext\MinecraftWeb\Security\Csrf;
use Warext\MinecraftWeb\Services\Homepage\HomepageService;
use Warext\MinecraftWeb\View\ViewRenderer;

final class HomepageController
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly HomepageService $homepage,
        private readonly ViewRenderer $views,
        private readonly Csrf $csrf
    ) {
    }

    /** @param array<string,string> $params */
    public function index(Request $request, array $params = []): Response
    {
        return $this->render(null, null);
    }

    /** @param array<string,string> $params */
    public function save(Request $request, array $params = []): Response
    {
        try {
            $this->homepage->save(
                $request->allBody(),
                $this->actorId(),
                $request->ip(),
                $request->userAgent()
            );
            return $this->render('Ana sayfa section düzeni kaydedildi.', null);
        } catch (\InvalidArgumentException|\JsonException $exception) {
            return $this->render(null, $exception->getMessage(), 422);
        }
    }

    /** @param array<string,string> $params */
    public function reset(Request $request, array $params = []): Response
    {
        $this->homepage->reset(
            $this->actorId(),
            $request->ip(),
            $request->userAgent()
        );
        return $this->render('Ana sayfa tema varsayılanlarına döndürüldü.', null);
    }

    private function render(?string $message, ?string $error, int $status = 200): Response
    {
        return Response::html(
            $this->views->adminPage('admin.system.homepage', [
                'pageTitle' => 'Ana Sayfa Builder',
                'csrf' => $this->csrf->token(),
                'homepageState' => $this->homepage->adminState(),
                'message' => $message,
                'error' => $error,
            ]),
            $status
        );
    }

    private function actorId(): int
    {
        $id = $this->auth->currentUserId();
        if ($id === null) {
            throw new \RuntimeException('Authenticated administrator is required.');
        }
        return $id;
    }
}
