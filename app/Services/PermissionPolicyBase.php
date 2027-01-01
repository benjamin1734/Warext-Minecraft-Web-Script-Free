<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services;

use Warext\MinecraftWeb\Http\Request;

/** Resolves the free edition's registered admin routes to action permissions. */
final class PermissionPolicyBase
{
    /** @return list<string> */
    public static function required(string $legacyKey, Request $request): array
    {
        $path = $request->path();
        $method = $request->method();
        $body = $request->allBody();

        if ($legacyKey === 'admin.access') return $method === 'GET' && preg_match('~^/admin/?$~', $path) === 1 ? ['admin.access', 'admin.dashboard.view'] : ['admin.access'];
        if ($legacyKey === 'users.view') return ['users.view'];
        if ($legacyKey === 'users.edit') {
            if (preg_match('~^/admin/users/\d+/password$~', $path) === 1) return ['users.password.reset'];
            if (preg_match('~^/admin/users/\d+/role$~', $path) === 1) return ['users.roles.assign'];
            if (preg_match('~^/admin/users/\d+/permission$~', $path) === 1) return ['users.permissions.override'];
            return ['users.view']; // Account changes are checked field by field in UserController.
        }
        if ($legacyKey === 'users.ban') return [str_ends_with($path, '/unban') ? 'users.unban' : 'users.ban'];
        if ($legacyKey === 'system.manage') {
            if (str_starts_with($path, '/admin/roles')) {
                if ($method === 'GET') return ['roles.view'];
                if (str_ends_with($path, '/delete')) return ['roles.delete'];
                if (str_ends_with($path, '/bulk-permissions')) {
                    $required = ['roles.permissions.bulk_assign'];
                    $keys = $body['permission_keys'] ?? [];
                    if (is_array($keys) && self::containsPrivileged($keys)) $required[] = 'roles.permissions.assign_privileged';
                    return $required;
                }
                $required = [empty($body['role_id']) ? 'roles.create' : 'roles.edit'];
                if (!empty($body['role_id'])) $required[] = 'roles.permissions.assign';
                $selected = $body['permissions'] ?? [];
                if (is_array($selected) && $selected !== []) {
                    $required[] = 'roles.permissions.assign';
                    if (self::containsPrivileged($selected)) $required[] = 'roles.permissions.assign_privileged';
                }
                return $required;
            }
            if (str_contains($path, '/permissions/qa')) return ['permissions.catalog.view'];
            if (str_contains($path, '/logs')) return ['system.logs.view'];
            if (str_contains($path, '/system/health')) return ['system.health.view'];
        }
        if ($legacyKey === 'settings.manage') {
            if (str_starts_with($path, '/admin/homepage')) return ['homepage.manage'];
            if (str_ends_with($path, '/settings/module')) return ['modules.toggle'];
            return [$method === 'GET' ? 'settings.view' : 'settings.edit'];
        }
        if ($legacyKey === 'themes.manage') {
            if ($method === 'GET') return ['themes.view'];
            if (str_contains($path, '/publish')) return ['themes.publish'];
            if (str_contains($path, '/activate')) return ['themes.activate'];
            if (str_contains($path, '/reset') || str_contains($path, '/revert')) return ['themes.reset'];
            if (str_contains($path, '/package/') || str_contains($path, '/rollback')) return ['themes.packages.manage'];
            return ['themes.customize'];
        }
        if ($legacyKey === 'audit.view') return ['audit.view'];
        if ($legacyKey === 'updates.manage') return [$method === 'GET' ? 'updates.view' : (str_contains($path, '/rollback') ? 'updates.rollback' : 'updates.apply')];
        if ($legacyKey === 'backups.manage') return [$method === 'GET' ? 'backups.view' : 'backups.create'];
        if ($legacyKey === 'minecraft.servers.manage') {
            if (str_contains($path, '/minecraft/queue')) {
                if (str_contains($path, 'process-next')) return ['minecraft.queue.process'];
                return [$method === 'GET' ? 'minecraft.commands.view' : 'minecraft.queue.enqueue'];
            }
            if (str_contains($path, '/minecraft/groups')) {
                if ($method === 'GET') return ['minecraft.groups.view'];
                return [preg_match('~^/admin/minecraft/groups/?$~', $path) === 1 ? 'minecraft.groups.create' : 'minecraft.groups.edit'];
            }
            if (str_contains($path, '/health')) return ['minecraft.servers.test'];
            if (str_ends_with($path, '/delete')) return ['minecraft.servers.delete'];
            if ($method === 'GET') return ['minecraft.servers.view'];
            return [preg_match('~^/admin/minecraft/servers/?$~', $path) === 1 ? 'minecraft.servers.create' : 'minecraft.servers.edit'];
        }
        if ($legacyKey === 'minecraft.commands.manage') {
            if (str_contains($path, '/queue')) return [str_contains($path, 'process-next') ? 'minecraft.queue.process' : ($method === 'GET' ? 'minecraft.commands.view' : 'minecraft.queue.enqueue')];
            if (str_ends_with($path, '/delete')) return ['minecraft.commands.delete'];
            if ($method === 'GET') return ['minecraft.commands.view'];
            return [preg_match('~^/admin/minecraft/commands/?$~', $path) === 1 ? 'minecraft.commands.create' : 'minecraft.commands.edit'];
        }
        if ($legacyKey === 'store.catalog.manage') {
            if (str_contains($path, '/store/categories')) {
                if (str_ends_with($path, '/delete')) return ['store.categories.delete'];
                if ($method === 'GET') return ['store.categories.view'];
                return [preg_match('~^/admin/store/categories/?$~', $path) === 1 ? 'store.categories.create' : 'store.categories.edit'];
            }
            if (str_contains($path, '/store/products')) {
                if (str_contains($path, '/images')) return [str_ends_with($path, '/delete') ? 'store.products.images.delete' : 'store.products.images.add'];
                if (str_ends_with($path, '/delete')) return ['store.products.delete'];
                if (str_contains($path, '/targets')) return ['store.products.targets.manage'];
                if (str_contains($path, '/commands')) return ['store.products.commands.manage'];
                if ($method === 'GET') return ['store.products.view'];
                return [preg_match('~^/admin/store/products/?$~', $path) === 1 ? 'store.products.create' : 'store.products.edit'];
            }
            if (str_contains($path, '/store/campaigns')) {
                if (str_ends_with($path, '/delete')) return ['store.campaigns.delete'];
                if (str_contains($path, '/products')) return ['store.campaigns.products.manage'];
                if ($method === 'GET') return ['store.campaigns.view'];
                return [preg_match('~^/admin/store/campaigns/?$~', $path) === 1 ? 'store.campaigns.create' : 'store.campaigns.edit'];
            }
        }
        if ($legacyKey === 'orders.manage') {
            if (str_contains($path, 'retry-delivery')) return ['orders.delivery.retry'];
            return [$method === 'GET' ? 'orders.view' : 'orders.status.change'];
        }
        if ($legacyKey === 'wallet.manage') return [$method === 'GET' ? 'wallet.view' : 'wallet.adjust'];
        if ($legacyKey === 'payments.manage') {
            if (str_contains($path, '/refund')) return ['payments.refund'];
            if (str_contains($path, '/gateways')) return ['payments.gateways.manage'];
            return ['payments.view'];
        }
        if ($legacyKey === 'delivery.manage') {
            if (str_contains($path, '/claims/')) return [str_ends_with($path, '/retry') ? 'delivery.claims.retry' : 'delivery.claims.cancel'];
            if (str_contains($path, '/cancel')) return ['delivery.jobs.cancel'];
            if (str_contains($path, '/retry')) return ['delivery.jobs.retry'];
            return ['delivery.jobs.view'];
        }
        if ($legacyKey === 'content.manage') {
            if (str_contains($path, '/categories/')) return [empty($body['id']) ? 'content.categories.create' : 'content.categories.edit'];
            if (str_contains($path, '/comments/bulk')) return ['content.comments.bulk_moderate'];
            if (str_contains($path, '/comments/') || str_contains($path, '/announcement-comments/')) return ['content.comments.moderate'];
            if (str_contains($path, '/announcements/')) return [empty($body['id']) ? 'content.announcements.create' : 'content.announcements.edit'];
            if (str_contains($path, '/pages/')) return [empty($body['id']) ? 'content.pages.create' : 'content.pages.edit'];
            if (str_contains($path, '/posts/')) return [empty($body['id']) && empty($body['post_id']) ? 'content.news.create' : 'content.news.edit'];
            return ['content.view'];
        }
        if ($legacyKey === 'integrations.manage') {
            if (str_contains($path, '/deliveries/process')) return ['delivery.jobs.process'];
            if ($path === '/admin/security' || str_contains($path, 'turnstile')) return ['security.turnstile.manage'];
            if (str_contains($path, 'webhooks')) return ['integrations.webhooks.manage'];
            if (str_contains($path, 'templates')) return ['integrations.templates.manage'];
            if (str_contains($path, 'discord')) {
                if (str_contains($path, '/sync')) return ['integrations.discord.sync'];
                if (str_contains($path, 'tokens/create')) return ['integrations.discord.tokens.create'];
                if (str_contains($path, 'tokens/revoke')) return ['integrations.discord.tokens.revoke'];
                if (str_contains($path, '/test')) return ['integrations.discord.bot.test'];
                if (str_contains($path, 'role-mappings')) return ['integrations.discord.roles.manage'];
                return ['integrations.discord.manage'];
            }
            if (str_contains($path, 'social-login')) return ['integrations.social_login.manage'];
            if ($method === 'GET') return ['integrations.view'];
            return ['integrations.settings.manage'];
        }

        return [$legacyKey];
    }

    /** @param list<mixed> $keys */
    private static function containsPrivileged(array $keys): bool
    {
        foreach ($keys as $key) {
            if (is_string($key) && (
                $key === 'admin.access'
                || str_starts_with($key, 'roles.permissions.')
                || str_starts_with($key, 'permissions.')
                || str_starts_with($key, 'system.')
                || str_starts_with($key, 'settings.')
                || str_starts_with($key, 'users.permissions.')
                || str_starts_with($key, 'users.roles.')
                || str_starts_with($key, 'users.password.')
                || str_starts_with($key, 'integrations.')
                || in_array($key, ['users.ban', 'users.unban', 'payments.refund', 'wallet.adjust', 'backups.create', 'updates.apply', 'updates.rollback'], true)
            )) return true;
        }
        return false;
    }
}
