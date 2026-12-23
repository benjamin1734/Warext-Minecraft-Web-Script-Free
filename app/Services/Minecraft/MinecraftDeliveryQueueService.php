<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Minecraft;

use Warext\MinecraftWeb\Domain\Minecraft\MinecraftConnectorInterface;
use Warext\MinecraftWeb\Domain\Minecraft\ServerConnection;
use Warext\MinecraftWeb\Repositories\MinecraftDeliveryQueueRepository;
use Warext\MinecraftWeb\Repositories\MinecraftServerRepository;
use Warext\MinecraftWeb\Security\AppKeyCipher;

final class MinecraftDeliveryQueueService
{
    public function __construct(
        private readonly MinecraftDeliveryQueueRepository $queue,
        private readonly MinecraftServerRepository $servers,
        private readonly MinecraftCommandRenderer $renderer,
        private readonly AppKeyCipher $cipher,
        private readonly MinecraftConnectorInterface $connector
    ) {
    }

    /** @param array<string,mixed> $payload */
    public function enqueue(
        int $serverId,
        string $commandText,
        string $idempotencyKey,
        array $payload,
        int $maxAttempts = 3
    ): int {
        if ($this->servers->find($serverId) === null) {
            throw new \InvalidArgumentException('Minecraft server not found.');
        }
        if ($commandText === '' || strlen($commandText) > 1000) {
            throw new \InvalidArgumentException('Delivery command is invalid.');
        }
        if (
            $idempotencyKey === ''
            || strlen($idempotencyKey) > 190
            || preg_match('/[\x00-\x1F\x7F]/', $idempotencyKey) === 1
        ) {
            throw new \InvalidArgumentException('Idempotency key is invalid.');
        }

        return $this->queue->enqueue(
            $serverId,
            $commandText,
            $idempotencyKey,
            $payload,
            $maxAttempts
        );
    }

    public function processNext(): bool
    {
        $job = $this->queue->claimNext();

        if ($job === null) {
            return false;
        }

        $jobId = (int) $job['id'];
        $attemptNo = (int) $job['attempts'] + 1;
        $maxAttempts = (int) $job['max_attempts'];
        $server = $this->servers->find((int) $job['server_id']);
        if ($server === null) {
            $this->queue->fail(
                $jobId,
                $attemptNo,
                $maxAttempts,
                hash('sha256', ''),
                null,
                0,
                'Delivery dependency not found.'
            );
            return true;
        }

        try {
            $payload = json_decode((string) $job['payload'], true, 32, JSON_THROW_ON_ERROR);
            if (!is_array($payload)) {
                throw new \RuntimeException('Delivery payload is invalid.');
            }

            $command = $this->renderer->render(
                (string) $job['command_text'],
                $payload
            );
            $hash = hash('sha256', $command);

            $connection = new ServerConnection(
                (string) $server['host'],
                (int) $server['rcon_port'],
                $this->cipher->decrypt(
                    (string) $server['rcon_password_encrypted'],
                    'warext:minecraft:rcon:v1'
                ),
                (int) $server['timeout_ms'],
                (string) ($server['provider'] ?? 'rcon')
            );

            $result = $this->connector->execute($connection, $command);

            if ($result->success) {
                $this->queue->complete(
                    $jobId,
                    $attemptNo,
                    $hash,
                    $result->response,
                    $result->durationMs
                );
            } else {
                $this->queue->fail(
                    $jobId,
                    $attemptNo,
                    $maxAttempts,
                    $hash,
                    $result->response,
                    $result->durationMs,
                    $result->error ?? 'Minecraft command failed.'
                );
            }
        } catch (\Throwable $exception) {
            $this->queue->fail(
                $jobId,
                $attemptNo,
                $maxAttempts,
                hash('sha256', ''),
                null,
                0,
                mb_substr($exception->getMessage(), 0, 500)
            );
        }

        return true;
    }
}
