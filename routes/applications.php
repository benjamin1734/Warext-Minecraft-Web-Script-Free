<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Auth\AuthService;
use Warext\MinecraftWeb\Controllers\Admin\ApplicationController as AdminApplicationController;
use Warext\MinecraftWeb\Controllers\Web\ApplicationController as WebApplicationController;
use Warext\MinecraftWeb\Http\Middleware\AuthMiddleware;
use Warext\MinecraftWeb\Http\Middleware\CsrfMiddleware;
use Warext\MinecraftWeb\Http\Middleware\PermissionMiddleware;
use Warext\MinecraftWeb\Routing\Router;
use Warext\MinecraftWeb\Services\PermissionService;

return static function (
    Router $router,
    WebApplicationController $applications,
    AdminApplicationController $adminApplications,
    AuthMiddleware $auth,
    CsrfMiddleware $csrf,
    AuthService $authService,
    PermissionService $permissions
): void {
    $router->get('/basvurular', [$applications, 'index'], 'applications.index', [$auth]);
    $router->get('/basvurularim', [$applications, 'mine'], 'applications.mine', [$auth]);
    $router->get('/basvurularim/{id}', [$applications, 'show'], 'applications.show', [$auth]);
    $router->post('/basvurularim/{id}/yanit', [$applications, 'reply'], 'applications.reply', [$auth, $csrf]);
    $router->get('/basvurular/{slug}', [$applications, 'form'], 'applications.form', [$auth]);
    $router->post('/basvurular/{slug}', [$applications, 'submit'], 'applications.submit', [$auth, $csrf]);

    $adminAccess = new PermissionMiddleware($authService, $permissions, 'admin.access');
    $applicationManage = new PermissionMiddleware($authService, $permissions, 'applications.manage');
    $router->group(
        ['prefix' => '/admin/applications', 'middleware' => [$auth, $adminAccess, $applicationManage]],
        static function (Router $router) use ($adminApplications, $csrf): void {
            $router->get('', [$adminApplications, 'index'], 'admin.applications');
            $router->post('/forms/save', [$adminApplications, 'saveForm'], 'admin.applications.forms.save', [$csrf]);
            $router->post('/questions/save', [$adminApplications, 'saveQuestion'], 'admin.applications.questions.save', [$csrf]);
            $router->post('/submissions/{id}/review', [$adminApplications, 'review'], 'admin.applications.review', [$csrf]);
        }
    );
};
