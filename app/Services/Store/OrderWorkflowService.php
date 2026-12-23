<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Store;

use Warext\MinecraftWeb\Repositories\OrderRepository;
use Warext\MinecraftWeb\Repositories\StoreProductLockRepository;
use Warext\MinecraftWeb\Services\Wallet\WalletTopupService;

final class OrderWorkflowService
{
    public function __construct(
        private readonly \PDO $pdo,
        private readonly OrderRepository $orders,
        private readonly StoreProductLockRepository $productLocks,
        private readonly OrderStateMachine $stateMachine,
        private readonly OrderDeliveryHandoffService $handoff
    ) {
    }

    /** @return array<string,mixed> */
    public function transition(
        int $orderId,
        string $toStatus,
        ?int $actorUserId,
        ?string $note = null
    ): array {
        $this->pdo->beginTransaction();

        try {
            $order = $this->requireLocked($orderId);
            $fromStatus = (string) $order['status'];

            if ($this->isWalletTopup($orderId)
                && !in_array($toStatus, ['pending_payment', 'payment_failed', 'cancelled'], true)) {
                throw new \InvalidArgumentException(
                    'Cüzdan yüklemesi yalnızca ödeme sağlayıcısının doğrulanmış bildirimiyle tamamlanabilir.'
                );
            }

            $this->stateMachine->assertTransition($fromStatus, $toStatus);

            if ($toStatus === 'cancelled') {
                $this->restoreOrderStock($orderId);
            }

            $this->orders->updateStatus($orderId, $toStatus);
            $this->orders->addHistory(
                $orderId,
                $fromStatus,
                $toStatus,
                $actorUserId,
                $note
            );

            if ($toStatus === 'paid') {
                $this->handoff->handoff($order);
            }

            $this->pdo->commit();

            $updated = $this->orders->find($orderId);
            if ($updated === null) {
                throw new \RuntimeException('Order disappeared after transition.');
            }

            return $updated;
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    /** @return array<string,mixed> */
    public function retryDeliveryHandoff(int $orderId, int $actorUserId): array
    {
        $this->pdo->beginTransaction();

        try {
            $order = $this->requireLocked($orderId);
            if ((string) $order['status'] !== 'paid') {
                throw new \InvalidArgumentException(
                    'Only paid orders can have their delivery handoff retried.'
                );
            }
            if (($order['delivery_handoff_at'] ?? null) !== null) {
                throw new \InvalidArgumentException(
                    'This order already has a delivery handoff.'
                );
            }

            $this->handoff->handoff($order);
            $this->orders->addHistory(
                $orderId,
                'paid',
                'paid',
                $actorUserId,
                'Administrator retried the missing delivery handoff.'
            );

            $this->pdo->commit();

            $updated = $this->orders->find($orderId);
            if ($updated === null) {
                throw new \RuntimeException('Order disappeared after delivery handoff retry.');
            }

            return $updated;
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    /** @return array<string,mixed> */
    public function cancelForUser(int $orderId, int $userId): array
    {
        $this->pdo->beginTransaction();

        try {
            $order = $this->requireLocked($orderId);
            if ((int) $order['user_id'] !== $userId) {
                throw new \InvalidArgumentException('Order not found.');
            }

            $deliveryStarted = $order['delivery_handoff_at'] !== null;
            if (!$this->stateMachine->userCanCancel(
                (string) $order['status'],
                $deliveryStarted
            )) {
                throw new \InvalidArgumentException(
                    'This order can no longer be cancelled by the user.'
                );
            }

            $fromStatus = (string) $order['status'];
            $this->stateMachine->assertTransition($fromStatus, 'cancelled');
            $this->restoreOrderStock($orderId);
            $this->orders->updateStatus($orderId, 'cancelled');
            $this->orders->addHistory(
                $orderId,
                $fromStatus,
                'cancelled',
                $userId,
                'Cancelled by customer.'
            );

            $this->pdo->commit();

            $updated = $this->orders->findForUser($orderId, $userId);
            if ($updated === null) {
                throw new \RuntimeException('Order disappeared after cancellation.');
            }

            return $updated;
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    /** @return array<string,mixed> */
    private function requireLocked(int $orderId): array
    {
        $order = $this->orders->lock($orderId);
        if ($order === null) {
            throw new \InvalidArgumentException('Order not found.');
        }

        return $order;
    }

    private function restoreOrderStock(int $orderId): void
    {
        foreach ($this->orders->items($orderId) as $item) {
            if ($item['product_id'] === null) {
                continue;
            }

            $this->productLocks->restoreStock(
                (int) $item['product_id'],
                (int) $item['quantity']
            );
        }
    }

    private function isWalletTopup(int $orderId): bool
    {
        return WalletTopupService::isTopupItems($this->orders->items($orderId));
    }
}
