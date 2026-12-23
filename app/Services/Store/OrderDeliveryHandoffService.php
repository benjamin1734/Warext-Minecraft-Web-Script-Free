<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Store;

use Warext\MinecraftWeb\Repositories\OrderRepository;
use Warext\MinecraftWeb\Services\Delivery\DeliveryCoordinatorService;
use Warext\MinecraftWeb\Services\Minecraft\MinecraftDeliveryQueueService;

final class OrderDeliveryHandoffService
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly MinecraftDeliveryQueueService $queue,
        private readonly ?DeliveryCoordinatorService $coordinator = null
    ) {
    }

    /** @param array<string,mixed> $order */
    public function handoff(array $order): void
    {
        if ($this->coordinator !== null) {
            $this->coordinator->dispatchPaidOrder($order);
            return;
        }

        $username = trim((string) ($order['minecraft_username_snapshot'] ?? ''));

        foreach ($this->orders->items((int) $order['id']) as $item) {
            $targets = $this->decodeList((string) $item['server_targets_snapshot']);
            $commands = $this->decodeList((string) $item['commands_snapshot']);

            if ($targets === [] || $commands === []) {
                continue;
            }

            if ($username === '') {
                throw new \RuntimeException('Minecraft username is required for delivery handoff.');
            }

            foreach ($targets as $target) {
                foreach ($commands as $command) {
                    $serverId = (int) ($target['id'] ?? 0);
                    $commandText = trim((string) ($command['command_text'] ?? ''));
                    if ($serverId <= 0 || $commandText === '') {
                        throw new \RuntimeException('Order delivery snapshot is invalid.');
                    }

                    $key = sprintf(
                        'order:%s:item:%d:server:%d:command:%s',
                        (string) $order['public_id'],
                        (int) $item['id'],
                        $serverId,
                        substr(hash('sha256', $commandText), 0, 16)
                    );

                    $jobId = $this->queue->enqueue(
                        $serverId,
                        $commandText,
                        $key,
                        ['username' => $username]
                    );

                    $this->orders->addHandoff(
                        (int) $order['id'],
                        (int) $item['id'],
                        $serverId,
                        $commandText,
                        $key,
                        $jobId
                    );
                }
            }
        }

        $this->orders->markDeliveryHandoff((int) $order['id']);
    }

    /** @return list<array<string,mixed>> */
    private function decodeList(string $json): array
    {
        try {
            $value = json_decode($json, true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new \RuntimeException('Order delivery snapshot is invalid.', 0, $exception);
        }

        if (!is_array($value)) {
            throw new \RuntimeException('Order delivery snapshot is invalid.');
        }

        return array_values(array_filter($value, 'is_array'));
    }
}
