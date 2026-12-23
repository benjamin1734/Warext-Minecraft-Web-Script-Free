<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Controllers\Admin;

use Warext\MinecraftWeb\Auth\AuthService;
use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;
use Warext\MinecraftWeb\Repositories\MinecraftDeliveryQueueRepository;
use Warext\MinecraftWeb\Repositories\MinecraftServerRepository;
use Warext\MinecraftWeb\Security\Csrf;
use Warext\MinecraftWeb\Services\AuditService;
use Warext\MinecraftWeb\Services\Minecraft\MinecraftDeliveryQueueService;
use Warext\MinecraftWeb\View\ViewRenderer;

final class MinecraftQueueController
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly MinecraftDeliveryQueueRepository $queue,
        private readonly MinecraftDeliveryQueueService $service,
        private readonly MinecraftServerRepository $servers,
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
    public function enqueue(Request $request, array $params = []): Response
    {
        try {
            $payload = json_decode(
                (string) $request->body('payload_json', '{}'),
                true,
                32,
                JSON_THROW_ON_ERROR
            );
            if (!is_array($payload)) {
                throw new \InvalidArgumentException('Payload must be a JSON object.');
            }

            $jobId = $this->service->enqueue(
                (int) $request->body('server_id', 0),
                trim((string) $request->body('command_text', '')),
                trim((string) $request->body('idempotency_key', '')),
                $payload,
                (int) $request->body('max_attempts', 3)
            );

            $this->audit->record(
                $this->auth->currentUserId(),
                'minecraft.queue.enqueue',
                'minecraft_delivery_job',
                (string) $jobId,
                $request->ip(),
                $request->userAgent()
            );

            return $this->render('Teslimat işi kuyruğa eklendi.', null);
        } catch (\Throwable $exception) {
            return $this->render(null, $exception->getMessage(), 422);
        }
    }

    /** @param array<string,string> $params */
    public function processNext(Request $request, array $params = []): Response
    {
        try {
            $processed = $this->service->processNext();
            $this->audit->record(
                $this->auth->currentUserId(),
                'minecraft.queue.process_next',
                'minecraft_delivery_queue',
                null,
                $request->ip(),
                $request->userAgent()
            );

            return $this->render(
                $processed ? 'Bir kuyruk işi işlendi.' : 'İşlenecek hazır kuyruk işi yok.',
                null
            );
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
            $this->views->adminPage('admin.minecraft.queue', [
                'pageTitle' => 'Minecraft Teslimat Kuyruğu',
                'csrf' => $this->csrf->token(),
                'jobs' => $this->queue->recent(),
                'servers' => $this->servers->all(),
                'message' => $message,
                'error' => $error,
            ]),
            $status
        );
    }
}
