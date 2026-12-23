<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Auth\AuthService;
use Warext\MinecraftWeb\Controllers\Admin\ContentController as AdminContentController;
use Warext\MinecraftWeb\Controllers\Admin\HomepageController as AdminHomepageController;
use Warext\MinecraftWeb\Controllers\Admin\DashboardController;
use Warext\MinecraftWeb\Controllers\Admin\DeliveryController as AdminDeliveryController;
use Warext\MinecraftWeb\Controllers\Admin\IntegrationController as AdminIntegrationController;
use Warext\MinecraftWeb\Controllers\Admin\MinecraftQueueController;
use Warext\MinecraftWeb\Controllers\Admin\MinecraftServerController;
use Warext\MinecraftWeb\Controllers\Admin\OrderController;
use Warext\MinecraftWeb\Controllers\Admin\PaymentController as AdminPaymentController;
use Warext\MinecraftWeb\Controllers\Admin\StoreCampaignController;
use Warext\MinecraftWeb\Controllers\Admin\StoreCategoryController;
use Warext\MinecraftWeb\Controllers\Admin\StoreProductController;
use Warext\MinecraftWeb\Controllers\Admin\SystemController;
use Warext\MinecraftWeb\Controllers\Admin\UpdateController as AdminUpdateController;
use Warext\MinecraftWeb\Controllers\Admin\UserController as AdminUserController;
use Warext\MinecraftWeb\Controllers\Admin\RoleController as AdminRoleController;
use Warext\MinecraftWeb\Controllers\Admin\LanguageController as AdminLanguageController;
use Warext\MinecraftWeb\Controllers\Admin\WalletController as AdminWalletController;
use Warext\MinecraftWeb\Controllers\HealthController;
use Warext\MinecraftWeb\Controllers\Api\ApiV1Controller;
use Warext\MinecraftWeb\Controllers\Api\DiscordSyncApiController;
use Warext\MinecraftWeb\Controllers\Web\AuthController;
use Warext\MinecraftWeb\Controllers\Web\CartOrderController;
use Warext\MinecraftWeb\Controllers\Web\ContentController as WebContentController;
use Warext\MinecraftWeb\Controllers\Web\EditorMediaController;
use Warext\MinecraftWeb\Controllers\Web\InventoryController;
use Warext\MinecraftWeb\Controllers\Web\NotificationController;
use Warext\MinecraftWeb\Controllers\Web\DirectMessageController;
use Warext\MinecraftWeb\Controllers\Web\PageController;
use Warext\MinecraftWeb\Controllers\Web\PaymentController;
use Warext\MinecraftWeb\Controllers\Web\StoreController;
use Warext\MinecraftWeb\Controllers\Web\ThemeAssetController;
use Warext\MinecraftWeb\Controllers\Web\WalletController;
use Warext\MinecraftWeb\Controllers\Web\LocaleController;
use Warext\MinecraftWeb\Services\Localization\LocalePackManager;
use Warext\MinecraftWeb\Core\Application;
use Warext\MinecraftWeb\Database\DatabaseManager;
use Warext\MinecraftWeb\Http\Middleware\AuthMiddleware;
use Warext\MinecraftWeb\Http\Middleware\CsrfMiddleware;
use Warext\MinecraftWeb\Http\Middleware\RememberMeMiddleware;
use Warext\MinecraftWeb\Http\Middleware\ModuleGateMiddleware;
use Warext\MinecraftWeb\Http\Middleware\FreeEditionMiddleware;
use Warext\MinecraftWeb\Http\Middleware\SecureHeadersMiddleware;
use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;
use Warext\MinecraftWeb\Logging\Logger;
use Warext\MinecraftWeb\Repositories\AdminOperationsRepository;
use Warext\MinecraftWeb\Repositories\ApiTokenRepository;
use Warext\MinecraftWeb\Repositories\CartRepository;
use Warext\MinecraftWeb\Repositories\ContentRepository;
use Warext\MinecraftWeb\Repositories\InventoryRepository;
use Warext\MinecraftWeb\Repositories\MinecraftDeliveryQueueRepository;
use Warext\MinecraftWeb\Repositories\MinecraftServerRepository;
use Warext\MinecraftWeb\Repositories\NotificationRepository;
use Warext\MinecraftWeb\Repositories\DirectMessageRepository;
use Warext\MinecraftWeb\Repositories\DiscordAccountRepository;
use Warext\MinecraftWeb\Repositories\DiscordRoleSyncRepository;
use Warext\MinecraftWeb\Repositories\GoogleAccountRepository;
use Warext\MinecraftWeb\Repositories\GithubAccountRepository;
use Warext\MinecraftWeb\Repositories\OrderRepository;
use Warext\MinecraftWeb\Repositories\PageRepository;
use Warext\MinecraftWeb\Repositories\PaymentRepository;
use Warext\MinecraftWeb\Repositories\SettingsRepository;
use Warext\MinecraftWeb\Repositories\ThemeHistoryRepository;
use Warext\MinecraftWeb\Repositories\StoreCampaignRepository;
use Warext\MinecraftWeb\Repositories\StoreCategoryRepository;
use Warext\MinecraftWeb\Repositories\StoreProductLockRepository;
use Warext\MinecraftWeb\Repositories\StoreProductRepository;
use Warext\MinecraftWeb\Repositories\StoreFavoriteRepository;
use Warext\MinecraftWeb\Repositories\UserRepository;
use Warext\MinecraftWeb\Repositories\UpdateRepository;
use Warext\MinecraftWeb\Repositories\WalletRepository;
use Warext\MinecraftWeb\Routing\Router;
use Warext\MinecraftWeb\Security\AppKeyCipher;
use Warext\MinecraftWeb\Security\Csrf;
use Warext\MinecraftWeb\Services\Admin\AdminOperationsService;
use Warext\MinecraftWeb\Services\Api\ApiRateLimiter;
use Warext\MinecraftWeb\Services\Api\ApiTokenService;
use Warext\MinecraftWeb\Services\AuditService;
use Warext\MinecraftWeb\Services\Auth\TwoFactorService;
use Warext\MinecraftWeb\Services\Delivery\DeliveryAdministrationService;
use Warext\MinecraftWeb\Services\Delivery\DeliveryCoordinatorService;
use Warext\MinecraftWeb\Services\Delivery\InventoryService;
use Warext\MinecraftWeb\Services\Content\ContentSanitizer;
use Warext\MinecraftWeb\Services\Content\ContentService;
use Warext\MinecraftWeb\Services\Homepage\HomepageService;
use Warext\MinecraftWeb\Services\Integrations\DiscordAccountLinkService;
use Warext\MinecraftWeb\Services\Integrations\DiscordRoleSyncService;
use Warext\MinecraftWeb\Services\Integrations\SocialLoginService;
use Warext\MinecraftWeb\Services\Integrations\CloudflareTurnstileService;
use Warext\MinecraftWeb\Services\BanService;
use Warext\MinecraftWeb\Services\LoginRateLimiter;
use Warext\MinecraftWeb\Services\Mail\PhpMailSender;
use Warext\MinecraftWeb\Services\Minecraft\MinecraftCommandRenderer;
use Warext\MinecraftWeb\Services\Minecraft\MinecraftDeliveryQueueService;
use Warext\MinecraftWeb\Services\Minecraft\MinecraftHealthService;
use Warext\MinecraftWeb\Services\Minecraft\MinecraftConnectorRouter;
use Warext\MinecraftWeb\Services\Minecraft\MinecraftServerService;
use Warext\MinecraftWeb\Services\Minecraft\MinecraftServerGroupService;
use Warext\MinecraftWeb\Services\Minecraft\RconConnector;
use Warext\MinecraftWeb\Services\Minecraft\WebSendConnector;
use Warext\MinecraftWeb\Services\Minecraft\WebSenderConnector;
use Warext\MinecraftWeb\Services\Notifications\CurlWebhookHttpClient;
use Warext\MinecraftWeb\Services\Notifications\IntegrationService;
use Warext\MinecraftWeb\Services\Notifications\NotificationDeliveryService;
use Warext\MinecraftWeb\Services\Notifications\NotificationService;
use Warext\MinecraftWeb\Services\Notifications\NotificationTemplateRenderer;
use Warext\MinecraftWeb\Services\Notifications\OutboundUrlPolicy;
use Warext\MinecraftWeb\Services\PermissionService;
use Warext\MinecraftWeb\Services\RoleManagementService;
use Warext\MinecraftWeb\Services\Payments\CurlPaymentHttpClient;
use Warext\MinecraftWeb\Services\Payments\Gateways\IyzicoGateway;
use Warext\MinecraftWeb\Services\Payments\Gateways\BankTransferGateway;
use Warext\MinecraftWeb\Services\Payments\PaymentConfigService;
use Warext\MinecraftWeb\Services\Payments\PaymentGatewayRegistry;
use Warext\MinecraftWeb\Services\Payments\PaymentPayloadSanitizer;
use Warext\MinecraftWeb\Services\Payments\PaymentService;
use Warext\MinecraftWeb\Services\Store\CartService;
use Warext\MinecraftWeb\Services\Store\CheckoutTaxService;
use Warext\MinecraftWeb\Services\Store\CheckoutService;
use Warext\MinecraftWeb\Services\Store\OrderDeliveryHandoffService;
use Warext\MinecraftWeb\Services\Store\OrderStateMachine;
use Warext\MinecraftWeb\Services\Store\OrderWorkflowService;
use Warext\MinecraftWeb\Services\Store\StoreCampaignService;
use Warext\MinecraftWeb\Services\Store\StoreCategoryService;
use Warext\MinecraftWeb\Services\Store\StorePricingService;
use Warext\MinecraftWeb\Services\Store\StoreProductService;
use Warext\MinecraftWeb\Services\Theme\ThemePackageManager;
use Warext\MinecraftWeb\Services\Theme\ThemePackageValidator;
use Warext\MinecraftWeb\Services\Theme\ThemeStudioService;
use Warext\MinecraftWeb\Services\UserAdministrationService;
use Warext\MinecraftWeb\Services\Update\BackupManager;
use Warext\MinecraftWeb\Services\Update\UpdateManager;
use Warext\MinecraftWeb\Services\Wallet\WalletPurchaseService;
use Warext\MinecraftWeb\Services\Wallet\WalletService;
use Warext\MinecraftWeb\Services\Wallet\WalletTopupService;
use Warext\MinecraftWeb\Session\SessionManager;
use Warext\MinecraftWeb\Support\Env;
use Warext\MinecraftWeb\Support\RuntimeRequirements;
use Warext\MinecraftWeb\View\ShellContext;
use Warext\MinecraftWeb\View\ThemeManager;
use Warext\MinecraftWeb\View\ViewRenderer;
use Warext\MinecraftWeb\View\Theme\ThemeAssetResolver;
use Warext\MinecraftWeb\View\Theme\ThemePreviewSession;
use Warext\MinecraftWeb\View\Theme\ThemeRegistry;
use Warext\MinecraftWeb\View\Theme\ThemeResolver;
use Warext\MinecraftWeb\View\Theme\ThemeViewResolver;

$basePath = dirname(__DIR__);
define('WAREXT_FREE_EDITION', true);
$env = new Env($basePath . '/.env');
$env->load();

$requiredExtensions = RuntimeRequirements::REQUIRED_EXTENSIONS;

$secureCookies = $env->bool('SESSION_SECURE', true);
$session = new SessionManager(
    $env->get('SESSION_NAME', 'warext_session') ?? 'warext_session',
    $secureCookies,
    $env->get('SESSION_SAME_SITE', 'Lax') ?? 'Lax'
);
$session->start();

$database = new DatabaseManager([
    'host' => $env->get('DB_HOST', '127.0.0.1') ?? '127.0.0.1',
    'port' => (int) ($env->get('DB_PORT', '3306') ?? '3306'),
    'database' => $env->get('DB_DATABASE', '') ?? '',
    'username' => $env->get('DB_USERNAME', '') ?? '',
    'password' => $env->get('DB_PASSWORD', '') ?? '',
    'charset' => $env->get('DB_CHARSET', 'utf8mb4') ?? 'utf8mb4',
]);

$pdo = $database->connection();
$logger = new Logger($basePath . '/storage/logs/app.log');
$csrf = new Csrf();
$router = new Router();

$settings = new SettingsRepository($pdo);
Request::configureTrustedProxyCidrs($settings->get('cloudflare', 'trusted_proxy_cidrs', '') ?? '');
$users = new UserRepository($pdo);
$pages = new PageRepository($pdo);
$content = new ContentRepository($pdo);
$adminOperationsRepository = new AdminOperationsRepository($pdo);
$updateHistory = new UpdateRepository($pdo);
$themeHistory = new ThemeHistoryRepository($pdo);
$minecraftServers = new MinecraftServerRepository($pdo);
$notifications = new NotificationRepository($pdo);
$directMessages = new DirectMessageRepository($pdo);
$discordRoleMappings = new DiscordRoleSyncRepository($pdo);
$apiTokens = new ApiTokenRepository($pdo);
$minecraftQueue = new MinecraftDeliveryQueueRepository($pdo);
$storeCategories = new StoreCategoryRepository($pdo);
$storeProducts = new StoreProductRepository($pdo);
$storeFavorites = new StoreFavoriteRepository($pdo);
$storeCampaigns = new StoreCampaignRepository($pdo);
$carts = new CartRepository($pdo);
$orders = new OrderRepository($pdo);
$inventory = new InventoryRepository($pdo);
$payments = new PaymentRepository($pdo);
$wallets = new WalletRepository($pdo);
$productLocks = new StoreProductLockRepository($pdo);
$audit = new AuditService($pdo);
$contentService = new ContentService($pdo, $content, new ContentSanitizer());
$bans = new BanService($pdo);
$permissions = new PermissionService($pdo);
$apiTokenService = new ApiTokenService($apiTokens, $users, $bans, $audit);
$apiRateLimiter = new ApiRateLimiter($pdo, 120, 60);
$notificationTemplateRenderer = new NotificationTemplateRenderer();
$notificationService = new NotificationService($notifications, $notificationTemplateRenderer);
$rateLimiter = new LoginRateLimiter(
    $pdo,
    $settings->int('security', 'login_max_attempts', 5),
    $settings->int('security', 'login_window_seconds', 900)
);
$mail = new PhpMailSender();
$appKey = $env->get('APP_KEY', '') ?? '';
$cipher = new AppKeyCipher($appKey);
$discordRoleSyncService = new DiscordRoleSyncService($discordRoleMappings, $permissions, $settings, $cipher);
$twoFactor = new TwoFactorService($pdo, $cipher, $audit);

$authService = new AuthService(
    $pdo,
    $users,
    $settings,
    $session,
    $rateLimiter,
    $bans,
    $audit,
    $mail,
    rtrim($env->get('APP_URL', '') ?? '', '/'),
    $secureCookies,
    $twoFactor
);

$outboundUrlPolicy = new OutboundUrlPolicy();
$integrationService = new IntegrationService(
    $notifications,
    $permissions,
    $cipher,
    $outboundUrlPolicy
);
$notificationDeliveryService = new NotificationDeliveryService(
    $notifications,
    $mail,
    new CurlWebhookHttpClient($outboundUrlPolicy),
    $cipher
);
$rcon = new RconConnector();
$minecraftConnector = new MinecraftConnectorRouter($rcon, new WebSendConnector(), new WebSenderConnector());
$serverService = new MinecraftServerService($minecraftServers, $cipher);
$serverGroupService = new MinecraftServerGroupService($minecraftServers);
$healthService = new MinecraftHealthService($minecraftServers, $cipher, $minecraftConnector);
$deliveryService = new MinecraftDeliveryQueueService(
    $minecraftQueue,
    $minecraftServers,
    new MinecraftCommandRenderer(),
    $cipher,
    $minecraftConnector
);
$storeCategoryService = new StoreCategoryService($storeCategories);
$storeProductService = new StoreProductService(
    $storeProducts,
    $storeCategories,
    $minecraftServers
);
$storeCampaignService = new StoreCampaignService(
    $storeCampaigns,
    $storeProducts
);
$storePricing = new StorePricingService($storeCampaigns);
$checkoutTax = new CheckoutTaxService($settings);
$cartService = new CartService($carts, $storeProducts, $storePricing, $checkoutTax);
$checkoutService = new CheckoutService(
    $pdo,
    $carts,
    $orders,
    $storeProducts,
    $productLocks,
    $storePricing,
    $users,
    $checkoutTax
);
$orderStateMachine = new OrderStateMachine();
$deliveryCoordinator = new DeliveryCoordinatorService(
    $orders,
    $inventory,
    $deliveryService
);
$orderHandoff = new OrderDeliveryHandoffService(
    $orders,
    $deliveryService,
    $deliveryCoordinator
);
$inventoryService = new InventoryService(
    $pdo,
    $inventory,
    $users,
    $deliveryService
);
$deliveryAdministration = new DeliveryAdministrationService(
    $pdo,
    $inventory,
    $minecraftQueue
);
$orderWorkflow = new OrderWorkflowService(
    $pdo,
    $orders,
    $productLocks,
    $orderStateMachine,
    $orderHandoff
);
$walletService = new WalletService($pdo, $wallets);
$walletTopupService = new WalletTopupService($pdo, $orders, $users, $walletService);
$walletPurchase = new WalletPurchaseService(
    $pdo,
    $wallets,
    $orders,
    $orderStateMachine,
    $orderHandoff
);
$paymentHttp = new CurlPaymentHttpClient();
$paymentGateways = new PaymentGatewayRegistry([
    new IyzicoGateway($paymentHttp),
    new BankTransferGateway(rtrim($env->get('APP_URL', '') ?? '', '/')),
]);
$paymentConfig = new PaymentConfigService(
    $payments,
    $paymentGateways,
    $cipher
);
$paymentService = new PaymentService(
    $pdo,
    $payments,
    $orders,
    $paymentGateways,
    $paymentConfig,
    $orderStateMachine,
    $orderHandoff,
    new PaymentPayloadSanitizer(),
    rtrim($env->get('APP_URL', '') ?? '', '/'),
    $walletTopupService
);

$coreVersion = trim((string) file_get_contents($basePath . '/VERSION'));
$themeRegistry = new ThemeRegistry($basePath . '/themes', $coreVersion);
$themePreview = new ThemePreviewSession(
    $session,
    $themeRegistry,
    static fn(): ?int => $authService->currentUserId(),
    static fn(int $userId, string $permission): bool => $permissions->can($userId, $permission)
);
$themeResolver = new ThemeResolver($themeRegistry, $settings, $themePreview);
$themeAssets = new ThemeAssetResolver($themeRegistry);
$themeStudio = new ThemeStudioService($pdo, $themeRegistry);
$themeViews = new ThemeViewResolver($themeRegistry, $basePath . '/resources/views');
$themePackageValidator = new ThemePackageValidator(
    $basePath . '/storage/theme-packages/staging',
    $themeRegistry
);
$themePackageManager = new ThemePackageManager(
    $pdo,
    $basePath,
    $basePath . '/storage/theme-packages/staging',
    $basePath . '/storage/theme-packages/backups',
    $settings,
    $themeRegistry,
    $themeResolver,
    $themePackageValidator,
    $themeHistory
);
$themes = new ThemeManager(
    $pdo,
    $settings,
    $themeRegistry,
    $themeResolver,
    $themeAssets,
    $themeStudio
);
$localePacks = new LocalePackManager($basePath);
$views = new ViewRenderer($basePath . '/resources/views', $themeViews, $localePacks);
$themeAssetController = new ThemeAssetController($themeAssets);
$homepageService = new HomepageService(
    $pdo,
    $settings,
    $themes,
    new ContentSanitizer(),
    $audit
);

$adminOperations = new AdminOperationsService(
    $pdo,
    $adminOperationsRepository,
    $settings,
    $themes,
    $audit,
    $basePath,
    $themePackageManager,
    $themeStudio
);
$backupManager = new BackupManager(
    $pdo,
    $basePath,
    $basePath . '/storage/backups'
);
$updateManager = new UpdateManager(
    $pdo,
    $basePath,
    $basePath . '/storage/updates',
    $backupManager,
    $updateHistory
);
$shell = new ShellContext(
    $settings,
    $pages,
    $themes,
    $authService,
    $permissions,
    $minecraftServers,
    $notifications,
    $carts,
    $wallets,
    $users,
    $pdo,
    $localePacks
);
$views->setSharedProvider(static fn(): array => $shell->build());

$authMiddleware = new AuthMiddleware($authService);
$csrfMiddleware = new CsrfMiddleware($csrf);

$socialLoginService = new SocialLoginService($session, [
    'discord' => [
        'client_id' => $env->get('DISCORD_CLIENT_ID', '') ?? '',
        'client_secret' => $env->get('DISCORD_CLIENT_SECRET', '') ?? '',
        'redirect_uri' => trim($env->get('DISCORD_LOGIN_REDIRECT_URI', '') ?? '')
            ?: rtrim($env->get('APP_URL', '') ?? '', '/') . '/auth/discord/callback',
    ],
    'google' => [
        'client_id' => $env->get('GOOGLE_CLIENT_ID', '') ?? '',
        'client_secret' => $env->get('GOOGLE_CLIENT_SECRET', '') ?? '',
        'redirect_uri' => trim($env->get('GOOGLE_REDIRECT_URI', '') ?? '')
            ?: rtrim($env->get('APP_URL', '') ?? '', '/') . '/auth/google/callback',
    ],
    'github' => [
        'client_id' => $env->get('GITHUB_CLIENT_ID', '') ?? '',
        'client_secret' => $env->get('GITHUB_CLIENT_SECRET', '') ?? '',
        'redirect_uri' => trim($env->get('GITHUB_REDIRECT_URI', '') ?? '')
            ?: rtrim($env->get('APP_URL', '') ?? '', '/') . '/auth/github/callback',
    ],
], $settings, $cipher);
$cloudflareTurnstileService = new CloudflareTurnstileService($settings, $cipher);
$authController = new AuthController(
    $authService,
    $views,
    $csrf,
    $orders,
    $inventory,
    new DiscordAccountLinkService(
        new DiscordAccountRepository($pdo),
        $session,
        $env->get('DISCORD_CLIENT_ID', '') ?? '',
        $env->get('DISCORD_CLIENT_SECRET', '') ?? '',
        trim($env->get('DISCORD_REDIRECT_URI', '') ?? '')
            ?: rtrim($env->get('APP_URL', '') ?? '', '/') . '/integrations/discord/callback',
        $socialLoginService
    ),
    $socialLoginService,
    new DiscordAccountRepository($pdo),
    new GoogleAccountRepository($pdo),
    new GithubAccountRepository($pdo),
    $users,
    $cloudflareTurnstileService
);
$notificationController = new NotificationController(
    $authService,
    $notifications,
    $notificationService,
    $views,
    $csrf
);
$directMessageController = new DirectMessageController($authService, $directMessages, $views, $csrf);
$pageController = new PageController($pages, $views, $csrf, $users, $minecraftServers);
$contentController = new WebContentController(
    $authService,
    $content,
    $contentService,
    $views,
    $csrf
);
$editorMediaController = new EditorMediaController($authService, $basePath);
$storeController = new StoreController(
    $authService,
    $storeCategories,
    $storeProducts,
    $storeFavorites,
    $storePricing,
    $storeProductService,
    $views,
    $csrf,
    rtrim($env->get('APP_URL', '') ?? '', '/')
);
$cartOrderController = new CartOrderController(
    $authService,
    $cartService,
    $checkoutService,
    $orders,
    $orderWorkflow,
    $walletService,
    $walletPurchase,
    $audit,
    $views,
    $csrf
);
$walletController = new WalletController(
    $authService,
    $walletService,
    $walletTopupService,
    $paymentService,
    $views,
    $csrf
);
$inventoryController = new InventoryController(
    $authService,
    $inventoryService,
    $audit,
    $views,
    $csrf
);
$paymentController = new PaymentController(
    $authService,
    $orders,
    $paymentService,
    $paymentGateways,
    $audit,
    $views,
    $csrf
);
$apiController = new ApiV1Controller(
    $authService,
    $apiTokenService,
    $apiRateLimiter,
    $users,
    $storeCategories,
    $storeProducts,
    $storePricing,
    $orders,
    $wallets,
    $content,
    $minecraftServers
);
$discordSyncApiController = new DiscordSyncApiController(
    $apiTokenService,
    $apiRateLimiter,
    $discordRoleSyncService
);

$userAdministration = new UserAdministrationService($users, $permissions, $bans, $audit);
$adminUserController = new AdminUserController(
    $authService,
    $users,
    $permissions,
    $bans,
    $userAdministration,
    $views,
    $csrf
);
$roleManagement = new RoleManagementService($pdo, $audit);
$adminRoleController = new AdminRoleController(
    $authService,
    $permissions,
    $roleManagement,
    $views,
    $csrf
);
$adminLanguageController = new AdminLanguageController($localePacks, $views, $csrf);
$dashboardController = new DashboardController(
    $views,
    $adminOperations,
    trim((string) file_get_contents($basePath . '/VERSION')),
    $authService,
    $permissions
);
$systemController = new SystemController(
    $authService,
    $adminOperations,
    $views,
    $csrf
);
$adminHomepageController = new AdminHomepageController(
    $authService,
    $homepageService,
    $views,
    $csrf
);
$adminUpdateController = new AdminUpdateController(
    $authService,
    $updateManager,
    $backupManager,
    $updateHistory,
    $audit,
    $views,
    $csrf,
    trim((string) file_get_contents($basePath . '/VERSION'))
);
$minecraftServerController = new MinecraftServerController(
    $authService,
    $minecraftServers,
    $serverService,
    $healthService,
    $serverGroupService,
    $audit,
    $views,
    $csrf
);
$minecraftQueueController = new MinecraftQueueController(
    $authService,
    $minecraftQueue,
    $deliveryService,
    $minecraftServers,
    $audit,
    $views,
    $csrf
);
$storeCategoryController = new StoreCategoryController(
    $authService,
    $storeCategories,
    $storeCategoryService,
    $audit,
    $views,
    $csrf
);
$storeProductController = new StoreProductController(
    $authService,
    $storeProducts,
    $storeCategories,
    $minecraftServers,
    $storeProductService,
    $audit,
    $views,
    $csrf
);
$storeCampaignController = new StoreCampaignController(
    $authService,
    $storeCampaigns,
    $storeProducts,
    $storeCampaignService,
    $audit,
    $views,
    $csrf
);
$adminOrderController = new OrderController(
    $authService,
    $orders,
    $orderWorkflow,
    $audit,
    $views,
    $csrf
);
$adminDeliveryController = new AdminDeliveryController(
    $authService,
    $minecraftQueue,
    $inventory,
    $deliveryAdministration,
    $audit,
    $views,
    $csrf
);
$adminWalletController = new AdminWalletController(
    $authService,
    $wallets,
    $walletService,
    $audit,
    $views,
    $csrf
);
$adminPaymentController = new AdminPaymentController(
    $authService,
    $payments,
    $paymentConfig,
    $paymentGateways,
    $paymentService,
    $audit,
    $views,
    $csrf
);
$adminContentController = new AdminContentController(
    $authService,
    $content,
    $contentService,
    $audit,
    $views,
    $csrf
);
$adminIntegrationController = new AdminIntegrationController(
    $authService,
    $notifications,
    $integrationService,
    $discordRoleSyncService,
    $apiTokenService,
    $notificationDeliveryService,
    $audit,
    $views,
    $csrf,
    $socialLoginService,
    $cloudflareTurnstileService
);

$router->get(
    '/',
    static function (Request $request, array $params) use ($views, $csrf, $basePath, $homepageService): Response {
        return Response::html(
            $views->page('home', [
                'csrf' => $csrf->token(),
                'pageTitle' => 'Ana Sayfa',
                'version' => trim((string) file_get_contents($basePath . '/VERSION')),
                'homepageSections' => $homepageService->publicSections(),
            ])
        );
    },
    'home'
);

$health = new HealthController($basePath, $requiredExtensions, $database);
$router->get('/health', $health, 'health');
$router->group(['prefix' => '/api/v1'], static function (Router $router) use ($health): void {
    $router->get('/health', $health, 'api.v1.health');
});

$apiRoutes = require $basePath . '/routes/api.php';
$apiRoutes($router, $apiController, $discordSyncApiController, $csrfMiddleware);

$router->post(
    '/session/csrf-rotate',
    static function (Request $request, array $params) use ($csrf): Response {
        $csrf->rotate();
        return Response::json([
            'success' => true,
            'data' => ['token' => $csrf->token()],
            'error' => null,
            'meta' => [],
        ]);
    },
    'session.csrf.rotate',
    [$csrfMiddleware]
);

$webRoutes = require $basePath . '/routes/web.php';
$localeController = new LocaleController($localePacks);
$webRoutes(
    $router,
    $themeAssetController,
    $authController,
    $pageController,
    $storeController,
    $cartOrderController,
    $walletController,
    $inventoryController,
    $paymentController,
    $localeController,
    $authMiddleware,
    $csrfMiddleware
);

$messageRoutes = require $basePath . '/routes/messages.php';
$messageRoutes($router, $directMessageController, $authMiddleware, $csrfMiddleware);

$adminRoutes = require $basePath . '/routes/admin.php';
$adminRoutes(
    $router,
    $dashboardController,
    $adminUserController,
    $adminRoleController,
    $minecraftServerController,
    $minecraftQueueController,
    $storeCategoryController,
    $storeProductController,
    $storeCampaignController,
    $adminOrderController,
    $adminWalletController,
    $adminPaymentController,
    $adminDeliveryController,
    $systemController,
    $adminHomepageController,
    $adminUpdateController,
    $authMiddleware,
    $csrfMiddleware,
    $authService,
    $permissions,
    $adminLanguageController
);


$contentRoutes = require $basePath . '/routes/content.php';
$contentRoutes(
    $router,
    $contentController,
    $adminContentController,
    $authMiddleware,
    $csrfMiddleware,
    $authService,
    $permissions
);

$notificationIntegrationRoutes = require $basePath . '/routes/notifications_integrations.php';
$notificationIntegrationRoutes(
    $router,
    $notificationController,
    $adminIntegrationController,
    $authMiddleware,
    $csrfMiddleware,
    $authService,
    $permissions
);

return new Application(
    $router,
    $logger,
    $views,
    $env->bool('APP_DEBUG', false),
    [new SecureHeadersMiddleware(), new RememberMeMiddleware($authService), new FreeEditionMiddleware(), new ModuleGateMiddleware($pdo)]
);
