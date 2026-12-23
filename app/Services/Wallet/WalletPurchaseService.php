<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Wallet;

use Warext\MinecraftWeb\Repositories\OrderRepository;
use Warext\MinecraftWeb\Repositories\WalletRepository;
use Warext\MinecraftWeb\Services\Store\OrderDeliveryHandoffService;
use Warext\MinecraftWeb\Services\Store\OrderStateMachine;

final class WalletPurchaseService
{
    public function __construct(
        private readonly \PDO $pdo,
        private readonly WalletRepository $wallets,
        private readonly OrderRepository $orders,
        private readonly OrderStateMachine $stateMachine,
        private readonly OrderDeliveryHandoffService $handoff
    ) {
    }

    /** @return array{order:array<string,mixed>,transaction:array<string,mixed>} */
    public function payOrder(int $orderId, int $userId): array
    {
        $this->pdo->beginTransaction();

        try {
            $order = $this->orders->lock($orderId);
            if ($order === null || (int) $order['user_id'] !== $userId) {
                throw new \InvalidArgumentException('Order not found.');
            }

            if ($this->isWalletTopup($orderId)) {
                throw new \InvalidArgumentException(
                    'Cüzdan yükleme siparişi cüzdan bakiyesiyle ödenemez.'
                );
            }

            $key = 'wallet:order:' . (string) $order['public_id'];
            $existing = $this->wallets->findTransactionByIdempotencyKey($key);
            if ($existing !== null) {
                if (
                    (int) $existing['user_id'] !== $userId
                    || (string) $existing['reference_type'] !== 'order'
                    || (string) $existing['reference_id'] !== (string) $orderId
                ) {
                    throw new \RuntimeException('Wallet purchase idempotency conflict.');
                }

                if (!in_array((string) $order['status'], ['paid', 'processing', 'completed'], true)) {
                    throw new \RuntimeException('Wallet ledger and order state are inconsistent.');
                }

                $this->pdo->commit();
                $loaded = $this->orders->find($orderId);
                if ($loaded === null) {
                    throw new \RuntimeException('Order disappeared after wallet payment.');
                }

                return ['order' => $loaded, 'transaction' => $existing];
            }

            $this->stateMachine->assertTransition((string) $order['status'], 'paid');
            $this->wallets->ensureForUser($userId, (string) $order['currency']);
            $wallet = $this->wallets->lockByUser($userId);
            if ($wallet === null) {
                throw new \RuntimeException('Wallet could not be locked.');
            }
            if ((string) $wallet['currency'] !== (string) $order['currency']) {
                throw new \RuntimeException('Wallet currency does not match order currency.');
            }

            $before = (int) $wallet['balance_minor'];
            $total = (int) $order['total_minor'];
            if ($total < 0) {
                throw new \RuntimeException('Order total is invalid.');
            }
            if ($before < $total) {
                throw new \RuntimeException('Insufficient wallet balance.');
            }

            $after = $before - $total;
            $this->wallets->updateBalance((int) $wallet['id'], $after);
            $transactionId = $this->wallets->addTransaction([
                'public_id' => $this->publicId(),
                'wallet_id' => (int) $wallet['id'],
                'user_id' => $userId,
                'transaction_type' => 'purchase',
                'amount_minor' => -$total,
                'balance_before_minor' => $before,
                'balance_after_minor' => $after,
                'currency' => (string) $wallet['currency'],
                'reference_type' => 'order',
                'reference_id' => (string) $orderId,
                'actor_user_id' => $userId,
                'reason' => 'Cüzdan bakiyesiyle sipariş ödemesi',
                'idempotency_key' => $key,
                'metadata' => json_encode(
                    ['order_number' => (string) $order['order_number']],
                    JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES
                ),
            ]);

            $this->orders->updateStatus($orderId, 'paid');
            $this->orders->addHistory(
                $orderId,
                (string) $order['status'],
                'paid',
                $userId,
                'Paid from wallet.'
            );
            $this->handoff->handoff($order);

            $this->pdo->commit();

            $loaded = $this->orders->find($orderId);
            $transaction = $this->wallets->findTransaction($transactionId);
            if ($loaded === null || $transaction === null) {
                throw new \RuntimeException('Wallet purchase result could not be loaded.');
            }

            return ['order' => $loaded, 'transaction' => $transaction];
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    private function publicId(): string
    {
        return strtoupper(substr(bin2hex(random_bytes(16)), 0, 26));
    }

    private function isWalletTopup(int $orderId): bool
    {
        return WalletTopupService::isTopupItems($this->orders->items($orderId));
    }
}
