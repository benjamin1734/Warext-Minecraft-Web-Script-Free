<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Delivery;

use Warext\MinecraftWeb\Repositories\InventoryRepository;
use Warext\MinecraftWeb\Repositories\OrderRepository;
use Warext\MinecraftWeb\Services\Minecraft\MinecraftDeliveryQueueService;

final class DeliveryCoordinatorService
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly InventoryRepository $inventory,
        private readonly MinecraftDeliveryQueueService $queue
    ) {
    }

    /** @param array<string,mixed> $order */
    public function dispatchPaidOrder(array $order): void
    {
        $username = trim((string) ($order['minecraft_username_snapshot'] ?? ''));

        foreach ($this->orders->items((int) $order['id']) as $item) {
            $mode = $this->deliveryMode($item);

            if ($mode === 'inventory') {
                $snapshot = $this->productSnapshot($item);
                $expiryDays = isset($snapshot['inventory_expiry_days'])
                    ? (int) $snapshot['inventory_expiry_days']
                    : 0;
                $expiresAt = $expiryDays > 0
                    ? gmdate('Y-m-d H:i:s', time() + ($expiryDays * 86400))
                    : null;

                $this->inventory->grantFromOrderItem(
                    (int) $order['user_id'],
                    (int) $order['id'],
                    (int) $item['id'],
                    (string) $item['product_public_id_snapshot'],
                    (string) $item['product_name_snapshot'],
                    $item['sku_snapshot'] !== null ? (string) $item['sku_snapshot'] : null,
                    (string) $item['product_snapshot'],
                    (string) $item['server_targets_snapshot'],
                    (string) $item['commands_snapshot'],
                    (int) $item['quantity'],
                    $expiresAt
                );
                continue;
            }

            if ($username === '') {
                throw new \RuntimeException(
                    'Minecraft username is required for direct product delivery.'
                );
            }

            $this->enqueueMinecraftItem($order, $item, $username);
        }

        $this->orders->markDeliveryHandoff((int) $order['id']);
    }

    /**
     * @param array<string,mixed> $order
     * @param array<string,mixed> $item
     */
    private function enqueueMinecraftItem(
        array $order,
        array $item,
        string $username
    ): void {
        $targets = $this->decodeList((string) $item['server_targets_snapshot']);
        $commands = $this->decodeList((string) $item['commands_snapshot']);

        if ($targets === [] || $commands === []) {
            return;
        }

        $quantity = max(1, (int) $item['quantity']);
        for ($unit = 1; $unit <= $quantity; $unit++) {
            foreach ($targets as $target) {
                foreach ($commands as $command) {
                    $serverId = (int) ($target['id'] ?? 0);
                    $commandText = trim((string) ($command['command_text'] ?? ''));
                    if ($serverId <= 0 || $commandText === '') {
                        throw new \RuntimeException('Order delivery snapshot is invalid.');
                    }

                    $key = $unit === 1
                        ? sprintf(
                            'order:%s:item:%d:server:%d:command:%s',
                            (string) $order['public_id'],
                            (int) $item['id'],
                            $serverId,
                            substr(hash('sha256', $commandText), 0, 16)
                        )
                        : sprintf(
                            'order:%s:item:%d:unit:%d:server:%d:command:%s',
                            (string) $order['public_id'],
                            (int) $item['id'],
                            $unit,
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
                        $jobId,
                        $unit
                    );
                }
            }
        }
    }

    /** @param array<string,mixed> $item */
    private function deliveryMode(array $item): string
    {
        try {
            $snapshot = $this->productSnapshot($item);
        } catch (\RuntimeException) {
            return 'minecraft';
        }

        $mode = (string) ($snapshot['delivery_mode'] ?? 'minecraft');

        return in_array($mode, ['minecraft', 'inventory'], true)
            ? $mode
            : 'minecraft';
    }

    /**
     * @param array<string,mixed> $item
     * @return array<string,mixed>
     */
    private function productSnapshot(array $item): array
    {
        try {
            $snapshot = json_decode(
                (string) $item['product_snapshot'],
                true,
                32,
                JSON_THROW_ON_ERROR
            );
        } catch (\JsonException $exception) {
            throw new \RuntimeException(
                'Product delivery snapshot is invalid.',
                0,
                $exception
            );
        }

        if (!is_array($snapshot)) {
            throw new \RuntimeException('Product delivery snapshot is invalid.');
        }

        return $snapshot;
    }

    /** @return list<array<string,mixed>> */
    private function decodeList(string $json): array
    {
        try {
            $value = json_decode($json, true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new \RuntimeException('Delivery snapshot is invalid.', 0, $exception);
        }

        if (!is_array($value)) {
            throw new \RuntimeException('Delivery snapshot is invalid.');
        }

        return array_values(array_filter($value, 'is_array'));
    }
}
