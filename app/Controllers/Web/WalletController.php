<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Controllers\Web;

use Warext\MinecraftWeb\Auth\AuthService;
use Warext\MinecraftWeb\Http\HttpException;
use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;
use Warext\MinecraftWeb\Security\Csrf;
use Warext\MinecraftWeb\Services\Payments\PaymentService;
use Warext\MinecraftWeb\Services\Wallet\WalletService;
use Warext\MinecraftWeb\Services\Wallet\WalletTopupService;
use Warext\MinecraftWeb\View\ViewRenderer;

final class WalletController
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly WalletService $wallets,
        private readonly WalletTopupService $topups,
        private readonly PaymentService $payments,
        private readonly ViewRenderer $views,
        private readonly Csrf $csrf
    ) {
    }

    /** @param array<string,string> $params */
    public function index(Request $request, array $params = []): Response
    {
        $userId = $this->auth->currentUserId();
        if ($userId === null) {
            throw new HttpException(401, 'Authentication required.', 'auth_required');
        }

        return $this->render($userId, null);
    }

    /** @param array<string,string> $params */
    public function topup(Request $request, array $params = []): Response
    {
        $userId = $this->auth->currentUserId();
        if ($userId === null) {
            throw new HttpException(401, 'Authentication required.', 'auth_required');
        }

        if ($this->payments->availableGateways() === []) {
            return $this->render($userId, 'Çevrimiçi ödeme yöntemi henüz etkin değil.', 422);
        }

        $rawAmount = $request->body('amount_minor', '');
        $amount = is_string($rawAmount) && ctype_digit($rawAmount)
            ? (int) $rawAmount
            : (is_int($rawAmount) ? $rawAmount : 0);

        try {
            $order = $this->topups->createOrder($userId, $amount);

            return Response::redirect('/siparisler/' . (int) $order['id'] . '/odeme');
        } catch (\Throwable $exception) {
            $message = $exception instanceof \InvalidArgumentException
                ? $exception->getMessage()
                : 'Cüzdan yükleme işlemi başlatılamadı. Lütfen tekrar dene.';

            return $this->render($userId, $message, 422);
        }
    }

    private function render(int $userId, ?string $error, int $status = 200, ?string $message = null): Response
    {
        $wallet = $this->wallets->summary($userId);
        $gateways = $this->payments->availableGateways();

        return Response::html(
            $this->views->page('wallet.index', [
                'pageTitle' => 'Cüzdanım',
                'wallet' => $wallet,
                'transactions' => $this->wallets->history($userId),
                'csrf' => $this->csrf->token(),
                'topupEnabled' => strtoupper((string) $wallet['currency']) === 'TRY'
                    && $gateways !== [],
                'topupError' => $error,
                'walletMessage' => $message,
            ]),
            $status
        );
    }
}


