<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Controllers\Api;

use Warext\MinecraftWeb\Auth\AuthService;
use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;
use Warext\MinecraftWeb\Repositories\ContentRepository;
use Warext\MinecraftWeb\Repositories\MinecraftServerRepository;
use Warext\MinecraftWeb\Repositories\OrderRepository;
use Warext\MinecraftWeb\Repositories\StoreCategoryRepository;
use Warext\MinecraftWeb\Repositories\StoreProductRepository;
use Warext\MinecraftWeb\Repositories\UserRepository;
use Warext\MinecraftWeb\Repositories\WalletRepository;
use Warext\MinecraftWeb\Services\Api\ApiRateLimiter;
use Warext\MinecraftWeb\Services\Api\ApiTokenService;
use Warext\MinecraftWeb\Services\Store\StorePricingService;

final class ApiV1Controller
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly ApiTokenService $tokens,
        private readonly ApiRateLimiter $rateLimiter,
        private readonly UserRepository $users,
        private readonly StoreCategoryRepository $categories,
        private readonly StoreProductRepository $products,
        private readonly StorePricingService $pricing,
        private readonly OrderRepository $orders,
        private readonly WalletRepository $wallets,
        private readonly ContentRepository $content,
        private readonly MinecraftServerRepository $servers
    ) {
    }

    /** @param array<string,string> $params */
    public function tokenIndex(Request $request, array $params = []): Response
    {
        $userId = $this->auth->currentUserId();
        if ($userId === null) {
            return $this->error(401, 'unauthorized', 'Authentication is required.');
        }

        return $this->ok(['tokens' => $this->tokens->listForUser($userId)]);
    }

    /** @param array<string,string> $params */
    public function tokenCreate(Request $request, array $params = []): Response
    {
        $userId = $this->auth->currentUserId();
        if ($userId === null) {
            return $this->error(401, 'unauthorized', 'Authentication is required.');
        }

        $name = (string) $request->body('name', '');
        $rawScopes = $request->body('scopes', []);
        if (is_string($rawScopes)) {
            $rawScopes = array_filter(array_map('trim', explode(',', $rawScopes)));
        }
        $scopes = is_array($rawScopes)
            ? array_values(array_filter($rawScopes, 'is_string'))
            : [];

        $daysRaw = $request->body('expires_in_days', '90');
        $days = $daysRaw === '' || $daysRaw === null ? null : (int) $daysRaw;

        try {
            $created = $this->tokens->createToken(
                $userId,
                $name,
                $scopes,
                $days,
                $request->ip(),
                $request->userAgent()
            );
        } catch (\InvalidArgumentException $exception) {
            return $this->error(422, 'validation_error', $exception->getMessage());
        }

        return $this->ok($created, [], 201);
    }

    /** @param array<string,string> $params */
    public function tokenRevoke(Request $request, array $params = []): Response
    {
        $userId = $this->auth->currentUserId();
        if ($userId === null) {
            return $this->error(401, 'unauthorized', 'Authentication is required.');
        }

        $tokenId = isset($params['id']) && ctype_digit($params['id']) ? (int) $params['id'] : 0;
        if ($tokenId < 1 || !$this->tokens->revoke($userId, $tokenId, $request->ip(), $request->userAgent())) {
            return $this->error(404, 'token_not_found', 'API token was not found.');
        }

        return $this->ok(['revoked' => true]);
    }

    /** @param array<string,string> $params */
    public function account(Request $request, array $params = []): Response
    {
        return $this->guard($request, 'account:read', function (int $userId, array $_token): Response {
            $user = $this->users->findById($userId);
            if ($user === null) {
                return $this->error(404, 'account_not_found', 'Account was not found.');
            }

            return $this->ok([
                'id' => (string) $user['public_id'],
                'username' => (string) $user['username'],
                'email' => (string) $user['email'],
                'status' => (string) $user['status'],
                'email_verified_at' => $user['email_verified_at'],
                'display_name' => $user['display_name'],
                'bio' => $user['bio'],
                'minecraft_username' => $user['minecraft_username'],
                'profile_public' => (bool) $user['profile_public'],
                'created_at' => $user['created_at'],
            ]);
        });
    }

    /** @param array<string,string> $params */
    public function storeCategories(Request $request, array $params = []): Response
    {
        return $this->guard($request, 'store:read', function (int $_userId, array $_token): Response {
            $rows = array_map(
                static fn(array $row): array => [
                    'name' => (string) $row['name'],
                    'slug' => (string) $row['slug'],
                    'description' => $row['description'],
                    'image_url' => $row['image_url'],
                ],
                $this->categories->all(true)
            );

            return $this->ok(['items' => $rows], ['count' => count($rows)]);
        });
    }

    /** @param array<string,string> $params */
    public function storeProducts(Request $request, array $params = []): Response
    {
        return $this->guard($request, 'store:read', function (int $_userId, array $_token) use ($request): Response {
            $categoryId = null;
            $categorySlug = trim((string) $request->query('category', ''));
            if ($categorySlug !== '') {
                $category = $this->categories->findPublicBySlug($categorySlug);
                if ($category === null) {
                    return $this->error(404, 'category_not_found', 'Store category was not found.');
                }
                $categoryId = (int) $category['id'];
            }

            $rows = array_map(fn(array $row): array => $this->productPayload($row), $this->products->publicCatalog($categoryId));
            return $this->paginated($rows, $request);
        });
    }

    /** @param array<string,string> $params */
    public function storeProduct(Request $request, array $params = []): Response
    {
        return $this->guard($request, 'store:read', function (int $_userId, array $_token) use ($params): Response {
            $row = $this->products->findPublicBySlug((string) ($params['slug'] ?? ''));
            return $row === null
                ? $this->error(404, 'product_not_found', 'Store product was not found.')
                : $this->ok($this->productPayload($row));
        });
    }

    /** @param array<string,string> $params */
    public function orders(Request $request, array $params = []): Response
    {
        return $this->guard($request, 'orders:read', function (int $userId, array $_token) use ($request): Response {
            $rows = array_map(fn(array $row): array => $this->orderPayload($row), $this->orders->forUser($userId, 200));
            return $this->paginated($rows, $request);
        });
    }

    /** @param array<string,string> $params */
    public function order(Request $request, array $params = []): Response
    {
        return $this->guard($request, 'orders:read', function (int $userId, array $_token) use ($params): Response {
            $id = isset($params['id']) && ctype_digit($params['id']) ? (int) $params['id'] : 0;
            $row = $id > 0 ? $this->orders->findForUser($id, $userId) : null;
            if ($row === null) {
                return $this->error(404, 'order_not_found', 'Order was not found.');
            }

            $items = array_map(
                static fn(array $item): array => [
                    'product_id' => (string) $item['product_public_id_snapshot'],
                    'name' => (string) $item['product_name_snapshot'],
                    'slug' => (string) $item['product_slug_snapshot'],
                    'sku' => (string) $item['sku_snapshot'],
                    'quantity' => (int) $item['quantity'],
                    'unit_price_minor' => (int) $item['unit_price_minor'],
                    'line_total_minor' => (int) $item['line_total_minor'],
                ],
                $this->orders->items($id)
            );

            return $this->ok($this->orderPayload($row) + ['items' => $items]);
        });
    }

    /** @param array<string,string> $params */
    public function wallet(Request $request, array $params = []): Response
    {
        return $this->guard($request, 'wallet:read', function (int $userId, array $_token): Response {
            $wallet = $this->wallets->findByUser($userId);
            if ($wallet === null) {
                return $this->error(404, 'wallet_not_found', 'Wallet was not found.');
            }

            return $this->ok([
                'currency' => (string) $wallet['currency'],
                'balance_minor' => (int) $wallet['balance_minor'],
                'updated_at' => $wallet['updated_at'],
            ]);
        });
    }

    /** @param array<string,string> $params */
    public function walletTransactions(Request $request, array $params = []): Response
    {
        return $this->guard($request, 'wallet:read', function (int $userId, array $_token) use ($request): Response {
            $rows = array_map(
                static fn(array $row): array => [
                    'id' => (string) $row['public_id'],
                    'type' => (string) $row['transaction_type'],
                    'amount_minor' => (int) $row['amount_minor'],
                    'balance_before_minor' => (int) $row['balance_before_minor'],
                    'balance_after_minor' => (int) $row['balance_after_minor'],
                    'currency' => (string) $row['currency'],
                    'reference_type' => $row['reference_type'],
                    'reference_id' => $row['reference_id'],
                    'reason' => $row['reason'],
                    'created_at' => $row['created_at'],
                ],
                $this->wallets->historyForUser($userId, 200)
            );
            return $this->paginated($rows, $request);
        });
    }

    /** @param array<string,string> $params */
    public function news(Request $request, array $params = []): Response
    {
        return $this->guard($request, 'news:read', function (int $_userId, array $_token) use ($request): Response {
            $category = trim((string) $request->query('category', ''));
            $rows = array_map(
                static fn(array $row): array => [
                    'slug' => (string) $row['slug'],
                    'title' => (string) $row['title'],
                    'excerpt' => $row['excerpt'],
                    'category' => $row['category_slug'],
                    'author' => $row['author_username'],
                    'published_at' => $row['published_at'],
                ],
                $this->content->publishedPosts($category !== '' ? $category : null, 100)
            );
            return $this->paginated($rows, $request);
        });
    }

    /** @param array<string,string> $params */
    public function newsItem(Request $request, array $params = []): Response
    {
        return $this->guard($request, 'news:read', function (int $_userId, array $_token) use ($params): Response {
            $row = $this->content->publishedPostBySlug((string) ($params['slug'] ?? ''));
            if ($row === null) {
                return $this->error(404, 'news_not_found', 'News item was not found.');
            }

            return $this->ok([
                'slug' => (string) $row['slug'],
                'title' => (string) $row['title'],
                'excerpt' => $row['excerpt'],
                'body_html' => (string) $row['body_html'],
                'category' => $row['category_slug'],
                'author' => $row['author_username'],
                'published_at' => $row['published_at'],
                'updated_at' => $row['updated_at'],
            ]);
        });
    }

    /** @param array<string,string> $params */
    public function servers(Request $request, array $params = []): Response
    {
        return $this->guard($request, 'server:read', function (int $_userId, array $_token): Response {
            $rows = [];
            foreach ($this->servers->publicEnabled() as $server) {
                $rows[] = [
                    'id' => (string) $server['public_id'],
                    'name' => (string) $server['name'],
                    'slug' => (string) $server['slug'],
                    'public_address' => $server['public_address'] !== null
                        ? (string) $server['public_address']
                        : null,
                    'port' => (int) $server['port'],
                    'primary' => (bool) $server['is_primary'],
                    'health_status' => (string) $server['health_status'],
                    'last_checked_at' => $server['last_checked_at'],
                    'last_latency_ms' => $server['last_latency_ms'] !== null ? (int) $server['last_latency_ms'] : null,
                    'online_players' => $server['online_players'] !== null ? (int) $server['online_players'] : null,
                    'max_players' => $server['max_players'] !== null ? (int) $server['max_players'] : null,
                ];
            }

            return $this->ok(['items' => $rows], ['count' => count($rows)]);
        });
    }

    /** @param array<string,string> $params */
    public function schema(Request $request, array $params = []): Response
    {
        return $this->ok([
            'version' => 'v1',
            'openapi' => '/api/v1/openapi.json',
            'authentication' => 'Authorization: Bearer <token>',
            'token_prefix' => 'wxt_',
            'scopes' => ApiTokenService::SCOPES,
            'rate_limit' => ['requests' => 120, 'window_seconds' => 60],
            'endpoints' => [
                'GET /api/v1/account' => 'account:read',
                'GET /api/v1/store/categories' => 'store:read',
                'GET /api/v1/store/products' => 'store:read',
                'GET /api/v1/store/products/{slug}' => 'store:read',
                'GET /api/v1/orders' => 'orders:read',
                'GET /api/v1/orders/{id}' => 'orders:read',
                'GET /api/v1/wallet' => 'wallet:read',
                'GET /api/v1/wallet/transactions' => 'wallet:read',
                'GET /api/v1/news' => 'news:read',
                'GET /api/v1/news/{slug}' => 'news:read',
                'GET /api/v1/servers' => 'server:read',
                'GET /api/v1/discord/linked-users' => 'discord:sync',
            ],
        ]);
    }

    /** @param array<string,string> $params */
    public function openApi(Request $request, array $params = []): Response
    {
        $path = dirname(__DIR__, 3) . '/docs/api/openapi.json';
        $contents = is_file($path) ? file_get_contents($path) : false;
        $document = is_string($contents) ? json_decode($contents, true) : null;
        if (!is_array($document) || json_last_error() !== JSON_ERROR_NONE) {
            return $this->error(503, 'api_schema_unavailable', 'The API schema is unavailable.');
        }

        return Response::json($document);
    }

    /**
     * @param callable(int,array{id:int,user_id:int,scopes:list<string>}):Response $handler
     */
    private function guard(Request $request, string $scope, callable $handler): Response
    {
        try {
            $token = $this->tokens->authenticate(
                (string) ($request->header('Authorization') ?? ''),
                $request->ip()
            );
        } catch (\InvalidArgumentException $exception) {
            return $this->error(401, 'invalid_token', $exception->getMessage())
                ->withHeader('WWW-Authenticate', 'Bearer');
        }

        if (!in_array($scope, $token['scopes'], true)) {
            return $this->error(403, 'insufficient_scope', 'The API token does not grant this scope.')
                ->withHeader('WWW-Authenticate', 'Bearer scope="' . $scope . '"');
        }

        $rate = $this->rateLimiter->consume($token['id']);
        if (!$rate['allowed']) {
            return $this->error(429, 'rate_limited', 'API rate limit exceeded.')
                ->withHeader('Retry-After', (string) max(1, $rate['reset'] - time()))
                ->withHeader('X-RateLimit-Limit', (string) $rate['limit'])
                ->withHeader('X-RateLimit-Remaining', '0')
                ->withHeader('X-RateLimit-Reset', (string) $rate['reset']);
        }

        $response = $handler($token['user_id'], $token);

        return $response
            ->withHeader('X-RateLimit-Limit', (string) $rate['limit'])
            ->withHeader('X-RateLimit-Remaining', (string) $rate['remaining'])
            ->withHeader('X-RateLimit-Reset', (string) $rate['reset']);
    }

    /**
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    private function productPayload(array $row): array
    {
        $price = $this->pricing->price($row);

        return [
            'id' => (string) $row['public_id'],
            'sku' => (string) $row['sku'],
            'name' => (string) $row['name'],
            'slug' => (string) $row['slug'],
            'short_description' => $row['short_description'],
            'description' => $row['description'],
            'category' => [
                'name' => (string) $row['category_name'],
                'slug' => (string) $row['category_slug'],
            ],
            'price' => [
                'base_minor' => $price['base_minor'],
                'effective_minor' => $price['effective_minor'],
                'compare_minor' => $price['compare_minor'],
                'currency' => $price['currency'],
            ],
            'stock_mode' => (string) $row['stock_mode'],
            'stock_quantity' => $row['stock_mode'] === 'finite' ? (int) $row['stock_quantity'] : null,
            'featured' => (bool) $row['is_featured'],
            'cover_image' => $row['cover_image'] ?? null,
        ];
    }

    /**
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    private function orderPayload(array $row): array
    {
        return [
            'id' => (string) $row['public_id'],
            'number' => (string) $row['order_number'],
            'status' => (string) $row['status'],
            'currency' => (string) $row['currency'],
            'subtotal_minor' => (int) $row['subtotal_minor'],
            'discount_minor' => (int) $row['discount_minor'],
            'tax_minor' => (int) ($row['tax_minor'] ?? 0),
            'tax_rate_percent' => (int) ($row['tax_rate_percent'] ?? 0),
            'total_minor' => (int) $row['total_minor'],
            'refunded_minor' => (int) $row['refunded_minor'],
            'minecraft_username' => $row['minecraft_username_snapshot'],
            'created_at' => $row['created_at'],
            'paid_at' => $row['paid_at'],
            'completed_at' => $row['completed_at'],
            'cancelled_at' => $row['cancelled_at'],
        ];
    }

    /** @param list<array<string,mixed>> $rows */
    private function paginated(array $rows, Request $request): Response
    {
        $page = max(1, (int) $request->query('page', 1));
        $perPage = max(1, min(50, (int) $request->query('per_page', 20)));
        $total = count($rows);
        $items = array_slice($rows, ($page - 1) * $perPage, $perPage);

        return $this->ok(
            ['items' => $items],
            [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'pages' => max(1, (int) ceil($total / $perPage)),
            ]
        );
    }

    /**
     * @param array<string,mixed> $data
     * @param array<string,mixed> $meta
     */
    private function ok(array $data, array $meta = [], int $status = 200): Response
    {
        return Response::json([
            'success' => true,
            'data' => $data,
            'error' => null,
            'meta' => $meta,
        ], $status);
    }

    private function error(int $status, string $code, string $message): Response
    {
        return Response::json([
            'success' => false,
            'data' => null,
            'error' => ['code' => $code, 'message' => $message],
            'meta' => [],
        ], $status);
    }
}
