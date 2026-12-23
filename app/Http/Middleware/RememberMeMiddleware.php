<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Http\Middleware;

use Warext\MinecraftWeb\Auth\AuthService;
use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;

final class RememberMeMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly AuthService $auth
    ) {
    }

    public function process(
        Request $request,
        callable $next
    ): Response {
        $cookie = $request->cookie(
            AuthService::REMEMBER_COOKIE
        );

        $rotated = $this->auth->resumeRemember(
            $cookie,
            $request->ip(),
            $request->userAgent()
        );

        $response = $next($request);

        return $rotated !== null
            ? $response->withHeader(
                'Set-Cookie',
                $rotated
            )
            : $response;
    }
}
