<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Controllers\Web\DirectMessageController;
use Warext\MinecraftWeb\Http\Middleware\AuthMiddleware;
use Warext\MinecraftWeb\Http\Middleware\CsrfMiddleware;
use Warext\MinecraftWeb\Routing\Router;

return static function (
    Router $router,
    DirectMessageController $messages,
    AuthMiddleware $auth,
    CsrfMiddleware $csrf
): void {
    $router->get('/mesajlar', [$messages, 'index'], 'messages.index', [$auth]);
    $router->post('/mesajlar/yeni', [$messages, 'start'], 'messages.start', [$auth, $csrf]);
    $router->get('/mesajlar/{id}', [$messages, 'show'], 'messages.show', [$auth]);
    $router->post('/mesajlar/{id}/gonder', [$messages, 'send'], 'messages.send', [$auth, $csrf]);
};
