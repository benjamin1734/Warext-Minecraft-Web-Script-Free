<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Controllers\Admin;

use Warext\MinecraftWeb\Auth\AuthService;
use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;
use Warext\MinecraftWeb\Security\Csrf;
use Warext\MinecraftWeb\Services\PermissionService;
use Warext\MinecraftWeb\Services\RoleManagementService;
use Warext\MinecraftWeb\View\ViewRenderer;

final class RoleController
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly PermissionService $permissions,
        private readonly RoleManagementService $roles,
        private readonly ViewRenderer $views,
        private readonly Csrf $csrf
    ) {
    }

    public function index(Request $request, array $params = []): Response
    {
        $message = $request->query('bulk') !== null
            ? 'Toplu rol izni işlemi tamamlandı.'
            : ($request->query('saved') === '1' ? 'Rol ayarları kaydedildi.' : null);
        return $this->indexPage(null, $message);
    }

    public function create(Request $request, array $params = []): Response
    {
        return $this->formPage(null, null, null);
    }

    public function edit(Request $request, array $params = []): Response
    {
        $roleId = filter_var($params['id'] ?? null, FILTER_VALIDATE_INT);
        if (!is_int($roleId) || $roleId < 1) {
            return $this->indexPage('Düzenlenecek rol bulunamadı.', null, 404);
        }
        return $this->formPage($roleId, null, null);
    }

    public function save(Request $request, array $params = []): Response
    {
        $actorId = $this->auth->currentUserId();
        if ($actorId === null) {
            return Response::redirect('/login');
        }
        $rawId = trim((string) $request->body('role_id', ''));
        $roleId = $rawId !== '' && ctype_digit($rawId) ? (int) $rawId : null;
        $values = [
            'role_id' => $rawId,
            'role_key' => trim((string) $request->body('role_key', '')),
            'name' => trim((string) $request->body('name', '')),
            'permissions' => is_array($request->body('permissions', [])) ? $request->body('permissions', []) : [],
        ];
        try {
            $this->roles->save(
                $actorId,
                $roleId,
                $values['role_key'],
                $values['name'],
                $values['permissions'],
                $request->ip(),
                $request->userAgent()
            );
            return Response::redirect('/admin/roles?saved=1#role-list');
        } catch (\InvalidArgumentException $exception) {
            return $this->formPage($roleId, $exception->getMessage(), $values, 422);
        }
    }

    public function delete(Request $request, array $params = []): Response
    {
        $actorId = $this->auth->currentUserId();
        if ($actorId === null) {
            return Response::redirect('/login');
        }
        $roleId = filter_var($params['id'] ?? null, FILTER_VALIDATE_INT);
        if (!is_int($roleId) || $roleId < 1) {
            return $this->indexPage('Rol kimliği geçersiz.', null, 422);
        }
        try {
            $this->roles->delete($actorId, $roleId, $request->ip(), $request->userAgent());
            return Response::redirect('/admin/roles?saved=1#role-list');
        } catch (\InvalidArgumentException $exception) {
            return $this->indexPage($exception->getMessage(), null, 422);
        }
    }

    public function bulkPermissions(Request $request, array $params = []): Response
    {
        $actorId = $this->auth->currentUserId();
        if ($actorId === null) {
            return Response::redirect('/login');
        }
        $roleIdsRaw = $request->body('role_ids', []);
        $permissionKeys = $request->body('permission_keys', []);
        $roleIds = is_array($roleIdsRaw)
            ? array_values(array_filter(array_map(static fn(mixed $id): int => is_scalar($id) && ctype_digit((string) $id) ? (int) $id : 0, $roleIdsRaw), static fn(int $id): bool => $id > 0))
            : [];
        $permissionKeys = is_array($permissionKeys) ? $permissionKeys : [];
        try {
            $changed = $this->roles->bulkUpdatePermissions(
                $actorId,
                $roleIds,
                $permissionKeys,
                (string) $request->body('operation', ''),
                $request->ip(),
                $request->userAgent()
            );
            return Response::redirect('/admin/roles?saved=1&bulk=' . $changed . '#bulk-permissions');
        } catch (\InvalidArgumentException $exception) {
            return $this->indexPage($exception->getMessage(), null, 422);
        }
    }

    private function indexPage(?string $error, ?string $message, int $status = 200): Response
    {
        return Response::html($this->views->adminPage('admin.roles', [
            'pageTitle' => 'Roller ve İzinler',
            'csrf' => $this->csrf->token(),
            'roles' => $this->roles->all(),
            'permissions' => $this->permissions->allPermissions(),
            'error' => $error,
            'message' => $message,
        ]), $status);
    }

    /** @param array<string,mixed>|null $values */
    private function formPage(?int $editingId, ?string $error, ?array $values, int $status = 200): Response
    {
        $editing = null;
        $selectedPermissions = [];
        if ($editingId !== null) {
            foreach ($this->roles->all() as $role) {
                if ((int) ($role['id'] ?? 0) === $editingId) {
                    $editing = $role;
                    break;
                }
            }
            if ($editing === null) {
                return $this->indexPage($error ?? 'Düzenlenecek rol bulunamadı.', null, 404);
            }
            $selectedPermissions = $this->roles->permissionsForRole($editingId);
        }
        if ($values !== null) {
            $selectedPermissions = array_values(array_filter($values['permissions'] ?? [], 'is_string'));
        }

        return Response::html($this->views->adminPage('admin.role-form', [
            'pageTitle' => $editing === null ? 'Yeni Rol Oluştur' : 'Rolü Düzenle',
            'csrf' => $this->csrf->token(),
            'permissions' => $this->permissions->allPermissions(),
            'editing' => $editing,
            'selectedPermissions' => $selectedPermissions,
            'formValues' => $values ?? [],
            'error' => $error,
        ]), $status);
    }
}
