<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Auth\AuthService;
use Warext\MinecraftWeb\Controllers\Admin\DashboardController;
use Warext\MinecraftWeb\Controllers\Admin\DeliveryController;
use Warext\MinecraftWeb\Controllers\Admin\HomepageController;
use Warext\MinecraftWeb\Controllers\Admin\OrderController;
use Warext\MinecraftWeb\Controllers\Admin\PaymentController;
use Warext\MinecraftWeb\Controllers\Admin\MinecraftQueueController;
use Warext\MinecraftWeb\Controllers\Admin\MinecraftServerController;
use Warext\MinecraftWeb\Controllers\Admin\StoreCampaignController;
use Warext\MinecraftWeb\Controllers\Admin\StoreCategoryController;
use Warext\MinecraftWeb\Controllers\Admin\StoreProductController;
use Warext\MinecraftWeb\Controllers\Admin\SystemController;
use Warext\MinecraftWeb\Controllers\Admin\UpdateController;
use Warext\MinecraftWeb\Controllers\Admin\UserController;
use Warext\MinecraftWeb\Controllers\Admin\RoleController;
use Warext\MinecraftWeb\Controllers\Admin\WalletController;
use Warext\MinecraftWeb\Controllers\Admin\LanguageController;
use Warext\MinecraftWeb\Http\Middleware\AuthMiddleware;
use Warext\MinecraftWeb\Http\Middleware\CsrfMiddleware;
use Warext\MinecraftWeb\Http\Middleware\PermissionMiddleware;
use Warext\MinecraftWeb\Routing\Router;
use Warext\MinecraftWeb\Services\PermissionService;

return static function (
    Router $router,
    DashboardController $dashboard,
    UserController $users,
    RoleController $roles,
    MinecraftServerController $minecraftServers,
    MinecraftQueueController $minecraftQueue,
    StoreCategoryController $storeCategories,
    StoreProductController $storeProducts,
    StoreCampaignController $storeCampaigns,
    OrderController $orders,
    WalletController $wallet,
    PaymentController $payments,
    DeliveryController $delivery,
    SystemController $system,
    HomepageController $homepage,
    UpdateController $updates,
    AuthMiddleware $auth,
    CsrfMiddleware $csrf,
    AuthService $authService,
    PermissionService $permissions,
    LanguageController $languages
): void {    // Focused create screens run before the generic numeric detail routes.
    // Dedicated create and edit routes share the existing permission checks.
    $routeNewAdmin = new PermissionMiddleware($authService, $permissions, 'admin.access');
    $routeNewStore = new PermissionMiddleware($authService, $permissions, 'store.catalog.manage');
    $routeNewServers = new PermissionMiddleware($authService, $permissions, 'minecraft.servers.manage');
    $routeNewDelivery = new PermissionMiddleware($authService, $permissions, 'delivery.manage');
    $router->get('/admin/store/categories/new', static fn ($request, $params) => $storeCategories->index($request, $params), 'admin.store.categories.create', [$auth, $routeNewAdmin, $routeNewStore]);
    $router->get('/admin/store/products/new', static fn ($request, $params) => $storeProducts->index($request, $params), 'admin.store.products.create', [$auth, $routeNewAdmin, $routeNewStore]);
    $router->get('/admin/store/campaigns/new', static fn ($request, $params) => $storeCampaigns->index($request, $params), 'admin.store.campaigns.create', [$auth, $routeNewAdmin, $routeNewStore]);
    $router->get('/admin/minecraft/servers/new', static fn ($request, $params) => $minecraftServers->index($request, $params), 'admin.minecraft.servers.create', [$auth, $routeNewAdmin, $routeNewServers]);
    $router->get('/admin/minecraft/groups/new', static fn ($request, $params) => $minecraftServers->groups($request, $params), 'admin.minecraft.groups.create', [$auth, $routeNewAdmin, $routeNewServers]);
    $router->get('/admin/minecraft/groups/{id}/edit', static fn ($request, $params) => $minecraftServers->groups($request, $params), 'admin.minecraft.groups.edit', [$auth, $routeNewAdmin, $routeNewServers]);
    $router->get('/admin/minecraft/queue/new', static fn ($request, $params) => $minecraftQueue->index($request, $params), 'admin.minecraft.queue.create', [$auth, $routeNewAdmin, $routeNewDelivery]);
    $admin = new PermissionMiddleware($authService, $permissions, 'admin.access');
    $view = new PermissionMiddleware($authService, $permissions, 'users.view');
    $edit = new PermissionMiddleware($authService, $permissions, 'users.edit');
    $ban = new PermissionMiddleware($authService, $permissions, 'users.ban');
    $serverManage = new PermissionMiddleware(
        $authService,
        $permissions,
        'minecraft.servers.manage'
    );
$storeManage = new PermissionMiddleware(
        $authService,
        $permissions,
        'store.catalog.manage'
    );
    $orderManage = new PermissionMiddleware(
        $authService,
        $permissions,
        'orders.manage'
    );
    $walletManage = new PermissionMiddleware(
        $authService,
        $permissions,
        'wallet.manage'
    );
    $paymentManage = new PermissionMiddleware(
        $authService,
        $permissions,
        'payments.manage'
    );
    $deliveryManage = new PermissionMiddleware(
        $authService,
        $permissions,
        'delivery.manage'
    );
    $auditView = new PermissionMiddleware($authService, $permissions, 'audit.view');
    $systemManage = new PermissionMiddleware($authService, $permissions, 'system.manage');
    $settingsManage = new PermissionMiddleware($authService, $permissions, 'settings.manage');
    $themesManage = new PermissionMiddleware($authService, $permissions, 'themes.manage');
    $updatesManage = new PermissionMiddleware($authService, $permissions, 'updates.manage');
    $backupsManage = new PermissionMiddleware($authService, $permissions, 'backups.manage');
    $languageManage = new PermissionMiddleware($authService, $permissions, 'settings.languages.manage');

    $router->group(
        ['prefix' => '/admin', 'middleware' => [$auth, $admin]],
        static function (Router $router) use (
            $dashboard,
            $users,
            $roles,
            $minecraftServers,
            $minecraftQueue,
            $storeCategories,
            $storeProducts,
            $storeCampaigns,
            $orders,
            $wallet,
            $payments,
            $delivery,
            $system,
            $homepage,
            $updates,
            $csrf,
            $view,
            $edit,
            $ban,
            $serverManage,
            $storeManage,
            $orderManage,
            $walletManage,
            $paymentManage,
            $deliveryManage,
            $auditView,
            $systemManage,
            $settingsManage,
            $themesManage,
            $updatesManage,
            $backupsManage,
            $languages,
            $languageManage
        ): void {    // Focused create screens run before the generic numeric detail routes.
            $router->get('', [$dashboard, 'index'], 'admin.dashboard');
            $router->get('/audit', [$system, 'audit'], 'admin.audit', [$auditView]);
            $router->get('/logs', [$system, 'logs'], 'admin.logs', [$systemManage]);
            $router->get('/system/health', [$system, 'health'], 'admin.system.health', [$systemManage]);
            $router->get('/settings', [$system, 'settings'], 'admin.settings', [$settingsManage]);
            $router->get('/languages', [$languages, 'index'], 'admin.languages', [$languageManage]);
            $router->post('/languages', [$languages, 'install'], 'admin.languages.install', [$languageManage, $csrf]);
            $router->get('/languages/template', [$languages, 'template'], 'admin.languages.template', [$languageManage]);
            $router->post('/languages/{locale}/remove', [$languages, 'remove'], 'admin.languages.remove', [$languageManage, $csrf]);
            $router->post('/settings', [$system, 'saveSettings'], 'admin.settings.save', [$settingsManage, $csrf]);
            $router->post('/settings/module', [$system, 'setModule'], 'admin.settings.module', [$settingsManage, $csrf]);
            $router->get('/themes', [$system, 'themes'], 'admin.themes', [$themesManage]);
            $router->get('/themes/preview-image/{key}', [$system, 'themePreviewImage'], 'admin.themes.preview-image', [$themesManage]);
            $router->get('/homepage', [$homepage, 'index'], 'admin.homepage', [$settingsManage]);
            $router->post('/homepage', [$homepage, 'save'], 'admin.homepage.save', [$settingsManage, $csrf]);
            $router->post('/homepage/reset', [$homepage, 'reset'], 'admin.homepage.reset', [$settingsManage, $csrf]);
            $router->post('/themes', [$system, 'saveTheme'], 'admin.themes.save', [$themesManage, $csrf]);
            $router->post('/themes/{key}/draft', [$system, 'saveThemeDraft'], 'admin.themes.draft.save', [$themesManage, $csrf]);
            $router->post('/themes/{key}/draft/preview', [$system, 'previewThemeDraft'], 'admin.themes.draft.preview', [$themesManage, $csrf]);
            $router->post('/themes/{key}/publish', [$system, 'publishThemeDraft'], 'admin.themes.publish', [$themesManage, $csrf]);
            $router->post('/themes/{key}/draft/revert', [$system, 'revertThemeDraft'], 'admin.themes.draft.revert', [$themesManage, $csrf]);
            $router->post('/themes/{key}/settings/reset', [$system, 'resetThemeStudioSettings'], 'admin.themes.settings.reset', [$themesManage, $csrf]);
            $router->post('/themes/{key}/activate', [$system, 'activateTheme'], 'admin.themes.activate', [$themesManage, $csrf]);
            $router->post('/themes/preview', [$system, 'previewTheme'], 'admin.themes.preview', [$themesManage, $csrf]);
            $router->post('/themes/preview/clear', [$system, 'clearThemePreview'], 'admin.themes.preview.clear', [$themesManage, $csrf]);
            $router->post('/themes/{key}/package/update', [$system, 'updateThemePackage'], 'admin.themes.package.update', [$themesManage, $csrf]);
            $router->post('/themes/{key}/package/delete', [$system, 'deleteThemePackage'], 'admin.themes.package.delete', [$themesManage, $csrf]);
            $router->post('/themes/history/{id}/rollback', [$system, 'rollbackThemePackage'], 'admin.themes.package.rollback', [$themesManage, $csrf]);
            $router->get('/permissions/qa', [$system, 'permissions'], 'admin.permissions.qa', [$systemManage]);
            $router->get('/updates', [$updates, 'index'], 'admin.updates', [$updatesManage, $backupsManage]);
            $router->post('/backups/create', [$updates, 'createBackup'], 'admin.backups.create', [$backupsManage, $csrf]);
            $router->post('/updates/stage', [$updates, 'stage'], 'admin.updates.stage', [$updatesManage, $csrf]);
            $router->post('/updates/{id}/apply', [$updates, 'apply'], 'admin.updates.apply', [$updatesManage, $csrf]);
            $router->post('/updates/{id}/rollback', [$updates, 'rollback'], 'admin.updates.rollback', [$updatesManage, $csrf]);

            $router->get('/users', [$users, 'index'], 'admin.users', [$view]);
            $router->get('/roles', [$roles, 'index'], 'admin.roles', [$systemManage]);
            $router->get('/roles/new', [$roles, 'create'], 'admin.roles.create', [$systemManage]);
            $router->get('/roles/{id}', [$roles, 'edit'], 'admin.roles.edit', [$systemManage]);
            $router->post('/roles/save', [$roles, 'save'], 'admin.roles.save', [$systemManage, $csrf]);
            $router->post('/roles/bulk-permissions', [$roles, 'bulkPermissions'], 'admin.roles.bulk-permissions', [$systemManage, $csrf]);
            $router->post('/roles/{id}/delete', [$roles, 'delete'], 'admin.roles.delete', [$systemManage, $csrf]);
            $router->get('/users/{id}', [$users, 'show'], 'admin.users.show', [$view]);
            $router->post('/users/{id}/account', [$users, 'account'], 'admin.users.account', [$edit, $csrf]);
            $router->post('/users/{id}/password', [$users, 'password'], 'admin.users.password', [$edit, $csrf]);
            $router->post('/users/{id}/role', [$users, 'role'], 'admin.users.role', [$edit, $csrf]);
            $router->post('/users/{id}/permission', [$users, 'permission'], 'admin.users.permission', [$edit, $csrf]);
            $router->post('/users/{id}/ban', [$users, 'ban'], 'admin.users.ban', [$ban, $csrf]);
            $router->post('/users/{id}/unban', [$users, 'unban'], 'admin.users.unban', [$ban, $csrf]);

            $router->get('/orders', [$orders, 'index'], 'admin.orders', [$orderManage]);
            $router->get('/orders/{id}', [$orders, 'show'], 'admin.orders.show', [$orderManage]);
            $router->post('/orders/{id}/status', [$orders, 'transition'], 'admin.orders.status', [$orderManage, $csrf]);
            $router->post('/orders/{id}/retry-delivery', [$orders, 'retryDeliveryHandoff'], 'admin.orders.delivery.retry', [$orderManage, $csrf]);

            $router->get('/wallet', [$wallet, 'index'], 'admin.wallet', [$walletManage]);
            $router->post('/wallet/adjust', [$wallet, 'adjust'], 'admin.wallet.adjust', [$walletManage, $csrf]);

            $router->get('/payments', [$payments, 'index'], 'admin.payments', [$paymentManage]);
            $router->post('/payments/gateways/{gateway}', [$payments, 'saveGateway'], 'admin.payments.gateway.save', [$paymentManage, $csrf]);
            $router->get('/payments/transactions/{id}', [$payments, 'show'], 'admin.payments.show', [$paymentManage]);
            $router->post('/payments/transactions/{id}/refund', [$payments, 'refund'], 'admin.payments.refund', [$paymentManage, $csrf]);

            $router->get('/delivery', [$delivery, 'index'], 'admin.delivery', [$deliveryManage]);
            $router->post(
                '/delivery/jobs/{jobId}/retry',
                [$delivery, 'retryJob'],
                'admin.delivery.jobs.retry',
                [$deliveryManage, $csrf]
            );
            $router->post(
                '/delivery/jobs/{jobId}/cancel',
                [$delivery, 'cancelJob'],
                'admin.delivery.jobs.cancel',
                [$deliveryManage, $csrf]
            );
            $router->post(
                '/delivery/claims/{claimId}/retry',
                [$delivery, 'retryClaim'],
                'admin.delivery.claims.retry',
                [$deliveryManage, $csrf]
            );
            $router->post(
                '/delivery/claims/{claimId}/cancel',
                [$delivery, 'cancelClaim'],
                'admin.delivery.claims.cancel',
                [$deliveryManage, $csrf]
            );


            $router->get('/store/categories', [$storeCategories, 'index'], 'admin.store.categories', [$storeManage]);
            $router->post('/store/categories', [$storeCategories, 'store'], 'admin.store.categories.store', [$storeManage, $csrf]);
            $router->get('/store/categories/{id}', [$storeCategories, 'show'], 'admin.store.categories.show', [$storeManage]);
            $router->post('/store/categories/{id}', [$storeCategories, 'update'], 'admin.store.categories.update', [$storeManage, $csrf]);
            $router->post('/store/categories/{id}/delete', [$storeCategories, 'delete'], 'admin.store.categories.delete', [$storeManage, $csrf]);

            $router->get('/store/products', [$storeProducts, 'index'], 'admin.store.products', [$storeManage]);
            $router->post('/store/products', [$storeProducts, 'store'], 'admin.store.products.store', [$storeManage, $csrf]);
            $router->get('/store/products/{id}', [$storeProducts, 'show'], 'admin.store.products.show', [$storeManage]);
            $router->post('/store/products/{id}', [$storeProducts, 'update'], 'admin.store.products.update', [$storeManage, $csrf]);
            $router->post('/store/products/{id}/delete', [$storeProducts, 'delete'], 'admin.store.products.delete', [$storeManage, $csrf]);
            $router->post('/store/products/{id}/images', [$storeProducts, 'addImage'], 'admin.store.products.images.add', [$storeManage, $csrf]);
            $router->post('/store/products/{id}/images/{imageId}/delete', [$storeProducts, 'deleteImage'], 'admin.store.products.images.delete', [$storeManage, $csrf]);
            $router->post('/store/products/{id}/targets', [$storeProducts, 'syncTargets'], 'admin.store.products.targets', [$storeManage, $csrf]);
            $router->post('/store/products/{id}/commands', [$storeProducts, 'syncCommands'], 'admin.store.products.commands', [$storeManage, $csrf]);

            $router->get('/store/campaigns', [$storeCampaigns, 'index'], 'admin.store.campaigns', [$storeManage]);
            $router->post('/store/campaigns', [$storeCampaigns, 'store'], 'admin.store.campaigns.store', [$storeManage, $csrf]);
            $router->get('/store/campaigns/{id}', [$storeCampaigns, 'show'], 'admin.store.campaigns.show', [$storeManage]);
            $router->post('/store/campaigns/{id}', [$storeCampaigns, 'update'], 'admin.store.campaigns.update', [$storeManage, $csrf]);
            $router->post('/store/campaigns/{id}/products', [$storeCampaigns, 'syncProducts'], 'admin.store.campaigns.products', [$storeManage, $csrf]);
            $router->post('/store/campaigns/{id}/delete', [$storeCampaigns, 'delete'], 'admin.store.campaigns.delete', [$storeManage, $csrf]);

            $router->get(
                '/minecraft/servers',
                [$minecraftServers, 'index'],
                'admin.minecraft.servers',
                [$serverManage]
            );
            $router->get(
                '/minecraft/groups',
                [$minecraftServers, 'groups'],
                'admin.minecraft.groups',
                [$serverManage]
            );
            $router->post(
                '/minecraft/groups',
                [$minecraftServers, 'createGroup'],
                'admin.minecraft.groups.store',
                [$serverManage, $csrf]
            );
            $router->post(
                '/minecraft/groups/{id}',
                [$minecraftServers, 'updateGroup'],
                'admin.minecraft.groups.update',
                [$serverManage, $csrf]
            );
            $router->post(
                '/minecraft/servers',
                [$minecraftServers, 'store'],
                'admin.minecraft.servers.store',
                [$serverManage, $csrf]
            );
            $router->get(
                '/minecraft/servers/{id}',
                [$minecraftServers, 'show'],
                'admin.minecraft.servers.show',
                [$serverManage]
            );
            $router->post(
                '/minecraft/servers/{id}',
                [$minecraftServers, 'update'],
                'admin.minecraft.servers.update',
                [$serverManage, $csrf]
            );
            $router->post(
                '/minecraft/servers/{id}/health',
                [$minecraftServers, 'health'],
                'admin.minecraft.servers.health',
                [$serverManage, $csrf]
            );
            $router->post(
                '/minecraft/servers/{id}/delete',
                [$minecraftServers, 'delete'],
                'admin.minecraft.servers.delete',
                [$serverManage, $csrf]
            );

            $router->get(
                '/minecraft/queue',
                [$minecraftQueue, 'index'],
                'admin.minecraft.queue',
                [$serverManage]
            );
            $router->post(
                '/minecraft/queue',
                [$minecraftQueue, 'enqueue'],
                'admin.minecraft.queue.enqueue',
                [$serverManage, $csrf]
            );
            $router->post(
                '/minecraft/queue/process-next',
                [$minecraftQueue, 'processNext'],
                'admin.minecraft.queue.process',
                [$serverManage, $csrf]
            );
        }
    );
};
