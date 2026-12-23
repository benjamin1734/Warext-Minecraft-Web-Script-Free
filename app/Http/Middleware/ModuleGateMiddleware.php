<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Http\Middleware;

use Warext\MinecraftWeb\Http\HttpException;
use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;

/** Enforces the admin module switch at the request boundary. */
final class ModuleGateMiddleware implements MiddlewareInterface
{
    /** @var array<string,string> */
    private const PATH_MODULES = [
        '/api' => 'api',
        '/magaza' => 'store',
        '/favoriler' => 'store',
        '/sepet' => 'store',
        '/cart' => 'store',
        '/checkout' => 'store',
        '/siparisler' => 'store',
        '/orders' => 'store',
        '/cuzdan' => 'wallet',
        '/wallet' => 'wallet',
        '/odemeler' => 'payments',
        '/payments' => 'payments',
        '/envanter' => 'inventory',
        '/inventory' => 'inventory',
        '/haberler' => 'content',
        '/haber' => 'content',
        '/duyurular' => 'content',
        '/duyuru' => 'content',
        '/sayfa' => 'content',
        '/bildirimler' => 'notifications',
        '/notifications' => 'notifications',
        '/integrations' => 'integrations',
        '/discord-role-mappings' => 'integrations',
        '/discord-bot' => 'integrations',
        '/social-login' => 'integrations',
        '/cloudflare-turnstile' => 'integrations',
        '/turnstile' => 'integrations',
        '/webhooks' => 'integrations',
        '/templates' => 'integrations',
        '/discord-roles' => 'integrations',
        '/discord-tokens' => 'integrations',
        '/deliveries' => 'integrations',
        '/mesajlar' => 'messages',
        '/messages' => 'messages',
        '/sunucu' => 'minecraft',
        '/uyeler' => 'auth',
        '/members' => 'auth',
        '/oyuncu' => 'auth',
        '/profile' => 'auth',
        '/account' => 'auth',
    ];

    /** @var array<string,string> */
    private const ADMIN_MODULES = [
        '/admin/store' => 'store',
        '/admin/users' => 'auth',
        '/admin/roles' => 'auth',
        '/admin/orders' => 'store',
        '/admin/wallet' => 'wallet',
        '/admin/payments' => 'payments',
        '/admin/delivery' => 'minecraft',
        '/admin/content' => 'content',
        '/admin/integrations' => 'integrations',
        '/admin/security' => 'integrations',
        '/admin/notifications' => 'notifications',
        '/admin/messages' => 'messages',
        '/admin/minecraft' => 'minecraft',
        '/admin/servers' => 'minecraft',
        '/admin/api' => 'api',
    ];

    public function __construct(private readonly \PDO $pdo)
    {
    }

    public function process(Request $request, callable $next): Response
    {
        $path = rtrim($request->path(), '/') ?: '/';
        $modules = $this->modulesFor($path);
        if ($modules === []) {
            return $next($request);
        }

        $statement = $this->pdo->prepare('SELECT enabled FROM modules WHERE module_key = ? LIMIT 1');
        foreach ($modules as $module) {
            $statement->execute([$module]);
            $enabled = $statement->fetchColumn();
            // Unknown modules remain available for backward compatibility; shipped keys are seeded.
            if ($enabled !== false && (int) $enabled !== 1) {
                throw new HttpException(503, 'Bu özellik yönetici tarafından geçici olarak kapatıldı.', 'module_disabled');
            }
        }

        return $next($request);
    }

    /** @return list<string> */
    private function modulesFor(string $path): array
    {
        foreach (self::ADMIN_MODULES as $prefix => $module) {
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                return [$module];
            }
        }

        // Admin login, settings, module management, health and recovery routes stay reachable.
        if (str_starts_with($path, '/admin/')) {
            return [];
        }

        $modules = [];
        foreach (self::PATH_MODULES as $prefix => $module) {
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                $modules[] = $module;
                break;
            }
        }

        if ($path === '/register' || str_starts_with($path, '/auth/')) {
            $modules[] = 'auth';
            if (str_starts_with($path, '/auth/')) {
                $modules[] = 'integrations';
            }
        }

        // API endpoints also obey the module that owns the data they expose.
        if (str_starts_with($path, '/api/v1/')) {
            $apiModule = match (true) {
                str_starts_with($path, '/api/v1/store') => 'store',
                str_starts_with($path, '/api/v1/orders') => 'store',
                str_starts_with($path, '/api/v1/wallet') => 'wallet',
                str_starts_with($path, '/api/v1/servers') => 'minecraft',
                str_starts_with($path, '/api/v1/news') => 'content',
                str_starts_with($path, '/api/v1/discord') => 'integrations',
                str_starts_with($path, '/api/v1/account') || str_starts_with($path, '/api/v1/tokens') => 'auth',
                default => null,
            };
            if ($apiModule !== null) {
                $modules[] = $apiModule;
            }
        }

        if (preg_match('#^/(?:siparisler|orders)/[0-9]+/odeme(?:/|$)#', $path) === 1
            || $path === '/cuzdan/yukle') {
            $modules[] = 'payments';
        }

        return array_values(array_unique($modules));
    }
}
