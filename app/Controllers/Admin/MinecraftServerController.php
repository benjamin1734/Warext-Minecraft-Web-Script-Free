<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Controllers\Admin;

use Warext\MinecraftWeb\Auth\AuthService;
use Warext\MinecraftWeb\Http\HttpException;
use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;
use Warext\MinecraftWeb\Repositories\MinecraftServerRepository;
use Warext\MinecraftWeb\Security\Csrf;
use Warext\MinecraftWeb\Services\AuditService;
use Warext\MinecraftWeb\Services\Minecraft\MinecraftHealthService;
use Warext\MinecraftWeb\Services\Minecraft\MinecraftServerService;
use Warext\MinecraftWeb\Services\Minecraft\MinecraftServerGroupService;
use Warext\MinecraftWeb\View\ViewRenderer;

final class MinecraftServerController
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly MinecraftServerRepository $servers,
        private readonly MinecraftServerService $service,
        private readonly MinecraftHealthService $health,
        private readonly MinecraftServerGroupService $groupsService,
        private readonly AuditService $audit,
        private readonly ViewRenderer $views,
        private readonly Csrf $csrf
    ) {
    }

    /** @param array<string,string> $params */
    public function index(Request $request, array $params = []): Response
    {
        return Response::html(
            $this->views->adminPage('admin.minecraft.servers', [
                'pageTitle' => 'Minecraft Sunucuları',
                'csrf' => $this->csrf->token(),
                'servers' => $this->servers->all(),
                'groups' => $this->servers->groups(),
                'message' => null,
                'error' => null,
            ])
        );
    }

    /** @param array<string,string> $params */
    public function groups(Request $request, array $params = []): Response
    {
        return $this->renderGroups(null, null);
    }

    /** @param array<string,string> $params */
    public function createGroup(Request $request, array $params = []): Response
    {
        try {
            $id = $this->groupsService->create($request->allBody());
            $this->audit('minecraft.server_group.create', $id, $request, 'minecraft_server_group');

            return Response::redirect('/admin/minecraft/groups');
        } catch (\Throwable $exception) {
            return $this->renderGroups(null, $exception->getMessage(), 422);
        }
    }

    /** @param array<string,string> $params */
    public function updateGroup(Request $request, array $params = []): Response
    {
        $id = $params['id'] ?? '';
        if (!ctype_digit($id)) {
            throw new HttpException(404, 'Minecraft server group not found.', 'minecraft_group_not_found');
        }

        try {
            $this->groupsService->update((int) $id, $request->allBody());
            $this->audit('minecraft.server_group.update', (int) $id, $request, 'minecraft_server_group');

            return $this->renderGroups('Oyun grubu güncellendi.', null);
        } catch (\Throwable $exception) {
            return $this->renderGroups(null, $exception->getMessage(), 422);
        }
    }

    /** @param array<string,string> $params */
    public function store(Request $request, array $params = []): Response
    {
        try {
            $id = $this->service->create($request->allBody());
            $this->audit('minecraft.server.create', $id, $request);

            return Response::redirect('/admin/minecraft/servers/' . $id);
        } catch (\Throwable $exception) {
            return $this->indexWithError($exception->getMessage(), 422);
        }
    }

    /** @param array<string,string> $params */
    public function show(Request $request, array $params = []): Response
    {
        $server = $this->requireServer($params);

        return Response::html(
            $this->views->adminPage('admin.minecraft.server', [
                'pageTitle' => 'Sunucu: ' . (string) $server['name'],
                'csrf' => $this->csrf->token(),
                'server' => $server,
                'groups' => $this->servers->groups(),
                'message' => null,
                'error' => null,
                'healthResult' => null,
            ])
        );
    }

    /** @param array<string,string> $params */
    public function update(Request $request, array $params = []): Response
    {
        $server = $this->requireServer($params);
        $id = (int) $server['id'];

        try {
            $this->service->update($id, $request->allBody());
            $this->audit('minecraft.server.update', $id, $request);

            return $this->renderDetail($id, 'Sunucu güncellendi.', null, null);
        } catch (\Throwable $exception) {
            return $this->renderDetail($id, null, $exception->getMessage(), null, 422);
        }
    }

    /** @param array<string,string> $params */
    public function delete(Request $request, array $params = []): Response
    {
        $server = $this->requireServer($params);
        $id = (int) $server['id'];

        try {
            $this->service->delete($id);
            $this->audit('minecraft.server.delete', $id, $request);

            return Response::redirect('/admin/minecraft/servers');
        } catch (\Throwable $exception) {
            return $this->renderDetail($id, null, $exception->getMessage(), null, 422);
        }
    }

    /** @param array<string,string> $params */
    public function health(Request $request, array $params = []): Response
    {
        $server = $this->requireServer($params);
        $id = (int) $server['id'];

        try {
            $result = $this->health->check($id);
            $this->audit('minecraft.server.health', $id, $request);

            return $this->renderDetail(
                $id,
                $result['status'] === 'online' ? 'Sunucu bağlantısı başarılı.' : null,
                $result['error'],
                $result
            );
        } catch (\Throwable $exception) {
            return $this->renderDetail($id, null, $exception->getMessage(), null, 422);
        }
    }

    /** @param array<string,string> $params
     *  @return array<string,mixed>
     */
    private function requireServer(array $params): array
    {
        $id = $params['id'] ?? '';
        if (!ctype_digit($id)) {
            throw new HttpException(404, 'Minecraft server not found.', 'minecraft_server_not_found');
        }

        $server = $this->servers->find((int) $id);
        if ($server === null) {
            throw new HttpException(404, 'Minecraft server not found.', 'minecraft_server_not_found');
        }

        return $server;
    }

    /** @param array<string,mixed>|null $health */
    private function renderDetail(
        int $id,
        ?string $message,
        ?string $error,
        ?array $health,
        int $status = 200
    ): Response {
        $server = $this->servers->find($id);
        if ($server === null) {
            throw new HttpException(404, 'Minecraft server not found.', 'minecraft_server_not_found');
        }

        return Response::html(
            $this->views->adminPage('admin.minecraft.server', [
                'pageTitle' => 'Sunucu: ' . (string) $server['name'],
                'csrf' => $this->csrf->token(),
                'server' => $server,
                'groups' => $this->servers->groups(),
                'message' => $message,
                'error' => $error,
                'healthResult' => $health,
            ]),
            $status
        );
    }

    private function indexWithError(string $error, int $status): Response
    {
        return Response::html(
            $this->views->adminPage('admin.minecraft.servers', [
                'pageTitle' => 'Minecraft Sunucuları',
                'csrf' => $this->csrf->token(),
                'servers' => $this->servers->all(),
                'groups' => $this->servers->groups(),
                'message' => null,
                'error' => $error,
            ]),
            $status
        );
    }

    private function renderGroups(
        ?string $message,
        ?string $error,
        int $status = 200
    ): Response {
        return Response::html(
            $this->views->adminPage('admin.minecraft.groups', [
                'pageTitle' => 'Minecraft Oyun Grupları',
                'csrf' => $this->csrf->token(),
                'groups' => $this->servers->groups(),
                'message' => $message,
                'error' => $error,
            ]),
            $status
        );
    }

    private function audit(
        string $action,
        int $targetId,
        Request $request,
        string $resource = 'minecraft_server'
    ): void
    {
        $this->audit->record(
            $this->auth->currentUserId(),
            $action,
            $resource,
            (string) $targetId,
            $request->ip(),
            $request->userAgent()
        );
    }
}
