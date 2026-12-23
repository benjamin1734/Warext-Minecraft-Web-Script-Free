<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Controllers\Admin;

use Warext\MinecraftWeb\Auth\AuthService;
use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;
use Warext\MinecraftWeb\Repositories\WalletRepository;
use Warext\MinecraftWeb\Security\Csrf;
use Warext\MinecraftWeb\Services\AuditService;
use Warext\MinecraftWeb\Services\Wallet\WalletAmount;
use Warext\MinecraftWeb\Services\Wallet\WalletService;
use Warext\MinecraftWeb\View\ViewRenderer;

final class WalletController
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly WalletRepository $walletRepository,
        private readonly WalletService $wallets,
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
    public function adjust(Request $request, array $params = []): Response
    {
        try {
            $userId = $this->positiveInt($request->body('user_id'));
            $delta = WalletAmount::parseSignedMinor((string) $request->body('amount', ''));
            $reason = trim((string) $request->body('reason', ''));
            $key = $this->requestKey($request, 'adjust');
            $actor = $this->requireActor();
            $transaction = $this->wallets->adminAdjust(
                $userId,
                $delta,
                $actor,
                $reason,
                $key
            );
            $this->audit->record(
                $actor,
                'wallet.admin_adjustment',
                'wallet',
                (string) $transaction['wallet_id'],
                $request->ip(),
                $request->userAgent(),
                ['balance_minor' => (int) $transaction['balance_before_minor']],
                [
                    'balance_minor' => (int) $transaction['balance_after_minor'],
                    'reason' => $reason,
                ]
            );

            return $this->render('Cüzdan düzeltmesi uygulandı.', null);
        } catch (\Throwable $exception) {
            return $this->render(null, $exception->getMessage(), 422);
        }
    }

    private function render(?string $message, ?string $error, int $status = 200): Response
    {
        return Response::html(
            $this->views->adminPage('admin.wallet.index', [
                'pageTitle' => 'Cüzdan',
                'csrf' => $this->csrf->token(),
                'wallets' => $this->walletRepository->allUsersWithWallets(),
                'transactions' => $this->walletRepository->recentTransactions(),
                'adjustKey' => bin2hex(random_bytes(16)),
                'message' => $message,
                'error' => $error,
            ]),
            $status
        );
    }

    private function requireActor(): int
    {
        $userId = $this->auth->currentUserId();
        if ($userId === null) {
            throw new \RuntimeException('Administrator session is required.');
        }

        return $userId;
    }

    private function positiveInt(mixed $value): int
    {
        $text = is_int($value) ? (string) $value : trim((string) $value);
        if (!ctype_digit($text) || (int) $text <= 0) {
            throw new \InvalidArgumentException('A valid user ID is required.');
        }

        return (int) $text;
    }

    private function requestKey(Request $request, string $action): string
    {
        $value = trim((string) $request->body('idempotency_key', ''));
        if (preg_match('/^[a-f0-9]{32}$/', $value) !== 1) {
            throw new \InvalidArgumentException('Request idempotency key is invalid.');
        }

        return 'admin-wallet:' . $action . ':' . $value;
    }
}


