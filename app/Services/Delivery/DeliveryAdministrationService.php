<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Delivery;

use Warext\MinecraftWeb\Repositories\InventoryRepository;
use Warext\MinecraftWeb\Repositories\MinecraftDeliveryQueueRepository;

final class DeliveryAdministrationService
{
    public function __construct(
        private readonly \PDO $pdo,
        private readonly InventoryRepository $inventory,
        private readonly MinecraftDeliveryQueueRepository $queue
    ) {
    }

    public function retryJob(int $jobId): void
    {
        $this->queue->retry($jobId);
    }

    public function cancelJob(int $jobId): void
    {
        $this->queue->cancel($jobId);
    }

    public function retryClaim(int $claimId): int
    {
        $this->pdo->beginTransaction();

        try {
            $claim = $this->inventory->lockClaim($claimId);
            if ($claim === null) {
                throw new \InvalidArgumentException('Inventory claim not found.');
            }
            if ((string) $claim['status'] === 'cancelled') {
                throw new \InvalidArgumentException(
                    'Cancelled inventory claims cannot be retried.'
                );
            }

            $retried = 0;
            foreach ($this->inventory->claimHandoffs($claimId) as $handoff) {
                if ((string) $handoff['queue_status'] !== 'failed') {
                    continue;
                }
                $this->queue->retry((int) $handoff['queue_job_id']);
                $retried++;
            }

            if ($retried === 0) {
                throw new \InvalidArgumentException(
                    'Claim has no failed delivery jobs to retry.'
                );
            }

            $this->pdo->commit();

            return $retried;
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function cancelClaim(int $claimId): void
    {
        $this->pdo->beginTransaction();

        try {
            $claim = $this->inventory->lockClaim($claimId);
            if ($claim === null) {
                throw new \InvalidArgumentException('Inventory claim not found.');
            }
            if ((string) $claim['status'] === 'cancelled') {
                $this->pdo->commit();
                return;
            }

            $handoffs = $this->inventory->claimHandoffs($claimId);
            foreach ($handoffs as $handoff) {
                if ((string) $handoff['queue_status'] === 'completed') {
                    throw new \RuntimeException(
                        'A partially completed inventory claim cannot be cancelled.'
                    );
                }
            }

            foreach ($handoffs as $handoff) {
                $status = (string) $handoff['queue_status'];
                if (in_array($status, ['queued', 'failed'], true)) {
                    $this->queue->cancel((int) $handoff['queue_job_id']);
                } elseif ($status === 'processing') {
                    throw new \RuntimeException(
                        'A processing delivery job cannot be cancelled.'
                    );
                }
            }

            $this->inventory->restoreQuantity(
                (int) $claim['inventory_item_id'],
                (int) $claim['quantity']
            );
            $this->inventory->markClaimCancelled($claimId);
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }
}
