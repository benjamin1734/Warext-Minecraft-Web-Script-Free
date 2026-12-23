<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Http\Middleware;

use Warext\MinecraftWeb\Auth\AuthService;
use Warext\MinecraftWeb\Http\HttpException;
use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;
use Warext\MinecraftWeb\Services\PermissionService;
use Warext\MinecraftWeb\Services\PermissionPolicy;

final class PermissionMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly PermissionService $permissions,
        private readonly string $permission
    ) {
    }

    public function process(
        Request $request,
        callable $next
    ): Response {
        $userId = $this->auth->currentUserId();

        if ($userId === null) {
            $target = $request->path();
            $query = $request->server('QUERY_STRING', '');
            if (is_string($query) && $query !== '') {
                $target .= '?' . $query;
            }
            return Response::redirect('/login?return_to=' . rawurlencode($target));
        }

        $requiredPermissions = PermissionPolicy::required($this->permission, $request);
        foreach ($requiredPermissions as $requiredPermission) {
            if ($this->permissions->can($userId, $requiredPermission)) {
                continue;
            }
            throw new HttpException(
                403,
                'Bu işlemi yapmak için gerekli izniniz yok: ' . $requiredPermission,
                'permission_denied'
            );
        }

        return $next($request);
    }
}
