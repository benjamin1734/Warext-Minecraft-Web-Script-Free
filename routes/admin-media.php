<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Auth\AuthService;
use Warext\MinecraftWeb\Controllers\Web\EditorMediaController;
use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;
use Warext\MinecraftWeb\Http\Middleware\AuthMiddleware;
use Warext\MinecraftWeb\Http\Middleware\CsrfMiddleware;
use Warext\MinecraftWeb\Routing\Router;
use Warext\MinecraftWeb\Services\PermissionService;

return static function (Router $router, AuthService $auth, PermissionService $permissions, AuthMiddleware $login, CsrfMiddleware $csrf, string $basePath): void {
    $upload = new EditorMediaController($auth, $basePath);
    $router->post('/admin/media/upload', static function (Request $request) use ($auth, $permissions, $upload): Response {
        $id = $auth->currentUserId();
        if ($id === null || !$permissions->can($id, 'admin.access')) {
            return Response::json(['success' => false, 'error' => 'Yönetim erişimi gerekli.'], 403);
        }
        $allowed = false;
        foreach (['themes.customize','homepage.manage','settings.edit','content.news.create','content.news.edit','content.announcements.create','content.pages.edit','store.products.create','store.products.edit','store.categories.create','store.categories.edit','forum.sections.manage','forum.posts.moderate'] as $key) {
            if ($permissions->can($id, $key)) { $allowed = true; break; }
        }
        if (!$allowed) return Response::json(['success' => false, 'error' => 'Görsel yükleme izniniz yok.'], 403);
        return $upload->upload($request);
    }, 'admin.media.upload', [$login, $csrf]);
};