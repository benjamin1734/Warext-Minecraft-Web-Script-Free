<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Controllers\Admin;

use Warext\MinecraftWeb\Auth\AuthService;
use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;
use Warext\MinecraftWeb\Services\Admin\AdminOperationsService;
use Warext\MinecraftWeb\Services\PermissionService;
use Warext\MinecraftWeb\View\ViewRenderer;

final class DashboardController
{
    public function __construct(
        private readonly ViewRenderer $views,
        private readonly AdminOperationsService $operations,
        private readonly string $version,
        private readonly AuthService $auth,
        private readonly PermissionService $permissions
    ) {
    }

    /** @param array<string,string> $params */
    public function index(Request $request, array $params = []): Response
    {
        $q = trim((string) $request->query('q', ''));
        $type = trim((string) $request->query('type', 'all'));
        $status = trim((string) $request->query('status', ''));
        $trendDays = (int) $request->query('days', 7);
        if (!in_array($trendDays, [7, 30], true)) {
            $trendDays = 7;
        }
        $userId = $this->auth->currentUserId();
        $allowedTypes = [];
        if ($userId !== null) {
            if ($this->permissions->can($userId, 'users.view')) {
                $allowedTypes[] = 'users';
            }
            if ($this->permissions->can($userId, 'orders.view')) {
                $allowedTypes[] = 'orders';
            }
            if ($this->permissions->can($userId, 'store.products.view')) {
                $allowedTypes[] = 'products';
            }
            if ($this->permissions->can($userId, 'content.view')) {
                $allowedTypes[] = 'content';
            }
        }
        if ($type !== 'all' && !in_array($type, $allowedTypes, true)) {
            $type = 'all';
        }

        return Response::html(
            $this->views->adminPage('admin.dashboard', [
                'pageTitle' => 'Genel Bakış',
                'version' => $this->version,
                'q' => $q,
                'type' => $type,
                'status' => $status,
                'trendDays' => $trendDays,
                'searchTypes' => $allowedTypes,
                'adminActions' => [
                    ['label' => 'Kullanıcılar', 'url' => '/admin/users', 'permission' => 'users.view', 'icon' => 'users'],
                    ['label' => 'Siparişler', 'url' => '/admin/orders', 'permission' => 'orders.view', 'icon' => 'file-text'],
                ],
                ...$this->operations->dashboard($q, $type, $status, $allowedTypes, $trendDays),
            ])
        );
    }
}
