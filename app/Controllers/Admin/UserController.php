<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Controllers\Admin;

use Warext\MinecraftWeb\Auth\AuthService;
use Warext\MinecraftWeb\Http\HttpException;
use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;
use Warext\MinecraftWeb\Repositories\UserRepository;
use Warext\MinecraftWeb\Security\Csrf;
use Warext\MinecraftWeb\Services\BanService;
use Warext\MinecraftWeb\Services\PermissionService;
use Warext\MinecraftWeb\Services\UserAdministrationService;
use Warext\MinecraftWeb\View\ViewRenderer;

final class UserController
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly UserRepository $users,
        private readonly PermissionService $permissions,
        private readonly BanService $bans,
        private readonly UserAdministrationService $administration,
        private readonly ViewRenderer $views,
        private readonly Csrf $csrf
    ) {
    }

    /** @param array<string,string> $params */
    public function index(
        Request $request,
        array $params = []
    ): Response {
        $q = mb_substr(trim((string) $request->query('q', '')), 0, 120);
        $status = trim((string) $request->query('status', ''));
        $allowedStatuses = ['active', 'pending_verification', 'suspended', 'disabled'];
        if ($status !== '' && !in_array($status, $allowedStatuses, true)) {
            $status = '';
        }

        $pageRaw = (string) $request->query('page', '1');
        $page = ctype_digit($pageRaw) ? max(1, (int) $pageRaw) : 1;
        $perPage = 25;
        $total = $this->users->countAdmin($q, $status);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $totalPages);

        $query = [];
        if ($q !== '') {
            $query['q'] = $q;
        }
        if ($status !== '') {
            $query['status'] = $status;
        }
        $baseUrl = '/admin/users' . ($query !== [] ? '?' . http_build_query($query) : '');

        return Response::html(
            $this->views->adminPage(
                'admin.users',
                [
                    'pageTitle' => 'Kullanıcılar',
                    'csrf' => $this->csrf->token(),
                    'users' => $this->users->searchAdmin(
                        $q,
                        $status,
                        $perPage,
                        ($page - 1) * $perPage
                    ),
                    'q' => $q,
                    'status' => $status,
                    'pagination' => [
                        'current' => $page,
                        'total' => $totalPages,
                        'count' => $total,
                        'base_url' => $baseUrl,
                    ],
                ]
            )
        );
    }

    /** @param array<string,string> $params */
    public function show(
        Request $request,
        array $params = []
    ): Response {
        $userId = $this->userId($params);
        $user = $this->users->findById($userId);

        if ($user === null) {
            throw new HttpException(
                404,
                'User not found.',
                'user_not_found'
            );
        }

        return $this->renderUser(
            $user,
            null,
            null
        );
    }

    /** @param array<string,string> $params */
    public function role(
        Request $request,
        array $params = []
    ): Response {
        return $this->mutate(
            $request,
            $params,
            function (
                int $actorId,
                int $targetId
            ) use ($request): void {
                $this->administration->setRole(
                    $actorId,
                    $targetId,
                    $this->bodyString(
                        $request,
                        'role'
                    ),
                    $this->bodyString(
                        $request,
                        'operation'
                    ) !== 'remove',
                    $request->ip(),
                    $request->userAgent()
                );
            },
            'Role updated.'
        );
    }

    /** @param array<string,string> $params */
    public function account(Request $request, array $params = []): Response
    {
        $actorId = $this->auth->currentUserId();
        $targetId = $this->userId($params);
        $before = $this->users->findById($targetId);
        if ($before === null) throw new HttpException(404, 'Kullanıcı bulunamadı.', 'user_not_found');
        $checks = [
            ['username', 'username', 'users.username.edit'],
            ['email', 'email', 'users.email.edit'],
            ['status', 'status', 'users.status.change'],
            ['email_verified', 'email_verified', 'users.email.verify'],
            ['profile_public', 'profile_public', 'users.profile.edit'],
        ];
        foreach ($checks as [$field, $column, $permission]) {
            $submitted = in_array($field, ['email_verified', 'profile_public'], true)
                ? ($this->bodyString($request, $field) === '1' ? 1 : 0)
                : trim($this->bodyString($request, $field));
            $current = in_array($field, ['email_verified', 'profile_public'], true)
                ? ((bool) ($before[$column] ?? false) ? 1 : 0)
                : trim((string) ($before[$column] ?? ''));
            if ($submitted !== $current && ($actorId === null || !$this->permissions->can($actorId, $permission))) {
                throw new HttpException(403, 'Bu hesap alanını değiştirmek için gerekli izniniz yok: ' . $permission, 'permission_denied');
            }
        }

        $formValues = [
            'username' => $this->bodyString($request, 'username'),
            'email' => $this->bodyString($request, 'email'),
            'status' => $this->bodyString($request, 'status'),
            'display_name' => $this->bodyString($request, 'display_name'),
            'email_verified' => $this->bodyString($request, 'email_verified') === '1',
            'profile_public' => $this->bodyString($request, 'profile_public') === '1',
        ];

        return $this->mutate(
            $request,
            $params,
            function (int $actorId, int $targetId) use ($request): void {
                $this->administration->updateAccount($actorId, $targetId, [
                    'username' => $this->bodyString($request, 'username'),
                    'email' => $this->bodyString($request, 'email'),
                    'status' => $this->bodyString($request, 'status'),
                    'display_name' => $this->bodyString($request, 'display_name'),
                    'minecraft_username' => $this->bodyString($request, 'minecraft_username'),
                    'email_verified' => $this->bodyString($request, 'email_verified') === '1',
                    'profile_public' => $this->bodyString($request, 'profile_public') === '1',
                ], $request->ip(), $request->userAgent());
            },
            'Hesap bilgileri güncellendi.',
            $formValues
        );
    }

    /** @param array<string,string> $params */
    public function password(Request $request, array $params = []): Response
    {
        return $this->mutate(
            $request,
            $params,
            function (int $actorId, int $targetId) use ($request): void {
                $this->administration->resetPassword(
                    $actorId,
                    $targetId,
                    $this->bodyString($request, 'new_password'),
                    $request->ip(),
                    $request->userAgent()
                );
            },
            'Şifre yenilendi; hesaptaki açık oturumlar kapatıldı.'
        );
    }

    /** @param array<string,string> $params */
    public function permission(
        Request $request,
        array $params = []
    ): Response {
        return $this->mutate(
            $request,
            $params,
            function (
                int $actorId,
                int $targetId
            ) use ($request): void {
                $effect = $this->bodyString(
                    $request,
                    'effect'
                );

                $this->administration
                    ->setPermissionOverride(
                        $actorId,
                        $targetId,
                        $this->bodyString(
                            $request,
                            'permission'
                        ),
                        $effect === 'inherit'
                            ? null
                            : $effect,
                        $request->ip(),
                        $request->userAgent()
                    );
            },
            'Permission override updated.'
        );
    }

    /** @param array<string,string> $params */
    public function ban(
        Request $request,
        array $params = []
    ): Response {
        return $this->mutate(
            $request,
            $params,
            function (
                int $actorId,
                int $targetId
            ) use ($request): void {
                $hoursRaw = $this->bodyString(
                    $request,
                    'hours'
                );
                $hours = $hoursRaw !== ''
                    ? max(1, (int) $hoursRaw)
                    : null;

                $this->administration->ban(
                    $actorId,
                    $targetId,
                    $this->bodyString(
                        $request,
                        'reason'
                    ),
                    $hours,
                    $request->ip(),
                    $request->userAgent()
                );
            },
            'User banned.'
        );
    }

    /** @param array<string,string> $params */
    public function unban(
        Request $request,
        array $params = []
    ): Response {
        return $this->mutate(
            $request,
            $params,
            function (
                int $actorId,
                int $targetId
            ) use ($request): void {
                $this->administration->unban(
                    $actorId,
                    $targetId,
                    $this->bodyString(
                        $request,
                        'reason',
                        'Administrative revoke'
                    ),
                    $request->ip(),
                    $request->userAgent()
                );
            },
            'Ban revoked.'
        );
    }

    /**
     * @param array<string,string> $params
     * @param callable(int,int):void $action
     */
    private function mutate(
        Request $request,
        array $params,
        callable $action,
        string $successMessage,
        array $formValues = []
    ): Response {
        $actorId = $this->auth->currentUserId();

        if ($actorId === null) {
            return Response::redirect('/login');
        }

        $targetId = $this->userId($params);

        try {
            $action(
                $actorId,
                $targetId
            );

            $user = $this->users->findById(
                $targetId
            );

            if ($user === null) {
                throw new HttpException(
                    404,
                    'User not found.',
                    'user_not_found'
                );
            }

            return $this->renderUser(
                $user,
                $successMessage,
                null
            );
        } catch (\InvalidArgumentException $exception) {
            $user = $this->users->findById(
                $targetId
            );

            if ($user === null) {
                throw new HttpException(
                    404,
                    'User not found.',
                    'user_not_found'
                );
            }

            return $this->renderUser(
                $user,
                null,
                $exception->getMessage(),
                422,
                $formValues
            );
        }
    }

    /**
     * @param array<string,mixed> $user
     */
    private function renderUser(
        array $user,
        ?string $message,
        ?string $error,
        int $status = 200,
        array $formValues = []
    ): Response {
        $userId = (int) $user['id'];

        return Response::html(
            $this->views->adminPage(
                'admin.user',
                [
                    'csrf' => $this->csrf->token(),
                    'user' => $user,
                    'roles' =>
                        $this->permissions
                            ->rolesForUser($userId),
                    'allRoles' =>
                        $this->permissions
                            ->allRoles(),
                    'allPermissions' =>
                        $this->permissions
                            ->allPermissions(),
                    'permissionOverrides' =>
                        $this->permissions
                            ->overridesForUser($userId),
                    'activeBan' =>
                        $this->bans
                            ->activeBan($userId),
                    'message' => $message,
                    'error' => $error,
                    'formValues' => $formValues,
                ]
            ),
            $status
        );
    }

    /** @param array<string,string> $params */
    private function userId(array $params): int
    {
        $value = $params['id'] ?? '';

        if (!ctype_digit($value)) {
            throw new HttpException(
                404,
                'User not found.',
                'user_not_found'
            );
        }

        return (int) $value;
    }

    private function bodyString(
        Request $request,
        string $key,
        string $default = ''
    ): string {
        $value = $request->body(
            $key,
            $default
        );

        return is_string($value)
            ? $value
            : $default;
    }
}
