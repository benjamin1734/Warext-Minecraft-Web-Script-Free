<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Controllers\Api\ApiV1Controller;
use Warext\MinecraftWeb\Controllers\Api\DiscordSyncApiController;
use Warext\MinecraftWeb\Http\Middleware\CsrfMiddleware;
use Warext\MinecraftWeb\Routing\Router;

return static function (
    Router $router,
    ApiV1Controller $api,
    DiscordSyncApiController $discordSync,
    CsrfMiddleware $csrf
): void {
    $router->get('/api/v1/schema', [$api, 'schema'], 'api.v1.schema');
    $router->get('/api/v1/openapi.json', [$api, 'openApi'], 'api.v1.openapi');
    $router->get('/api/v1/discord/linked-users', [$discordSync, 'linkedUsers'], 'api.v1.discord.linked_users');

    $router->get('/api/v1/tokens', [$api, 'tokenIndex'], 'api.v1.tokens');
    $router->post('/api/v1/tokens', [$api, 'tokenCreate'], 'api.v1.tokens.create', [$csrf]);
    $router->post('/api/v1/tokens/{id}/revoke', [$api, 'tokenRevoke'], 'api.v1.tokens.revoke', [$csrf]);

    $router->get('/api/v1/account', [$api, 'account'], 'api.v1.account');
    $router->get('/api/v1/store/categories', [$api, 'storeCategories'], 'api.v1.store.categories');
    $router->get('/api/v1/store/products', [$api, 'storeProducts'], 'api.v1.store.products');
    $router->get('/api/v1/store/products/{slug}', [$api, 'storeProduct'], 'api.v1.store.product');
    $router->get('/api/v1/orders', [$api, 'orders'], 'api.v1.orders');
    $router->get('/api/v1/orders/{id}', [$api, 'order'], 'api.v1.order');
    $router->get('/api/v1/wallet', [$api, 'wallet'], 'api.v1.wallet');
    $router->get('/api/v1/wallet/transactions', [$api, 'walletTransactions'], 'api.v1.wallet.transactions');
    $router->get('/api/v1/news', [$api, 'news'], 'api.v1.news');
    $router->get('/api/v1/news/{slug}', [$api, 'newsItem'], 'api.v1.news.item');
    $router->get('/api/v1/servers', [$api, 'servers'], 'api.v1.servers');
};
