<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Controllers\Web;

use Warext\MinecraftWeb\Auth\AuthService;
use Warext\MinecraftWeb\Http\HttpException;
use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;
use Warext\MinecraftWeb\Repositories\OrderRepository;
use Warext\MinecraftWeb\Security\Csrf;
use Warext\MinecraftWeb\Services\AuditService;
use Warext\MinecraftWeb\Services\Store\CartService;
use Warext\MinecraftWeb\Services\Store\CheckoutService;
use Warext\MinecraftWeb\Services\Store\OrderWorkflowService;
use Warext\MinecraftWeb\Services\Wallet\WalletPurchaseService;
use Warext\MinecraftWeb\Services\Wallet\WalletService;
use Warext\MinecraftWeb\View\Media\Artwork;
use Warext\MinecraftWeb\View\ViewRenderer;

final class CartOrderController
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly CartService $cart,
        private readonly CheckoutService $checkout,
        private readonly OrderRepository $orders,
        private readonly OrderWorkflowService $workflow,
        private readonly WalletService $wallets,
        private readonly WalletPurchaseService $walletPurchase,
        private readonly AuditService $audit,
        private readonly ViewRenderer $views,
        private readonly Csrf $csrf
    ) {
    }

    /** @param array<string,string> $params */
    public function cart(Request $request, array $params = []): Response
    {
        return $this->renderCart(null, null);
    }

    /** @param array<string,string> $params */
    public function add(Request $request, array $params = []): Response
    {
        $userId = $this->requireUser();
        $productId = $this->positiveInt($request->body('product_id'));
        $quantity = max(1, $this->positiveInt($request->body('quantity'), 1));

        try {
            $this->cart->add($userId, $productId, $quantity);
            $this->audit->record(
                $userId,
                'cart.item.add',
                'store_product',
                (string) $productId,
                $request->ip(),
                $request->userAgent()
            );

            return Response::redirect('/sepet');
        } catch (\Throwable $exception) {
            return Response::html(
                $this->views->page('store.cart-message', [
                    'pageTitle' => 'Sepet',
                    'message' => null,
                    'error' => $exception->getMessage(),
                ]),
                422
            );
        }
    }

    /** @param array<string,string> $params */
    public function update(Request $request, array $params = []): Response
    {
        $userId = $this->requireUser();
        $productId = $this->positiveInt($request->body('product_id'));
        $quantity = (int) $request->body('quantity', 1);

        try {
            $this->cart->update($userId, $productId, $quantity);

            return $this->renderCart('Sepet güncellendi.', null);
        } catch (\Throwable $exception) {
            return $this->renderCart(null, $exception->getMessage(), 422);
        }
    }

    /** @param array<string,string> $params */
    public function remove(Request $request, array $params = []): Response
    {
        $userId = $this->requireUser();
        $productId = $this->positiveInt($request->body('product_id'));
        $this->cart->remove($userId, $productId);

        return $this->renderCart('Ürün sepetten kaldırıldı.', null);
    }

    /** @param array<string,string> $params */
    public function clear(Request $request, array $params = []): Response
    {
        $this->cart->clear($this->requireUser());

        return $this->renderCart('Sepetindeki tüm ürünler kaldırıldı.', null);
    }

    /** @param array<string,string> $params */
    public function checkout(Request $request, array $params = []): Response
    {
        $userId = $this->requireUser();

        try {
            $order = $this->checkout->checkout($userId);
            $this->audit->record(
                $userId,
                'order.checkout',
                'order',
                (string) $order['id'],
                $request->ip(),
                $request->userAgent()
            );

            return Response::redirect('/siparisler/' . (int) $order['id']);
        } catch (\Throwable $exception) {
            return $this->renderCart(null, $this->checkoutErrorMessage($exception), 422);
        }
    }

    /** @param array<string,string> $params */
    public function orders(Request $request, array $params = []): Response
    {
        $userId = $this->requireUser();
        $orders = $this->orders->forUser($userId);
        $headImagePreloads = [];
        foreach (array_slice($orders, 0, 4) as $order) {
            $image = Artwork::productThumbnail([
                'name' => (string) ($order['first_product_name'] ?? ''),
                'category_name' => (string) ($order['first_product_category'] ?? ''),
            ], 'default');
            if (str_starts_with($image, '/assets/illustrations/')) {
                $headImagePreloads[$image] = $image;
            }
        }

        return Response::html(
            $this->views->page('orders.index', [
                'pageTitle' => 'Siparişlerim',
                'orders' => $orders,
                'headImagePreloads' => array_values($headImagePreloads),
                'csrf' => $this->csrf->token(),
            ])
        );
    }

    /** @param array<string,string> $params */
    public function order(Request $request, array $params = []): Response
    {
        $userId = $this->requireUser();
        $id = $this->idParam($params);
        $order = $this->orders->findForUser($id, $userId);

        if ($order === null) {
            throw new HttpException(404, 'Order not found.', 'order_not_found');
        }

        return $this->renderOrder($order, null, null);
    }

    /** @param array<string,string> $params */
    public function cancel(Request $request, array $params = []): Response
    {
        $userId = $this->requireUser();
        $id = $this->idParam($params);

        try {
            $order = $this->workflow->cancelForUser($id, $userId);
            $this->audit->record(
                $userId,
                'order.cancel',
                'order',
                (string) $id,
                $request->ip(),
                $request->userAgent()
            );

            return $this->renderOrder($order, 'Sipariş iptal edildi.', null);
        } catch (\Throwable $exception) {
            $order = $this->orders->findForUser($id, $userId);
            if ($order === null) {
                throw new HttpException(404, 'Order not found.', 'order_not_found');
            }

            return $this->renderOrder($order, null, $exception->getMessage(), 422);
        }
    }

    /** @param array<string,string> $params */
    public function payWallet(Request $request, array $params = []): Response
    {
        $userId = $this->requireUser();
        $id = $this->idParam($params);

        try {
            $result = $this->walletPurchase->payOrder($id, $userId);
            $this->audit->record(
                $userId,
                'wallet.order_purchase',
                'order',
                (string) $id,
                $request->ip(),
                $request->userAgent(),
                null,
                ['wallet_transaction_id' => (int) $result['transaction']['id']]
            );

            return $this->renderOrder(
                $result['order'],
                'Sipariş cüzdan bakiyesiyle ödendi.',
                null
            );
        } catch (\Throwable $exception) {
            $order = $this->orders->findForUser($id, $userId);
            if ($order === null) {
                throw new HttpException(404, 'Order not found.', 'order_not_found');
            }

            return $this->renderOrder($order, null, $exception->getMessage(), 422);
        }
    }

    private function renderCart(
        ?string $message,
        ?string $error,
        int $status = 200
    ): Response {
        $userId = $this->requireUser();

        try {
            $quote = $this->cart->quote($userId);
        } catch (\Throwable $exception) {
            $quote = $this->cart->quote($userId);
            $error ??= $exception->getMessage();
            $status = 422;
        }

        return Response::html(
            $this->views->page('store.cart', [
                'pageTitle' => 'Sepet',
                'csrf' => $this->csrf->token(),
                'quote' => $quote,
                'message' => $message,
                'error' => $error,
            ]),
            $status
        );
    }

    /** @param array<string,mixed> $order */
    private function renderOrder(
        array $order,
        ?string $message,
        ?string $error,
        int $status = 200
    ): Response {
        return Response::html(
            $this->views->page('orders.show', [
                'pageTitle' => 'Sipariş ' . (string) $order['order_number'],
                'csrf' => $this->csrf->token(),
                'order' => $order,
                'paymentMethod' => $this->orders->paymentMethodForUserOrder(
                    (int) $order['id'],
                    (int) $order['user_id']
                ),
                'items' => $this->orders->items((int) $order['id']),
                'history' => $this->orders->history((int) $order['id']),
                'handoffs' => $this->orders->handoffs((int) $order['id']),
                'wallet' => $this->wallets->summary((int) $order['user_id']),
                'message' => $message,
                'error' => $error,
            ]),
            $status
        );
    }

    private function requireUser(): int
    {
        $userId = $this->auth->currentUserId();
        if ($userId === null) {
            throw new HttpException(401, 'Authentication required.', 'auth_required');
        }

        return $userId;
    }

    private function checkoutErrorMessage(\Throwable $exception): string
    {
        return match ($exception->getMessage()) {
            'Cart is empty.' => 'Sepetinde satın alınacak bir ürün bulunmuyor.',
            'Product has no delivery command configured.' => 'Bu ürünün otomatik teslimat ayarı henüz tamamlanmamış. Lütfen mağaza yöneticisiyle iletişime geç.',
            'Product has delivery commands but no Minecraft server target.' => 'Bu ürünün teslim edileceği Minecraft sunucusu henüz ayarlanmamış. Lütfen mağaza yöneticisiyle iletişime geç.',
            'Product targets a disabled Minecraft server.',
            'Product has a disabled delivery command.',
            'Product delivery command was not found.',
            'Product delivery command metadata is invalid.',
            'Product delivery mode is invalid.' => 'Ürünün teslimat ayarları şu anda kullanılamıyor. Lütfen mağaza yöneticisiyle iletişime geç.',
            'Stage 8 checkout supports only the {username} delivery placeholder.' => 'Bu ürünün teslimat ayarı güncellenmeli. Lütfen mağaza yöneticisiyle iletişime geç.',
            'Minecraft username must be set in your profile before checkout.' => 'Ödemeye geçmeden önce profilindeki Minecraft kullanıcı adını ekle.',
            'Mixed-currency carts are not supported.' => 'Sepetinde farklı para birimleri kullanan ürünler var. Ürünleri ayrı siparişlerde satın al.',
            'A cart product is no longer available.' => 'Sepetindeki bir ürün artık satışta değil. Sepetini güncelleyip tekrar dene.',
            default => 'Sipariş oluşturulamadı. Lütfen sepetini kontrol edip tekrar dene.',
        };
    }

    /** @param array<string,string> $params */
    private function idParam(array $params): int
    {
        $value = $params['id'] ?? '';
        if (!ctype_digit($value)) {
            throw new HttpException(404, 'Order not found.', 'order_not_found');
        }

        return (int) $value;
    }

    private function positiveInt(mixed $value, int $default = 0): int
    {
        if (is_int($value)) {
            return $value > 0 ? $value : $default;
        }
        if (is_string($value) && ctype_digit($value)) {
            $int = (int) $value;
            return $int > 0 ? $int : $default;
        }

        return $default;
    }
}
