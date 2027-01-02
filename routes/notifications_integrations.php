<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Auth\AuthService;
use Warext\MinecraftWeb\Controllers\Admin\IntegrationController as AdminIntegrationController;
use Warext\MinecraftWeb\Controllers\Web\NotificationController;
use Warext\MinecraftWeb\Http\Middleware\AuthMiddleware;
use Warext\MinecraftWeb\Http\Middleware\CsrfMiddleware;
use Warext\MinecraftWeb\Http\Middleware\PermissionMiddleware;
use Warext\MinecraftWeb\Routing\Router;
use Warext\MinecraftWeb\Services\PermissionService;

return static function (
    Router $router,
    NotificationController $notifications,
    AdminIntegrationController $adminIntegrations,
    AuthMiddleware $auth,
    CsrfMiddleware $csrf,
    AuthService $authService,
    PermissionService $permissions
): void {
    $router->get('/bildirimler', [$notifications, 'index'], 'notifications.index', [$auth]);
    $router->get('/notifications', [$notifications, 'index'], 'notifications.index.alias', [$auth]);
    $router->post('/bildirimler/{id}/oku', [$notifications, 'markRead'], 'notifications.read', [$auth, $csrf]);
    $router->post('/bildirimler/tumunu-oku', [$notifications, 'markAllRead'], 'notifications.read_all', [$auth, $csrf]);
    $router->post('/notifications/{id}/read', [$notifications, 'markRead'], 'notifications.read.alias', [$auth, $csrf]);
    $router->post('/notifications/read-all', [$notifications, 'markAllRead'], 'notifications.read_all.alias', [$auth, $csrf]);
    $router->post('/bildirimler/tercihler', [$notifications, 'savePreferences'], 'notifications.preferences', [$auth, $csrf]);
    $router->post('/notifications/preferences', [$notifications, 'savePreferences'], 'notifications.preferences.alias', [$auth, $csrf]);

    $adminAccess = new PermissionMiddleware($authService, $permissions, 'admin.access');
    $integrationManage = new PermissionMiddleware($authService, $permissions, 'integrations.manage');

    $router->group(
        ['prefix' => '/admin/security', 'middleware' => [$auth, $adminAccess, $integrationManage]],
        static function (Router $router) use ($adminIntegrations, $csrf): void {
            $router->get('', [$adminIntegrations, 'security'], 'admin.security');
            $router->post('/turnstile/save', [$adminIntegrations, 'saveTurnstileConfiguration'], 'admin.security.turnstile.save', [$csrf]);
        }
    );

    $router->group(
        ['prefix' => '/admin/integrations', 'middleware' => [$auth, $adminAccess, $integrationManage]],
        static function (Router $router) use ($adminIntegrations, $csrf): void {
            $router->get('', [$adminIntegrations, 'index'], 'admin.integrations');
            $router->post('/webhooks/save', [$adminIntegrations, 'saveWebhook'], 'admin.integrations.webhooks.save', [$csrf]);
            $router->post('/templates/save', [$adminIntegrations, 'saveTemplate'], 'admin.integrations.templates.save', [$csrf]);
            $router->post('/discord-role-mappings/save', [$adminIntegrations, 'saveDiscordRoleMappings'], 'admin.integrations.discord_role_mappings.save', [$csrf]);
            $router->post('/discord-bot/save', [$adminIntegrations, 'saveDiscordBotConfiguration'], 'admin.integrations.discord_bot.save', [$csrf]);
            $router->post('/social-login/save', [$adminIntegrations, 'saveSocialLoginConfiguration'], 'admin.integrations.social_login.save', [$csrf]);
            $router->post('/cloudflare-turnstile/save', [$adminIntegrations, 'saveTurnstileConfiguration'], 'admin.integrations.cloudflare_turnstile.save', [$csrf]);
            $router->post('/discord-bot/test', [$adminIntegrations, 'testDiscordBotConnection'], 'admin.integrations.discord_bot.test', [$csrf]);
            $router->post('/discord-roles/sync', [$adminIntegrations, 'synchronizeDiscordRoles'], 'admin.integrations.discord_roles.sync', [$csrf]);
            $router->post('/discord-tokens/create', [$adminIntegrations, 'createDiscordSyncToken'], 'admin.integrations.discord_tokens.create', [$csrf]);
            $router->post('/discord-tokens/revoke', [$adminIntegrations, 'revokeDiscordSyncToken'], 'admin.integrations.discord_tokens.revoke', [$csrf]);
            $router->post('/deliveries/process', [$adminIntegrations, 'process'], 'admin.integrations.deliveries.process', [$csrf]);
            $router->post('/smtp-mail/save', [$adminIntegrations, 'saveSmtpConfiguration'], 'admin.integrations.smtp_mail.save', [$csrf]);
            $router->post('/smtp-mail/test', [$adminIntegrations, 'testSmtpConnection'], 'admin.integrations.smtp_mail.test', [$csrf]);
        }
    );
};
