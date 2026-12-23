<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Http\Middleware;

use Warext\MinecraftWeb\Auth\AuthService;
use Warext\MinecraftWeb\Http\HttpException;
use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;

final class AuthMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly AuthService $auth
    ) {
    }

    public function process(
        Request $request,
        callable $next
    ): Response {
        $user = $this->auth->currentUser();

        if ($user === null) {
            $target = $request->path();
            $query = $request->server('QUERY_STRING', '');
            if (is_string($query) && $query !== '') {
                $target .= '?' . $query;
            }
            return Response::redirect('/login?return_to=' . rawurlencode($target));
        }

        if ($this->auth->currentUserBanned()) {
            throw new HttpException(
                403,
                'Bu hesap şu anda kısıtlı.',
                'account_banned'
            );
        }

        return $next($request);
    }
}
