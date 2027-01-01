<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Auth\AuthService;
use Warext\MinecraftWeb\Controllers\Admin\ContentController as AdminContentController;
use Warext\MinecraftWeb\Controllers\Web\ContentController as WebContentController;
use Warext\MinecraftWeb\Http\Middleware\AuthMiddleware;
use Warext\MinecraftWeb\Http\Middleware\CsrfMiddleware;
use Warext\MinecraftWeb\Http\Middleware\PermissionMiddleware;
use Warext\MinecraftWeb\Routing\Router;
use Warext\MinecraftWeb\Services\PermissionService;

return static function (
    Router $router,
    WebContentController $web,
    AdminContentController $admin,
    AuthMiddleware $auth,
    CsrfMiddleware $csrf,
    AuthService $authService,
    PermissionService $permissions
): void {
    $router->get('/haberler', [$web, 'index'], 'content.index');
    $router->get('/haberler/kategori/{slug}', [$web, 'category'], 'content.category');
    $router->get('/haber/{slug}', [$web, 'show'], 'content.show');
    $router->post('/haber/{id}/yorum', [$web, 'comment'], 'content.comment', [$auth, $csrf]);
    $router->post('/haber/{id}/tepki', [$web, 'react'], 'content.react', [$auth, $csrf]);
    $router->get('/duyurular', [$web, 'announcements'], 'content.announcements');
    $router->get('/duyuru/{slug}', [$web, 'announcement'], 'content.announcement');
    $router->post('/duyuru/{slug}/yorum', [$web, 'announcementComment'], 'content.announcement.comment', [$auth, $csrf]);

    $adminAccess = new PermissionMiddleware($authService, $permissions, 'admin.access');
    $manage = new PermissionMiddleware($authService, $permissions, 'content.manage');
    $router->group(
        ['prefix' => '/admin/content', 'middleware' => [$auth, $adminAccess, $manage]],
        static function (Router $router) use ($admin, $csrf): void {
            $router->get('', [$admin, 'index'], 'admin.content');
            $router->post('/categories/save', [$admin, 'saveCategory'], 'admin.content.categories.save', [$csrf]);
            $router->post('/categories/{id}/delete', [$admin, 'deleteCategory'], 'admin.content.categories.delete', [$csrf]);
            $router->post('/posts/save', [$admin, 'savePost'], 'admin.content.posts.save', [$csrf]);
            $router->post('/posts/{id}/delete', [$admin, 'deletePost'], 'admin.content.posts.delete', [$csrf]);
            $router->post('/pages/save', [$admin, 'savePage'], 'admin.content.pages.save', [$csrf]);
            $router->post('/pages/{id}/delete', [$admin, 'deletePage'], 'admin.content.pages.delete', [$csrf]);
            $router->post('/announcements/save', [$admin, 'saveAnnouncement'], 'admin.content.announcements.save', [$csrf]);
            $router->post('/announcements/{id}/delete', [$admin, 'deleteAnnouncement'], 'admin.content.announcements.delete', [$csrf]);
            $router->post('/comments/{id}/moderate', [$admin, 'moderateComment'], 'admin.content.comments.moderate', [$csrf]);
            $router->post('/comments/bulk', [$admin, 'bulkModerateComments'], 'admin.content.comments.bulk', [$csrf]);
            $router->post('/announcement-comments/{id}/moderate', [$admin, 'moderateAnnouncementComment'], 'admin.content.announcement-comments.moderate', [$csrf]);
        }
    );
};
