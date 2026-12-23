<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Wallet;

use Warext\MinecraftWeb\Repositories\OrderRepository;
use Warext\MinecraftWeb\Repositories\UserRepository;

final class WalletTopupService
{
    /** @var list<int> Amounts in minor currency units. */
    public const AMOUNTS = [50000, 100000, 250000, 500000];

    public function __construct(
        private readonly \PDO $pdo,
        private readonly OrderRepository $orders,
        private readonly UserRepository $users,
        private readonly WalletService $wallets
    ) {
    }

    /** @return array<string,mixed> */
    public function createOrder(int $userId, int $amountMinor): array
    {
        if (!in_array($amountMinor, self::AMOUNTS, true)) {
            throw new \InvalidArgumentException('Cüzdana eklenecek tutarı listeden seç.');
        }

        $wallet = $this->wallets->summary($userId);
        if (strtoupper((string) $wallet['currency']) !== 'TRY') {
            throw new \InvalidArgumentException(
                'Çevrimiçi cüzdan yüklemesi şu anda yalnızca TRY cüzdanlarında kullanılabilir.'
            );
        }

        if ($this->users->findById($userId) === null) {
            throw new \InvalidArgumentException('Hesap bulunamadı.');
        }

        $publicId = $this->publicId();
        $orderNumber = 'WX-' . gmdate('Ymd') . '-' . strtoupper(bin2hex(random_bytes(8)));
        $ownsTransaction = !$this->pdo->inTransaction();
        if ($ownsTransaction) {
            $this->pdo->beginTransaction();
        }

        try {
            $orderId = $this->orders->create([
                'public_id' => $publicId,
                'order_number' => $orderNumber,
                'user_id' => $userId,
                'status' => 'pending_payment',
                'currency' => 'TRY',
                'subtotal_minor' => $amountMinor,
                'discount_minor' => 0,
                'total_minor' => $amountMinor,
                'minecraft_username_snapshot' => null,
            ]);

            $snapshot = [
                'type' => 'wallet_topup',
                'name' => 'Cüzdan bakiyesi yükleme',
                'amount_minor' => $amountMinor,
                'currency' => 'TRY',
            ];
            $this->orders->addItem($orderId, [
                'product_id' => null,
                'product_public_id_snapshot' => $this->publicId(),
                'product_name_snapshot' => 'Cüzdan bakiyesi yükleme',
                'product_slug_snapshot' => 'cuzdan-bakiye-yukleme',
                'sku_snapshot' => 'wallet-topup',
                'category_name_snapshot' => 'Cüzdan',
                'unit_price_minor' => $amountMinor,
                'quantity' => 1,
                'line_total_minor' => $amountMinor,
                'server_targets_snapshot' => '[]',
                'commands_snapshot' => '[]',
                'product_snapshot' => json_encode(
                    $snapshot,
                    JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
                ),
            ]);
            $this->orders->addHistory(
                $orderId,
                null,
                'pending_payment',
                $userId,
                'Cüzdan yükleme ödemesi oluşturuldu.'
            );

            if ($ownsTransaction) {
                $this->pdo->commit();
            }
        } catch (\Throwable $exception) {
            if ($ownsTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }

        $order = $this->orders->find($orderId);
        if ($order === null) {
            throw new \RuntimeException('Cüzdan yükleme siparişi oluşturulamadı.');
        }

        return $order;
    }

    /**
     * Apply a wallet deposit only after the caller has validated the provider callback.
     * The wallet ledger idempotency key makes provider retries safe.
     *
     * @param array<string,mixed> $order
     */
    public function completeVerifiedPayment(array $order): bool
    {
        $orderId = (int) ($order['id'] ?? 0);
        if ($orderId < 1) {
            throw new \InvalidArgumentException('Cüzdan yükleme siparişi geçersiz.');
        }
        if ((string) ($order['status'] ?? '') !== 'paid') {
            throw new \InvalidArgumentException(
                'Cüzdan bakiyesi yalnızca onaylanmış ödemede yüklenebilir.'
            );
        }

        $items = $this->orders->items($orderId);
        $topups = [];
        foreach ($items as $item) {
            $itemSnapshot = json_decode((string) ($item['product_snapshot'] ?? ''), true);
            if (is_array($itemSnapshot) && ($itemSnapshot['type'] ?? null) === 'wallet_topup') {
                $topups[] = [$item, $itemSnapshot];
            }
        }
        if ($topups === []) {
            return false;
        }

        if (count($items) !== 1 || count($topups) !== 1) {
            throw new \RuntimeException('Cüzdan yükleme sipariş içeriği doğrulanamadı.');
        }

        [$topupItem, $snapshot] = $topups[0];

        $amount = (int) ($order['total_minor'] ?? 0);
        $currency = strtoupper((string) ($order['currency'] ?? ''));
        if ($amount < 1
            || $amount !== (int) ($snapshot['amount_minor'] ?? 0)
            || $amount !== (int) ($topupItem['line_total_minor'] ?? 0)
            || $amount !== (int) ($topupItem['unit_price_minor'] ?? 0)
            || (int) ($topupItem['quantity'] ?? 0) !== 1
            || $currency !== 'TRY'
            || $currency !== strtoupper((string) ($snapshot['currency'] ?? ''))
            || (int) ($order['user_id'] ?? 0) < 1) {
            throw new \RuntimeException('Cüzdan yükleme tutarı doğrulanamadı.');
        }

        $this->wallets->credit(
            (int) $order['user_id'],
            $amount,
            'deposit',
            null,
            'Cüzdan yükleme siparişi ' . (string) ($order['order_number'] ?? $orderId),
            'order',
            (string) ($order['public_id'] ?? $orderId),
            'wallet-topup:order:' . $orderId,
            ['order_id' => $orderId]
        );

        return true;
    }

    private function publicId(): string
    {
        return strtoupper(substr(bin2hex(random_bytes(16)), 0, 26));
    }

    /** @param list<array<string,mixed>> $items */
    public static function isTopupItems(array $items): bool
    {
        foreach ($items as $item) {
            $snapshot = json_decode((string) ($item['product_snapshot'] ?? ''), true);
            if (is_array($snapshot) && ($snapshot['type'] ?? null) === 'wallet_topup') {
                return true;
            }
        }

        return false;
    }
}
