<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Controllers\Web;

use Warext\MinecraftWeb\Auth\AuthService;
use Warext\MinecraftWeb\Http\HttpException;
use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;
use Warext\MinecraftWeb\Security\Csrf;
use Warext\MinecraftWeb\Services\AuditService;
use Warext\MinecraftWeb\Services\Delivery\InventoryService;
use Warext\MinecraftWeb\View\ViewRenderer;

final class InventoryController
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly InventoryService $inventory,
        private readonly AuditService $audit,
        private readonly ViewRenderer $views,
        private readonly Csrf $csrf
    ) {
    }

    /** @param array<string,string> $params */
    public function index(Request $request, array $params = []): Response
    {
        return $this->render(null, null);
    }

    /** @param array<string,string> $params */
    public function claim(Request $request, array $params = []): Response
    {
        $userId = $this->requireUser();
        $id = $this->id($params);

        try {
            $claim = $this->inventory->claim(
                $id,
                $userId,
                (int) $request->body('quantity', 1),
                trim((string) $request->body('idempotency_key', ''))
            );
            $this->audit->record(
                $userId,
                'inventory.claim',
                'inventory_claim',
                (string) $claim['id'],
                $request->ip(),
                $request->userAgent(),
                null,
                [
                    'inventory_item_id' => $id,
                    'quantity' => (int) $claim['quantity'],
                ]
            );

            return $this->render('Envanter teslimatı kuyruğa alındı.', null);
        } catch (\Throwable $exception) {
            return $this->render(null, $exception->getMessage(), 422);
        }
    }

    private function render(
        ?string $message,
        ?string $error,
        int $status = 200
    ): Response {
        $userId = $this->requireUser();
        $items = $this->inventory->items($userId);
        $keys = [];
        foreach ($items as $item) {
            $keys[(int) $item['id']] = bin2hex(random_bytes(16));
        }

        return Response::html(
            $this->views->page('inventory.index', [
                'pageTitle' => 'Envanterim',
                'csrf' => $this->csrf->token(),
                'items' => $items,
                'claims' => $this->inventory->claims($userId),
                'claimKeys' => $keys,
                'message' => $message,
                'error' => $error,
            ]),
            $status
        );
    }

    private function requireUser(): int
    {
        $userId = $this->auth->currentUserId();
        if ($userId === null) {
            throw new HttpException(401, 'Authentication required.', 'auth_required');
        }

        return $userId;
    }

    /** @param array<string,string> $params */
    private function id(array $params): int
    {
        $raw = $params['id'] ?? '';
        if (!ctype_digit($raw) || (int) $raw <= 0) {
            throw new HttpException(404, 'Inventory item not found.', 'inventory_item_not_found');
        }

        return (int) $raw;
    }
}
