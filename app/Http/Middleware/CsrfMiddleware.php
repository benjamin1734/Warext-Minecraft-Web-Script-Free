<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Http\Middleware;

use Warext\MinecraftWeb\Http\HttpException;
use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;
use Warext\MinecraftWeb\Security\Csrf;

final class CsrfMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly Csrf $csrf)
    {
    }

    public function process(Request $request, callable $next): Response
    {
        if (in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            $token = $request->header('X-CSRF-Token') ?? $request->body('_csrf');
            if (!is_string($token) || !$this->csrf->verify($token)) {
                throw new HttpException(419, 'CSRF token mismatch.', 'csrf_mismatch');
            }
        }

        return $next($request);
    }
}
