<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Delivery;

use Warext\MinecraftWeb\Repositories\InventoryRepository;
use Warext\MinecraftWeb\Repositories\UserRepository;
use Warext\MinecraftWeb\Services\Minecraft\MinecraftDeliveryQueueService;

final class InventoryService
{
    public function __construct(
        private readonly \PDO $pdo,
        private readonly InventoryRepository $inventory,
        private readonly UserRepository $users,
        private readonly MinecraftDeliveryQueueService $queue
    ) {
    }

    /** @return array<string,mixed> */
    public function claim(
        int $inventoryId,
        int $userId,
        int $quantity,
        string $requestIdempotencyKey
    ): array {
        if ($quantity <= 0 || $quantity > 100000) {
            throw new \InvalidArgumentException('Claim quantity is invalid.');
        }
        if (preg_match('/^[a-f0-9]{32}$/', $requestIdempotencyKey) !== 1) {
            throw new \InvalidArgumentException('Claim idempotency key is invalid.');
        }

        $key = 'inventory:claim:' . $userId . ':' . $requestIdempotencyKey;
        $existing = $this->inventory->findClaimByIdempotencyKey($key);
        if ($existing !== null) {
            if ((int) $existing['inventory_item_id'] !== $inventoryId
                || (int) $existing['quantity'] !== $quantity
                || (int) $existing['user_id'] !== $userId) {
                throw new \RuntimeException(
                    'Claim idempotency key was reused with different data.'
                );
            }

            return $existing;
        }

        $user = $this->users->findById($userId);
        if ($user === null) {
            throw new \InvalidArgumentException('User not found.');
        }
        $minecraftUsername = trim((string) ($user['username'] ?? ''));
        if ($minecraftUsername === '') {
            throw new \InvalidArgumentException(
                'Minecraft username must be set in your profile before claiming.'
            );
        }

        $this->pdo->beginTransaction();

        try {
            $item = $this->inventory->lockForUser($inventoryId, $userId);
            if ($item === null) {
                throw new \InvalidArgumentException('Inventory item not found.');
            }
            if ((string) $item['status'] === 'cancelled') {
                throw new \InvalidArgumentException('Inventory item is cancelled.');
            }

            $expiresAt = $item['expires_at'] !== null
                ? strtotime((string) $item['expires_at'] . ' UTC')
                : false;
            if ($expiresAt !== false && $expiresAt <= time()) {
                throw new \InvalidArgumentException('Inventory item has expired.');
            }

            if ((int) $item['quantity_available'] < $quantity) {
                throw new \InvalidArgumentException(
                    'Requested claim quantity exceeds available inventory.'
                );
            }

            $existing = $this->inventory->findClaimByIdempotencyKey($key);
            if ($existing !== null) {
                if ((int) $existing['inventory_item_id'] !== $inventoryId
                    || (int) $existing['quantity'] !== $quantity) {
                    throw new \RuntimeException(
                        'Claim idempotency key was reused with different data.'
                    );
                }
                $this->pdo->commit();

                return $existing;
            }

            $targets = $this->decodeList((string) $item['server_restrictions_snapshot']);
            $commands = $this->decodeList((string) $item['commands_snapshot']);
            if ($targets === [] || $commands === []) {
                throw new \RuntimeException(
                    'Inventory item has no Minecraft delivery configuration.'
                );
            }

            $claimPublicId = strtoupper(substr(bin2hex(random_bytes(16)), 0, 26));
            $claimId = $this->inventory->createClaim(
                $claimPublicId,
                $inventoryId,
                $userId,
                $quantity,
                $minecraftUsername,
                $key
            );
            $this->inventory->reserveQuantity($inventoryId, $quantity);

            for ($unit = 1; $unit <= $quantity; $unit++) {
                foreach ($targets as $target) {
                    foreach ($commands as $command) {
                        $serverId = (int) ($target['id'] ?? 0);
                        $commandText = trim((string) ($command['command_text'] ?? ''));
                        if ($serverId <= 0 || $commandText === '') {
                            throw new \RuntimeException(
                                'Inventory delivery snapshot is invalid.'
                            );
                        }

                        $handoffKey = sprintf(
                            'claim:%s:unit:%d:server:%d:command:%s',
                            $claimPublicId,
                            $unit,
                            $serverId,
                            substr(hash('sha256', $commandText), 0, 16)
                        );
                        $queueJobId = $this->queue->enqueue(
                            $serverId,
                            $commandText,
                            $handoffKey,
                            ['username' => $minecraftUsername]
                        );
                        $this->inventory->addClaimHandoff(
                            $claimId,
                            $unit,
                            $serverId,
                            $commandText,
                            $queueJobId,
                            $handoffKey
                        );
                    }
                }
            }

            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }

        $claim = $this->inventory->findClaimForUser($claimId, $userId);
        if ($claim === null) {
            throw new \RuntimeException('Inventory claim could not be loaded.');
        }

        return $claim;
    }

    /** @return list<array<string,mixed>> */
    public function items(int $userId): array
    {
        return $this->inventory->forUser($userId);
    }

    /** @return list<array<string,mixed>> */
    public function claims(int $userId): array
    {
        return $this->inventory->claimsForUser($userId);
    }

    /** @return list<array<string,mixed>> */
    private function decodeList(string $json): array
    {
        try {
            $decoded = json_decode($json, true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new \RuntimeException(
                'Inventory delivery snapshot is invalid.',
                0,
                $exception
            );
        }

        if (!is_array($decoded)) {
            throw new \RuntimeException('Inventory delivery snapshot is invalid.');
        }

        return array_values(array_filter($decoded, 'is_array'));
    }
}
