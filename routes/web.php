<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Controllers\Web\AuthController;
use Warext\MinecraftWeb\Controllers\Web\CartOrderController;
use Warext\MinecraftWeb\Controllers\Web\InventoryController;
use Warext\MinecraftWeb\Controllers\Web\PageController;
use Warext\MinecraftWeb\Controllers\Web\PaymentController;
use Warext\MinecraftWeb\Controllers\Web\StoreController;
use Warext\MinecraftWeb\Controllers\Web\ThemeAssetController;
use Warext\MinecraftWeb\Controllers\Web\WalletController;
use Warext\MinecraftWeb\Controllers\Web\LocaleController;
use Warext\MinecraftWeb\Http\Middleware\AuthMiddleware;
use Warext\MinecraftWeb\Http\Middleware\CsrfMiddleware;
use Warext\MinecraftWeb\Routing\Router;

return static function (
    Router $router,
    ThemeAssetController $themeAssets,
    AuthController $controller,
    PageController $pages,
    StoreController $store,
    CartOrderController $cartOrders,
    WalletController $wallet,
    InventoryController $inventory,
    PaymentController $payments,
    LocaleController $locale,
    AuthMiddleware $auth,
    CsrfMiddleware $csrf
): void {
    $router->get('/theme-asset', [$themeAssets, 'show'], 'theme.asset');
    $router->get('/dil/{locale}', [$locale, 'choose'], 'locale.choose');
    $router->get('/manifest/{locale}.webmanifest', [$locale, 'manifest'], 'locale.manifest');
    $router->get('/login', [$controller, 'loginForm'], 'auth.login');
    $router->post('/login', [$controller, 'login'], 'auth.login.submit', [$csrf]);
    $router->get('/login/tfa', [$controller, 'twoFactorLoginForm'], 'auth.tfa.login');
    $router->post('/login/tfa', [$controller, 'verifyTwoFactorLogin'], 'auth.tfa.login.verify', [$csrf]);
    $router->post('/login/tfa/cancel', [$controller, 'cancelTwoFactorLogin'], 'auth.tfa.login.cancel', [$csrf]);
    $router->get('/auth/{provider}/start', [$controller, 'socialStart'], 'auth.social.start');
    $router->get('/auth/{provider}/callback', [$controller, 'socialCallback'], 'auth.social.callback');
    $router->get('/register', [$controller, 'registerForm'], 'auth.register');
    $router->post('/register', [$controller, 'register'], 'auth.register.submit', [$csrf]);
    $router->get('/password/forgot', [$controller, 'forgotForm'], 'auth.forgot');
    $router->post('/password/forgot', [$controller, 'forgot'], 'auth.forgot.submit', [$csrf]);
    $router->get('/password/reset', [$controller, 'resetForm'], 'auth.reset');
    $router->post('/password/reset', [$controller, 'reset'], 'auth.reset.submit', [$csrf]);
    $router->get('/email/verify', [$controller, 'verifyEmail'], 'auth.email.verify');
    $router->get('/integrations/discord/start', [$controller, 'discordStart'], 'discord.link.start', [$auth]);
    $router->get('/integrations/discord/callback', [$controller, 'discordCallback'], 'discord.link.callback');
    $router->post('/integrations/discord/unlink', [$controller, 'discordUnlink'], 'discord.link.unlink', [$auth, $csrf]);
    $router->post('/integrations/google/unlink', [$controller, 'googleUnlink'], 'google.link.unlink', [$auth, $csrf]);
    $router->post('/integrations/github/unlink', [$controller, 'githubUnlink'], 'github.link.unlink', [$auth, $csrf]);
    $router->get('/sayfa/{slug}', [$pages, 'show'], 'pages.show');
    $router->get('/pro', [$pages, 'pro'], 'premium.index');
    $router->get('/sunucu', [$pages, 'server'], 'pages.server');
    $router->get('/uyeler', [$pages, 'members'], 'members.index');
    $router->get('/members', [$pages, 'members'], 'members.index.alias');
    $router->get('/magaza', [$store, 'index'], 'store.index');
    $router->get('/magaza/kategori/{slug}', [$store, 'category'], 'store.category');
    $router->get('/magaza/urun/{slug}', [$store, 'product'], 'store.product');
    $router->get('/favoriler', [$store, 'favoriteIndex'], 'store.favorites', [$auth]);
    $router->post('/favoriler/degistir', [$store, 'favoriteToggle'], 'store.favorites.toggle', [$auth, $csrf]);

    $router->get('/cuzdan', [$wallet, 'index'], 'wallet.index', [$auth]);
    $router->post('/cuzdan/yukle', [$wallet, 'topup'], 'wallet.topup', [$auth, $csrf]);
    $router->get('/wallet', [$wallet, 'index'], 'wallet.index.alias', [$auth]);

    $router->get('/envanter', [$inventory, 'index'], 'inventory.index', [$auth]);
    $router->get('/inventory', [$inventory, 'index'], 'inventory.index.alias', [$auth]);
    $router->post(
        '/envanter/{id}/claim',
        [$inventory, 'claim'],
        'inventory.claim',
        [$auth, $csrf]
    );

    $router->get('/sepet', [$cartOrders, 'cart'], 'cart.index', [$auth]);
    $router->get('/cart', [$cartOrders, 'cart'], 'cart.index.alias', [$auth]);
    $router->post('/sepet/ekle', [$cartOrders, 'add'], 'cart.add', [$auth, $csrf]);
    $router->post('/sepet/guncelle', [$cartOrders, 'update'], 'cart.update', [$auth, $csrf]);
    $router->post('/sepet/kaldir', [$cartOrders, 'remove'], 'cart.remove', [$auth, $csrf]);
    $router->post('/sepet/temizle', [$cartOrders, 'clear'], 'cart.clear', [$auth, $csrf]);
    $router->post('/checkout', [$cartOrders, 'checkout'], 'checkout', [$auth, $csrf]);
    $router->get('/siparisler', [$cartOrders, 'orders'], 'orders.index', [$auth]);
    $router->get('/orders', [$cartOrders, 'orders'], 'orders.index.alias', [$auth]);
    $router->get('/siparisler/{id}', [$cartOrders, 'order'], 'orders.show', [$auth]);
    $router->post('/siparisler/{id}/iptal', [$cartOrders, 'cancel'], 'orders.cancel', [$auth, $csrf]);
    $router->post('/siparisler/{id}/cuzdanla-ode', [$cartOrders, 'payWallet'], 'orders.wallet.pay', [$auth, $csrf]);

    $router->get('/siparisler/{id}/odeme', [$payments, 'choose'], 'payments.choose', [$auth]);
    $router->post('/siparisler/{id}/odeme', [$payments, 'start'], 'payments.start_selected', [$auth, $csrf]);
    $router->get('/siparisler/{id}/odeme/{gateway}', [$payments, 'form'], 'payments.form', [$auth]);
    $router->post('/siparisler/{id}/odeme/{gateway}', [$payments, 'start'], 'payments.start', [$auth, $csrf]);
    $router->get('/odemeler/{publicId}', [$payments, 'checkout'], 'payments.checkout', [$auth]);
    $router->get('/payments/bank-transfer/{publicId}', [$payments, 'bankTransferInstructions'], 'payments.bank_transfer', [$auth]);
    $router->get('/payments/return/{gateway}/{publicId}/{result}', [$payments, 'returnPage'], 'payments.return', [$auth]);
    $router->post('/payments/callback/{gateway}', [$payments, 'callback'], 'payments.callback');

    $router->get('/oyuncu/{username}', [$controller, 'publicProfile'], 'profile.public');
    $router->get('/profile', [$controller, 'profile'], 'profile', [$auth]);
    $router->get('/account', [$controller, 'profile'], 'profile.alias', [$auth]);
    $router->get('/profile/sessions', [$controller, 'sessions'], 'profile.sessions', [$auth]);
    $router->post('/profile/sessions/revoke', [$controller, 'revokeSession'], 'profile.sessions.revoke', [$auth, $csrf]);
    $router->post('/profile/sessions/revoke-all', [$controller, 'revokeAllSessions'], 'profile.sessions.revoke_all', [$auth, $csrf]);
    $router->get('/profile/tfa', [$controller, 'twoFactorSettings'], 'profile.tfa', [$auth]);
    $router->post('/profile/tfa/enable', [$controller, 'enableTwoFactor'], 'profile.tfa.enable', [$auth, $csrf]);
    $router->post('/profile/tfa/disable', [$controller, 'disableTwoFactor'], 'profile.tfa.disable', [$auth, $csrf]);
    $router->post('/profile', [$controller, 'updateProfile'], 'profile.update', [$auth, $csrf]);
    $router->post('/logout', [$controller, 'logout'], 'auth.logout', [$auth, $csrf]);
};
