<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Store;

final class OrderStateMachine
{
    /** @var array<string,list<string>> */
    private const TRANSITIONS = [
        'pending_payment' => ['paid', 'payment_failed', 'cancelled'],
        'payment_failed' => ['pending_payment', 'cancelled'],
        'paid' => ['processing', 'partially_refunded', 'refunded'],
        'processing' => ['completed', 'partially_refunded', 'refunded'],
        'completed' => ['partially_refunded', 'refunded'],
        'partially_refunded' => ['refunded'],
        'refunded' => [],
        'cancelled' => [],
    ];

    public function assertTransition(string $from, string $to): void
    {
        if (!in_array($to, self::TRANSITIONS[$from] ?? [], true)) {
            throw new \InvalidArgumentException(
                "Order transition {$from} -> {$to} is not allowed."
            );
        }
    }

    public function userCanCancel(string $status, bool $deliveryStarted): bool
    {
        return !$deliveryStarted
            && in_array($status, ['pending_payment', 'payment_failed'], true);
    }
}
