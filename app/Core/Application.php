<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Core;

use Warext\MinecraftWeb\Http\HttpException;
use Warext\MinecraftWeb\Http\Middleware\MiddlewareInterface;
use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;
use Warext\MinecraftWeb\Logging\Logger;
use Warext\MinecraftWeb\Routing\Router;
use Warext\MinecraftWeb\View\ViewRenderer;

final class Application
{
    /** @param list<MiddlewareInterface> $globalMiddleware */
    public function __construct(
        private readonly Router $router,
        private readonly Logger $logger,
        private readonly ViewRenderer $views,
        private readonly bool $debug = false,
        private readonly array $globalMiddleware = [],
    ) {
    }

    public function handle(Request $request): Response
    {
        try {
            $core = fn(Request $req): Response => $this->router->dispatch($req);
            $pipeline = array_reduce(
                array_reverse($this->globalMiddleware),
                static fn(callable $next, MiddlewareInterface $middleware): callable =>
                    static fn(Request $req): Response => $middleware->process($req, $next),
                $core
            );

            return $pipeline($request);
        } catch (HttpException $e) {
            return $this->errorResponse($request, $e->status, $e->errorCode, $e->getMessage(), $e);
        } catch (\Throwable $e) {
            return $this->errorResponse($request, 500, 'internal_error', 'An unexpected error occurred.', $e);
        }
    }

    private function errorResponse(Request $request, int $status, string $code, string $publicMessage, \Throwable $e): Response
    {
        $reference = bin2hex(random_bytes(8));
        $logLevel = match (true) {
            $status >= 500 => 'error',
            $status === 404 => 'info',
            default => 'warning',
        };
        $this->logger->log($logLevel, $e->getMessage(), [
            'reference' => $reference,
            'status' => $status,
            'method' => $request->method(),
            'path' => mb_substr($request->path(), 0, 512, 'UTF-8'),
            'exception' => $e::class,
            'file' => $e->getFile(),
            'line' => $e->getLine(),
        ]);

        $message = $this->debug
            ? $e->getMessage()
            : $this->safePublicErrorMessage($status, $code);
        if (str_starts_with($request->path(), '/api/')) {
            return Response::json([
                'success' => false,
                'data' => null,
                'error' => ['code' => $code, 'message' => $message],
                'meta' => ['reference' => $reference],
            ], $status);
        }
        try {
            $view = $code === 'account_banned'
                ? 'errors.banned'
                : ($status === 404 ? 'errors.404' : 'errors.500');
            $pageTitle = $code === 'module_disabled'
                ? 'Özellik Kapalı'
                : ($code === 'account_banned'
                ? 'Hesap Kısıtlandı'
                : ($status === 404 ? 'Sayfa Bulunamadı' : 'İşlem Tamamlanamadı'));

            $html = $this->views->page($view, [
                'pageTitle' => $pageTitle,
                'status' => $status,
                'message' => $message,
                'reference' => $reference,
                'code' => $code,
                'robotsMeta' => 'noindex,nofollow',
            ]);
            return Response::html($html, $status);
        } catch (\Throwable) {
            return Response::html(
                '<h1>' . $status . '</h1><p>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') .
                '</p><small>Reference: ' . htmlspecialchars($reference, ENT_QUOTES, 'UTF-8') . '</small>',
                $status
            );
        }
    }

    private function safePublicErrorMessage(int $status, string $code): string
    {
        $messages = [
            'account_banned' => 'Bu hesap şu anda kısıtlı.',
            'application_form_not_found' => 'Aradığın başvuru formu bulunamadı.',
            'application_reply_denied' => 'Bu başvuruya yanıt verme yetkin yok.',
            'application_submission_not_found' => 'Aradığın başvuru kaydı bulunamadı.',
            'application_view_denied' => 'Bu başvuruyu görüntüleme yetkin yok.',
            'auth_required' => 'Bu sayfayı görmek için giriş yapmalısın.',
            'content_category_not_found' => 'Aradığın içerik kategorisi bulunamadı.',
            'content_not_found' => 'Aradığın içerik bulunamadı.',
            'content_post_not_found' => 'Aradığın haber veya içerik yazısı bulunamadı.',            'csrf_mismatch' => 'Oturum güvenliği doğrulanamadı. Lütfen sayfayı yenileyip tekrar dene.',
            'delivery_not_found' => 'Aradığın teslimat kaydı bulunamadı.',            'inventory_item_not_found' => 'Aradığın envanter öğesi bulunamadı.',
            'internal_error' => 'Beklenmeyen bir sunucu hatası oluştu.',
            'method_not_allowed' => 'Bu istek yöntemi desteklenmiyor.',
            'module_disabled' => 'Bu özellik yönetici tarafından kapatılmış.',
            'minecraft_server_not_found' => 'Aradığın Minecraft sunucusu bulunamadı.',            'not_found' => 'Aradığın sayfa bulunamadı.',
            'notification_not_found' => 'Aradığın bildirim bulunamadı.',
            'order_not_found' => 'Aradığın sipariş bulunamadı.',
            'order_not_payable' => 'Bu sipariş şu anda ödemeye uygun değil.',
            'page_not_found' => 'Aradığın sayfa bulunamadı.',
            'payment_gateway_not_found' => 'Aradığın ödeme yöntemi bulunamadı.',
            'payment_gateway_unavailable' => 'Ödeme yöntemi şu anda kullanılamıyor.',
            'payment_transaction_not_found' => 'Aradığın ödeme işlemi bulunamadı.',
            'permission_denied' => 'Bu işlem için yetkin yok.',
            'store_not_found' => 'Aradığın mağaza içeriği bulunamadı.',
            'store_campaign_not_found' => 'Aradığın mağaza kampanyası bulunamadı.',
            'store_category_not_found' => 'Aradığın mağaza kategorisi bulunamadı.',
            'store_product_image_not_found' => 'Aradığın ürün görseli bulunamadı.',
            'store_product_not_found' => 'Aradığın mağaza ürünü bulunamadı.',            'theme_asset_not_found' => 'Aradığın tema dosyası bulunamadı.',
            'user_not_found' => 'Aradığın kullanıcı bulunamadı.',        ];

        if (isset($messages[$code])) {
            return $messages[$code];
        }

        return match (true) {
            $status === 401 => 'Bu işlemi yapmak için giriş yapmalısın.',
            $status === 403 => 'Bu işlem için yetkin yok.',
            $status === 404 => 'Aradığın sayfa veya içerik bulunamadı.',
            $status === 409 => 'Bu işlem mevcut durumla uyumlu değil.',
            $status === 419 => 'Oturum güvenliği doğrulanamadı. Lütfen tekrar dene.',
            $status === 422 => 'Gönderdiğin bilgiler doğrulanamadı.',
            $status === 429 => 'Çok fazla istek gönderildi. Lütfen biraz sonra tekrar dene.',
            $status >= 500 => 'Sunucuda geçici bir sorun oluştu. Lütfen daha sonra tekrar dene.',
            default => 'İşlem tamamlanamadı.',
        };
    }
}
