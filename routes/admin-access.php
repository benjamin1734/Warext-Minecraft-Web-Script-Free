<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Auth\AuthService;
use Warext\MinecraftWeb\Http\HttpException;
use Warext\MinecraftWeb\Http\Middleware\AuthMiddleware;
use Warext\MinecraftWeb\Http\Middleware\CsrfMiddleware;
use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;
use Warext\MinecraftWeb\Repositories\UserRepository;
use Warext\MinecraftWeb\Security\Csrf;
use Warext\MinecraftWeb\Services\AuditService;
use Warext\MinecraftWeb\Services\BanService;
use Warext\MinecraftWeb\Services\PermissionCatalog;
use Warext\MinecraftWeb\Services\PermissionService;
use Warext\MinecraftWeb\View\ViewRenderer;

return static function (
    $router,
    \PDO $pdo,
    AuthService $auth,
    UserRepository $users,
    PermissionService $permissions,
    BanService $bans,
    AuditService $audit,
    ViewRenderer $views,
    Csrf $csrf,
    AuthMiddleware $login,
    CsrfMiddleware $csrfMiddleware
): void {
    $isPrivilegedPermission = static function (string $key): bool {
        if ($key === 'admin.access' || $key === 'users.roles.assign' || $key === 'users.permissions.override') {
            return true;
        }
        return str_starts_with($key, 'roles.')
            || str_starts_with($key, 'settings.')
            || str_starts_with($key, 'modules.')
            || str_starts_with($key, 'updates.');
    };

    $driver = strtolower((string) $pdo->getAttribute(\PDO::ATTR_DRIVER_NAME));
    $findUserById = static function (int $targetId) use ($driver, $pdo, $users): ?array {
        if ($driver === 'mysql') {
            return $users->findById($targetId);
        }
        $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$targetId]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        return is_array($row) ? $row : null;
    };

    $renderUserPage = static function (
        array $user,
        ?string $message,
        ?string $error,
        int $status = 200
    ) use ($driver, $pdo, $views, $csrf, $permissions, $bans): Response {
        $targetId = (int) ($user['id'] ?? 0);
        $activeBan = null;
        if ($driver === 'mysql') {
            $activeBan = $bans->activeBan($targetId);
        } else {
            try {
                $stmt = $pdo->prepare('SELECT * FROM bans WHERE user_id = ? AND revoked_at IS NULL ORDER BY id DESC LIMIT 1');
                $stmt->execute([$targetId]);
                $b = $stmt->fetch(\PDO::FETCH_ASSOC);
                $activeBan = is_array($b) ? $b : null;
            } catch (\Throwable) {
                $activeBan = null;
            }
        }
        return Response::html(
            $views->adminPage('admin.user', [
                'csrf' => $csrf->token(),
                'user' => $user,
                'roles' => $permissions->rolesForUser($targetId),
                'allRoles' => $permissions->allRoles(),
                'allPermissions' => $permissions->allPermissions(),
                'permissionOverrides' => $permissions->overridesForUser($targetId),
                'activeBan' => $activeBan,
                'message' => $message,
                'error' => $error,
                'formValues' => [],
            ]),
            $status
        );
    };

    $countActiveAdmins = static function () use ($pdo): int {
        $stmt = $pdo->query(
            "SELECT COUNT(DISTINCT u.id)
             FROM users u
             JOIN user_roles ur ON ur.user_id = u.id
             JOIN roles r ON r.id = ur.role_id
             WHERE u.status = 'active'
               AND LOWER(r.role_key) IN ('administrator', 'admin')"
        );
        return (int) ($stmt !== false ? $stmt->fetchColumn() : 0);
    };

    $userHasAdminRole = static function (int $userId) use ($permissions): bool {
        foreach ($permissions->rolesForUser($userId) as $role) {
            if (in_array(strtolower((string) ($role['role_key'] ?? '')), ['administrator', 'admin'], true)) {
                return true;
            }
        }
        return false;
    };

    $requireActorPermission = static function (string $permissionKey) use ($auth, $permissions): int {
        $actorId = $auth->currentUserId();
        if ($actorId === null) {
            return 0;
        }
        if (!$permissions->can($actorId, 'admin.access') || !$permissions->can($actorId, $permissionKey)) {
            throw new HttpException(
                403,
                'Bu işlemi yapmak için gerekli izniniz yok: ' . $permissionKey,
                'permission_denied'
            );
        }
        return $actorId;
    };

    $router->post('/admin/users/{id}/roles-sync', static function (Request $request, array $params = []) use (
        $pdo,
        $findUserById,
        $permissions,
        $audit,
        $requireActorPermission,
        $renderUserPage,
        $countActiveAdmins,
        $userHasAdminRole
    ): Response {
        $actorId = $requireActorPermission('users.roles.assign');
        if ($actorId === 0) {
            return Response::redirect('/login');
        }

        $idRaw = (string) ($params['id'] ?? '');
        if (!ctype_digit($idRaw)) {
            throw new HttpException(404, 'Kullanıcı bulunamadı.', 'user_not_found');
        }
        $targetId = (int) $idRaw;
        $targetUser = $findUserById($targetId);
        if ($targetUser === null) {
            throw new HttpException(404, 'Kullanıcı bulunamadı.', 'user_not_found');
        }

        $rawRoles = $request->body('roles', []);
        $requestedKeys = [];
        if (is_array($rawRoles)) {
            foreach ($rawRoles as $rawKey) {
                if (is_string($rawKey) && trim($rawKey) !== '') {
                    $requestedKeys[] = trim($rawKey);
                }
            }
        }
        $requestedKeys = array_values(array_unique($requestedKeys));

        try {
            $roleRows = $pdo->query('SELECT id, role_key FROM roles')->fetchAll(\PDO::FETCH_ASSOC);
            $roleIdByKey = [];
            foreach ($roleRows as $row) {
                $roleIdByKey[(string) $row['role_key']] = (int) $row['id'];
            }
            foreach ($requestedKeys as $rk) {
                if (!isset($roleIdByKey[$rk])) {
                    throw new \InvalidArgumentException('Geçersiz rol seçildi: ' . $rk);
                }
            }

            $currentRoles = array_map(
                static fn (array $r): string => (string) ($r['role_key'] ?? ''),
                $permissions->rolesForUser($targetId)
            );
            sort($currentRoles);
            $sortedRequested = $requestedKeys;
            sort($sortedRequested);

            $hadAdmin = $userHasAdminRole($targetId);
            $willHaveAdmin = false;
            foreach ($requestedKeys as $rk) {
                if (in_array(strtolower($rk), ['administrator', 'admin'], true)) {
                    $willHaveAdmin = true;
                    break;
                }
            }

            if ($hadAdmin !== $willHaveAdmin && !$permissions->can($actorId, 'roles.permissions.assign_privileged')) {
                throw new HttpException(
                    403,
                    'Yönetici rolü değiştirmek için roles.permissions.assign_privileged izni gerekir.',
                    'permission_denied'
                );
            }
            if ($hadAdmin && !$willHaveAdmin && $actorId === $targetId) {
                throw new \InvalidArgumentException('Kendi yönetici rolünüzü kaldıramazsınız.');
            }
            if ($hadAdmin && !$willHaveAdmin && (string) ($targetUser['status'] ?? '') === 'active' && $countActiveAdmins() <= 1) {
                throw new \InvalidArgumentException('Son aktif yöneticinin yönetici rolü kaldırılamaz. Önce başka bir etkin yönetici ata.');
            }

            $pdo->beginTransaction();
            $pdo->prepare('DELETE FROM user_roles WHERE user_id = ?')->execute([$targetId]);
            $insert = $pdo->prepare('INSERT INTO user_roles (user_id, role_id) VALUES (?, ?)');
            foreach ($requestedKeys as $rk) {
                $insert->execute([$targetId, $roleIdByKey[$rk]]);
            }
            $audit->record(
                $actorId,
                'users.roles_sync',
                'user',
                (string) $targetId,
                $request->ip(),
                $request->userAgent(),
                ['roles' => $currentRoles],
                ['roles' => $sortedRequested]
            );
            $pdo->commit();

            $fresh = $findUserById($targetId) ?? $targetUser;
            return $renderUserPage($fresh, 'Kullanıcı rolleri güncellendi.', null, 200);
        } catch (\InvalidArgumentException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $fresh = $findUserById($targetId) ?? $targetUser;
            return $renderUserPage($fresh, null, $exception->getMessage(), 422);
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }, 'admin.users.roles.sync', [$login, $csrfMiddleware]);

    $router->post('/admin/users/{id}/permissions-batch', static function (Request $request, array $params = []) use (
        $pdo,
        $findUserById,
        $permissions,
        $audit,
        $requireActorPermission,
        $renderUserPage,
        $isPrivilegedPermission
    ): Response {
        $actorId = $requireActorPermission('users.permissions.override');
        if ($actorId === 0) {
            return Response::redirect('/login');
        }

        $idRaw = (string) ($params['id'] ?? '');
        if (!ctype_digit($idRaw)) {
            throw new HttpException(404, 'Kullanıcı bulunamadı.', 'user_not_found');
        }
        $targetId = (int) $idRaw;
        $targetUser = $findUserById($targetId);
        if ($targetUser === null) {
            throw new HttpException(404, 'Kullanıcı bulunamadı.', 'user_not_found');
        }

        $normalizeList = static function (mixed $raw): array {
            if (!is_array($raw)) {
                return [];
            }
            $out = [];
            foreach ($raw as $v) {
                if (is_string($v) && trim($v) !== '') {
                    $out[] = trim($v);
                }
            }
            return array_values(array_unique($out));
        };

        $allowKeys = $normalizeList($request->body('allow_permissions', []));
        $denyKeys = $normalizeList($request->body('deny_permissions', []));

        try {
            $overlap = array_values(array_intersect($allowKeys, $denyKeys));
            if ($overlap !== []) {
                throw new \InvalidArgumentException('Aynı izin hem İzin Ver hem de Reddet olarak işaretlenemez: ' . $overlap[0]);
            }

            $catalog = PermissionCatalog::all();
            foreach (array_merge($allowKeys, $denyKeys) as $k) {
                if (!array_key_exists($k, $catalog)) {
                    throw new \InvalidArgumentException('Bu sürümde bulunmayan bir izin seçildi: ' . $k);
                }
            }

            $permRows = $pdo->query('SELECT permission_key, id FROM permissions')->fetchAll(\PDO::FETCH_KEY_PAIR);
            $permIdByKey = is_array($permRows) ? $permRows : [];

            $driver = strtolower((string) $pdo->getAttribute(\PDO::ATTR_DRIVER_NAME));
            $insertPermission = $pdo->prepare('INSERT INTO permissions (permission_key, description) VALUES (?, ?)');
            foreach (array_merge($allowKeys, $denyKeys) as $k) {
                if (!isset($permIdByKey[$k])) {
                    $insertPermission->execute([$k, (string) ($catalog[$k] ?? '')]);
                    $permIdByKey[$k] = (int) $pdo->lastInsertId();
                }
            }

            $beforeRows = $permissions->overridesForUser($targetId);
            $beforeMap = [];
            foreach ($beforeRows as $row) {
                $beforeMap[(string) ($row['permission_key'] ?? '')] = (string) ($row['effect'] ?? '');
            }

            $afterMap = [];
            foreach ($allowKeys as $k) {
                $afterMap[$k] = 'allow';
            }
            foreach ($denyKeys as $k) {
                $afterMap[$k] = 'deny';
            }
            ksort($afterMap);

            $needsPrivileged = false;
            foreach ($afterMap as $k => $effect) {
                if ($effect === 'allow' && $isPrivilegedPermission($k) && (($beforeMap[$k] ?? '') !== 'allow')) {
                    $needsPrivileged = true;
                    break;
                }
            }
            if ($needsPrivileged && !$permissions->can($actorId, 'roles.permissions.assign_privileged')) {
                throw new HttpException(
                    403,
                    'Hassas izin istisnaları tanımlamak için roles.permissions.assign_privileged izni gerekir.',
                    'permission_denied'
                );
            }

            $pdo->beginTransaction();
            $pdo->prepare('DELETE FROM user_permissions WHERE user_id = ?')->execute([$targetId]);
            if ($driver === 'mysql') {
                $insert = $pdo->prepare('INSERT INTO user_permissions (user_id, permission_id, effect, created_at, updated_at) VALUES (?, ?, ?, UTC_TIMESTAMP(), UTC_TIMESTAMP())');
            } else {
                $insert = $pdo->prepare("INSERT INTO user_permissions (user_id, permission_id, effect) VALUES (?, ?, ?)");
            }
            foreach ($afterMap as $k => $effect) {
                $insert->execute([$targetId, (int) $permIdByKey[$k], $effect]);
            }

            $audit->record(
                $actorId,
                'users.permission_override_batch',
                'user',
                (string) $targetId,
                $request->ip(),
                $request->userAgent(),
                ['overrides' => $beforeMap],
                ['overrides' => $afterMap]
            );
            $pdo->commit();

            $fresh = $findUserById($targetId) ?? $targetUser;
            $allowCount = count($allowKeys);
            $denyCount = count($denyKeys);
            $msg = ($allowCount === 0 && $denyCount === 0)
                ? 'Tüm özel izin istisnaları temizlendi; kullanıcı rol izinlerini kullanıyor.'
                : sprintf('Özel kullanıcı izinleri kaydedildi (%d izin ver, %d reddet).', $allowCount, $denyCount);
            return $renderUserPage($fresh, $msg, null, 200);
        } catch (\InvalidArgumentException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $fresh = $findUserById($targetId) ?? $targetUser;
            return $renderUserPage($fresh, null, $exception->getMessage(), 422);
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }, 'admin.users.permissions.batch', [$login, $csrfMiddleware]);

    $router->post('/admin/roles/{id}/force-delete', static function (Request $request, array $params = []) use (
        $pdo,
        $audit,
        $requireActorPermission
    ): Response {
        $actorId = $requireActorPermission('roles.delete');
        if ($actorId === 0) {
            return Response::redirect('/login');
        }

        $idRaw = (string) ($params['id'] ?? '');
        if (!ctype_digit($idRaw) || (int) $idRaw < 1) {
            return Response::redirect('/admin/roles?error=' . rawurlencode('Rol kimliği geçersiz.') . '#role-list');
        }
        $roleId = (int) $idRaw;

        $driver = strtolower((string) $pdo->getAttribute(\PDO::ATTR_DRIVER_NAME));
        $lockClause = $driver === 'mysql' ? ' FOR UPDATE' : '';

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT id, role_key, name FROM roles WHERE id = ? LIMIT 1' . $lockClause);
            $stmt->execute([$roleId]);
            $role = $stmt->fetch(\PDO::FETCH_ASSOC);
            if (!is_array($role)) {
                throw new \InvalidArgumentException('Silinecek rol bulunamadı.');
            }
            $roleKey = (string) ($role['role_key'] ?? '');
            if (in_array(strtolower($roleKey), ['administrator', 'admin', 'member'], true)) {
                throw new \InvalidArgumentException('Sistem rolleri silinemez.');
            }

            $userStmt = $pdo->prepare('SELECT user_id FROM user_roles WHERE role_id = ?');
            $userStmt->execute([$roleId]);
            $affectedUserIds = array_map('intval', $userStmt->fetchAll(\PDO::FETCH_COLUMN));

            $memberRoleStmt = $pdo->prepare('SELECT id FROM roles WHERE role_key = ? LIMIT 1');
            $memberRoleStmt->execute(['member']);
            $memberRoleId = (int) ($memberRoleStmt->fetchColumn() ?: 0);

            $pdo->prepare('DELETE FROM user_roles WHERE role_id = ?')->execute([$roleId]);

            if ($memberRoleId > 0 && $affectedUserIds !== []) {
                $checkUserRole = $pdo->prepare('SELECT COUNT(*) FROM user_roles WHERE user_id = ?');
                $attachMember = $pdo->prepare('INSERT INTO user_roles (user_id, role_id) VALUES (?, ?)');
                foreach ($affectedUserIds as $uid) {
                    $checkUserRole->execute([$uid]);
                    if ((int) $checkUserRole->fetchColumn() === 0) {
                        $attachMember->execute([$uid, $memberRoleId]);
                    }
                }
            }

            $permKeysStmt = $pdo->prepare(
                'SELECT p.permission_key
                 FROM role_permissions rp
                 JOIN permissions p ON p.id = rp.permission_id
                 WHERE rp.role_id = ?'
            );
            $permKeysStmt->execute([$roleId]);
            $beforePerms = array_values(array_map('strval', $permKeysStmt->fetchAll(\PDO::FETCH_COLUMN)));

            $pdo->prepare('DELETE FROM role_permissions WHERE role_id = ?')->execute([$roleId]);
            $pdo->prepare('DELETE FROM roles WHERE id = ?')->execute([$roleId]);

            $audit->record(
                $actorId,
                'roles.delete',
                'role',
                (string) $roleId,
                $request->ip(),
                $request->userAgent(),
                [
                    'role_key' => $roleKey,
                    'name' => (string) ($role['name'] ?? ''),
                    'permissions' => $beforePerms,
                    'detached_user_count' => count($affectedUserIds),
                ],
                null
            );
            $pdo->commit();
            return Response::redirect('/admin/roles?saved=1#role-list');
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($exception instanceof \InvalidArgumentException) {
                return Response::redirect('/admin/roles#role-list');
            }
            throw $exception;
        }
    }, 'admin.roles.force_delete', [$login, $csrfMiddleware]);
};
