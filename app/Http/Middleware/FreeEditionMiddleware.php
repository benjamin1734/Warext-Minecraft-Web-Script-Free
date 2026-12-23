<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Http\Middleware;

use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;

/** Routes paid-only modules to the edition overview in the free distribution. */
final class FreeEditionMiddleware implements MiddlewareInterface
{
    /** @var array<string,string> */
    private const PAID_PREFIXES = [
        '/admin/forum' => 'forum',
        '/forum' => 'forum',
        '/oneriler' => 'forum',
        '/admin/support' => 'support',
        '/support' => 'support',
        '/destek' => 'support',
        '/yardim-merkezi' => 'support',
        '/help-center' => 'support',
        '/admin/gamification' => 'rewards',
        '/oyunlar' => 'rewards',
        '/oy' => 'rewards',
        '/admin/votes' => 'rewards',
        '/admin/coupons' => 'coupons',
        '/sepet/kupon' => 'coupons',
        '/admin/minecraft/commands' => 'command-templates',
        '/admin/minecraft/activity' => 'player-activity',
        '/oyuncu-etkinligi' => 'player-activity',
        '/admin/integrations/authme' => 'authme',
        '/admin/integrations/luckperms' => 'luckperms',
        '/admin/wallet/gift-cards' => 'gift-cards',
        '/cuzdan/hediye-karti' => 'gift-cards',
        '/admin/wallet/bonus' => 'rewards',
        '/cuzdan/transfer' => 'wallet-transfers',
    ];

    public function process(Request $request, callable $next): Response
    {
        $path = rtrim($request->path(), '/') ?: '/';
        foreach (self::PAID_PREFIXES as $prefix => $feature) {
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                return Response::redirect('/pro?feature=' . rawurlencode($feature));
            }
        }

        return $next($request);
    }
}
