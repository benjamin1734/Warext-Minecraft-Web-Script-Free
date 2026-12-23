<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Http\Middleware;

use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;

final class SecureHeadersMiddleware implements MiddlewareInterface
{
    public function process(Request $request, callable $next): Response
    {
        return $next($request)
            ->withHeader('X-Content-Type-Options', 'nosniff')
            ->withHeader('X-Frame-Options', 'SAMEORIGIN')
            ->withHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->withHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()')
            ->withHeader('Cross-Origin-Opener-Policy', 'same-origin-allow-popups')
            ->withHeader('Cross-Origin-Resource-Policy', 'same-site')
            ->withHeader('X-Permitted-Cross-Domain-Policies', 'none')
            ->withHeader(
                'Content-Security-Policy',
                "default-src 'self'; base-uri 'self'; object-src 'none'; "
                . "frame-ancestors 'self'; form-action 'self'; "
                . "script-src 'self' 'unsafe-inline' https://challenges.cloudflare.com; "
                . "style-src 'self' 'unsafe-inline'; "
                . "img-src 'self' https: data:; font-src 'self' data:; "
                . "connect-src 'self' https:; frame-src https:"
            );
    }
}
