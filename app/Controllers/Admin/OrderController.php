<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Controllers\Admin;

use Warext\MinecraftWeb\Auth\AuthService;
use Warext\MinecraftWeb\Http\HttpException;
use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;
use Warext\MinecraftWeb\Repositories\OrderRepository;
use Warext\MinecraftWeb\Security\Csrf;
use Warext\MinecraftWeb\Services\AuditService;
use Warext\MinecraftWeb\Services\Store\OrderWorkflowService;
use Warext\MinecraftWeb\View\ViewRenderer;

final class OrderController
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly OrderRepository $orders,
        private readonly OrderWorkflowService $workflow,
        private readonly AuditService $audit,
        private readonly ViewRenderer $views,
        private readonly Csrf $csrf
    ) {
    }

    /** @param array<string,string> $params */
    public function index(Request $request, array $params = []): Response
    {
        $q = trim((string) $request->query('q', ''));
        $status = trim((string) $request->query('status', ''));

        return Response::html(
            $this->views->adminPage('admin.orders.index', [
                'pageTitle' => 'Siparişler',
                'orders' => $this->orders->searchAdmin($q, $status),
                'q' => $q,
                'status' => $status,
                'csrf' => $this->csrf->token(),
            ])
        );
    }

    /** @param array<string,string> $params */
    public function show(Request $request, array $params = []): Response
    {
        return $this->renderDetail($this->id($params), null, null);
    }

    /** @param array<string,string> $params */
    public function transition(Request $request, array $params = []): Response
    {
        $id = $this->id($params);
        $to = trim((string) $request->body('status', ''));
        $note = trim((string) $request->body('note', ''));

        try {
            $this->workflow->transition(
                $id,
                $to,
                $this->auth->currentUserId(),
                $note !== '' ? $note : null
            );
            $this->audit->record(
                $this->auth->currentUserId(),
                'order.status.transition',
                'order',
                (string) $id,
                $request->ip(),
                $request->userAgent(),
                null,
                ['status' => $to]
            );

            return $this->renderDetail($id, 'Sipariş durumu güncellendi.', null);
        } catch (\Throwable $exception) {
            return $this->renderDetail($id, null, $exception->getMessage(), 422);
        }
    }

    /** @param array<string,string> $params */
    public function retryDeliveryHandoff(Request $request, array $params = []): Response
    {
        $id = $this->id($params);

        try {
            $this->workflow->retryDeliveryHandoff($id, $this->auth->currentUserId());
            $this->audit->record(
                $this->auth->currentUserId(),
                'order.delivery_handoff.retry',
                'order',
                (string) $id,
                $request->ip(),
                $request->userAgent()
            );

            return $this->renderDetail($id, 'Eksik teslimat handoff kaydı yeniden oluşturuldu.', null);
        } catch (\Throwable $exception) {
            return $this->renderDetail($id, null, $exception->getMessage(), 422);
        }
    }

    private function renderDetail(
        int $id,
        ?string $message,
        ?string $error,
        int $status = 200
    ): Response {
        $order = $this->orders->find($id);
        if ($order === null) {
            throw new HttpException(404, 'Order not found.', 'order_not_found');
        }

        return Response::html(
            $this->views->adminPage('admin.orders.show', [
                'pageTitle' => 'Sipariş ' . (string) $order['order_number'],
                'csrf' => $this->csrf->token(),
                'order' => $order,
                'items' => $this->orders->items($id),
                'history' => $this->orders->history($id),
                'handoffs' => $this->orders->handoffs($id),
                'message' => $message,
                'error' => $error,
            ]),
            $status
        );
    }

    /** @param array<string,string> $params */
    private function id(array $params): int
    {
        $value = $params['id'] ?? '';
        if (!ctype_digit($value)) {
            throw new HttpException(404, 'Order not found.', 'order_not_found');
        }

        return (int) $value;
    }
}
