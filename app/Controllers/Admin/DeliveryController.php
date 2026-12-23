<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Controllers\Admin;

use Warext\MinecraftWeb\Auth\AuthService;
use Warext\MinecraftWeb\Http\HttpException;
use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;
use Warext\MinecraftWeb\Repositories\InventoryRepository;
use Warext\MinecraftWeb\Repositories\MinecraftDeliveryQueueRepository;
use Warext\MinecraftWeb\Security\Csrf;
use Warext\MinecraftWeb\Services\AuditService;
use Warext\MinecraftWeb\Services\Delivery\DeliveryAdministrationService;
use Warext\MinecraftWeb\View\ViewRenderer;

final class DeliveryController
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly MinecraftDeliveryQueueRepository $queue,
        private readonly InventoryRepository $inventory,
        private readonly DeliveryAdministrationService $service,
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
    public function retryJob(Request $request, array $params = []): Response
    {
        return $this->jobAction($request, $params, 'retry');
    }

    /** @param array<string,string> $params */
    public function cancelJob(Request $request, array $params = []): Response
    {
        return $this->jobAction($request, $params, 'cancel');
    }

    /** @param array<string,string> $params */
    public function retryClaim(Request $request, array $params = []): Response
    {
        $id = $this->id($params, 'claimId');

        try {
            $count = $this->service->retryClaim($id);
            $this->record($request, 'delivery.claim.retry', 'inventory_claim', $id, [
                'retried_jobs' => $count,
            ]);

            return $this->render($count . ' teslimat işi yeniden kuyruğa alındı.', null);
        } catch (\Throwable $exception) {
            return $this->render(null, $exception->getMessage(), 422);
        }
    }

    /** @param array<string,string> $params */
    public function cancelClaim(Request $request, array $params = []): Response
    {
        $id = $this->id($params, 'claimId');

        try {
            $this->service->cancelClaim($id);
            $this->record($request, 'delivery.claim.cancel', 'inventory_claim', $id);

            return $this->render('Inventory claim iptal edildi ve adet envantere iade edildi.', null);
        } catch (\Throwable $exception) {
            return $this->render(null, $exception->getMessage(), 422);
        }
    }

    /** @param array<string,string> $params */
    private function jobAction(
        Request $request,
        array $params,
        string $action
    ): Response {
        $id = $this->id($params, 'jobId');

        try {
            if ($action === 'retry') {
                $this->service->retryJob($id);
                $label = 'Teslimat işi yeniden kuyruğa alındı.';
            } else {
                $this->service->cancelJob($id);
                $label = 'Teslimat işi iptal edildi.';
            }

            $this->record(
                $request,
                'delivery.job.' . $action,
                'minecraft_delivery_job',
                $id
            );

            return $this->render($label, null);
        } catch (\Throwable $exception) {
            return $this->render(null, $exception->getMessage(), 422);
        }
    }

    private function render(
        ?string $message,
        ?string $error,
        int $status = 200
    ): Response {
        return Response::html(
            $this->views->adminPage('admin.delivery.index', [
                'pageTitle' => 'Ürün Teslimatları',
                'csrf' => $this->csrf->token(),
                'jobs' => $this->queue->recent(100),
                'inventoryItems' => $this->inventory->recentItems(100),
                'claims' => $this->inventory->recentClaims(100),
                'message' => $message,
                'error' => $error,
            ]),
            $status
        );
    }

    /** @param array<string,string> $params */
    private function id(array $params, string $key): int
    {
        $raw = $params[$key] ?? '';
        if (!ctype_digit($raw) || (int) $raw <= 0) {
            throw new HttpException(404, 'Delivery resource not found.', 'delivery_not_found');
        }

        return (int) $raw;
    }

    /** @param array<string,mixed> $metadata */
    private function record(
        Request $request,
        string $action,
        string $type,
        int $id,
        array $metadata = []
    ): void {
        $this->audit->record(
            $this->auth->currentUserId(),
            $action,
            $type,
            (string) $id,
            $request->ip(),
            $request->userAgent(),
            null,
            $metadata
        );
    }
}
