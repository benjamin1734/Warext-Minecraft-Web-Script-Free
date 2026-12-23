<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Controllers\Web;

use Warext\MinecraftWeb\Auth\AuthService;
use Warext\MinecraftWeb\Http\HttpException;
use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;
use Warext\MinecraftWeb\Repositories\StoreCategoryRepository;
use Warext\MinecraftWeb\Repositories\StoreProductRepository;
use Warext\MinecraftWeb\Repositories\StoreFavoriteRepository;
use Warext\MinecraftWeb\Security\Csrf;
use Warext\MinecraftWeb\Services\Store\CatalogPaginator;
use Warext\MinecraftWeb\Services\Store\StorePricingService;
use Warext\MinecraftWeb\Services\Store\StoreProductService;
use Warext\MinecraftWeb\View\ViewRenderer;

final class StoreController
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly StoreCategoryRepository $categories,
        private readonly StoreProductRepository $products,
        private readonly StoreFavoriteRepository $favorites,
        private readonly StorePricingService $pricing,
        private readonly StoreProductService $productService,
        private readonly ViewRenderer $views,
        private readonly Csrf $csrf,
        private readonly string $appUrl
    ) {
    }

    /** @param array<string,string> $params */
    public function index(Request $request, array $params = []): Response
    {
        $categories = $this->categories->all(true);
        $filters = $this->catalogFilters($request);
        $pagination = $this->catalogListing(null, $filters, $this->requestedPage($request));
        $featuredCategoryId = $this->products->firstFeaturedPublicCategoryId(null, $filters);
        $favoriteStates = $this->withFavoriteStates($pagination['items']);
        foreach ($pagination['items'] as &$item) $item['is_favorite'] = $favoriteStates[(int) $item['id']] ?? false;
        unset($item);

        return Response::html(
            $this->views->page('store.index', [
                'pageTitle' => 'Mağaza',
                'storeUi' => true,
                'metaDescription' => 'Minecraft sunucusu ürünleri ve dijital içerikler.',
                'canonicalUrl' => $this->canonical('/magaza'),
                'categories' => $categories,
                'products' => $pagination['items'],
                'catalogPagination' => $pagination,
                'currentCategory' => null,
                'featuredCategory' => $this->featuredCategory($categories, $featuredCategoryId),
                'storeServers' => $this->products->publicFilterServers(),
                'catalogFilters' => $filters,
                'csrf' => $this->csrf->token(),
            ])
        );
    }

    /** @param array<string,string> $params */
    public function category(Request $request, array $params = []): Response
    {
        $slug = $this->slug($params, 'slug');
        $category = $this->categories->findPublicBySlug($slug);

        if ($category === null) {
            throw new HttpException(404, 'Category not found.', 'store_category_not_found');
        }

        $categories = $this->categories->all(true);
        $filters = $this->catalogFilters($request);
        $pagination = $this->catalogListing(
            (int) $category['id'],
            $filters,
            $this->requestedPage($request)
        );
        $favoriteStates = $this->withFavoriteStates($pagination['items']);
        foreach ($pagination['items'] as &$item) $item['is_favorite'] = $favoriteStates[(int) $item['id']] ?? false;
        unset($item);

        return Response::html(
            $this->views->page('store.index', [
                'pageTitle' => (string) ($category['seo_title'] ?: $category['name']),
                'storeUi' => true,
                'metaDescription' => (string) (
                    $category['seo_description']
                    ?: $category['description']
                    ?: 'Minecraft mağaza kategorisi.'
                ),
                'canonicalUrl' => $this->canonical('/magaza/kategori/' . rawurlencode($slug)),
                'categories' => $categories,
                'products' => $pagination['items'],
                'catalogPagination' => $pagination,
                'currentCategory' => $category,
                'featuredCategory' => $category,
                'storeServers' => $this->products->publicFilterServers(),
                'catalogFilters' => $filters,
                'csrf' => $this->csrf->token(),
            ])
        );
    }

    /** @param array<string,string> $params */
    public function product(Request $request, array $params = []): Response
    {
        $slug = $this->slug($params, 'slug');
        $product = $this->products->findPublicBySlug($slug);

        if ($product === null) {
            throw new HttpException(404, 'Product not found.', 'store_product_not_found');
        }

        $price = $this->pricing->price($product);
        $images = $this->products->images((int) $product['id']);
        $inStock = $this->productService->isInStock($product);
        $deliveryReadiness = $this->products->deliveryReadiness([$product]);
        $favoriteStates = $this->withFavoriteStates([$product]);
        $canonical = $this->canonical('/magaza/urun/' . rawurlencode($slug));

        $structuredData = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => (string) $product['name'],
            'description' => (string) (
                $product['short_description']
                ?: mb_substr((string) $product['description'], 0, 300)
            ),
            'sku' => (string) ($product['sku'] ?? $product['public_id']),
            'url' => $canonical,
            'offers' => [
                '@type' => 'Offer',
                'priceCurrency' => (string) $price['currency'],
                'price' => number_format(
                    (int) $price['effective_minor'] / 100,
                    2,
                    '.',
                    ''
                ),
                'availability' => $inStock
                    ? 'https://schema.org/InStock'
                    : 'https://schema.org/OutOfStock',
                'url' => $canonical,
            ],
        ];
        if ($images !== []) {
            $structuredData['image'] = array_map(
                static fn(array $image): string => (string) $image['image_url'],
                $images
            );
        }

        return Response::html(
            $this->views->page('store.product', [
                'pageTitle' => (string) ($product['seo_title'] ?: $product['name']),
                'storeUi' => true,
                'metaDescription' => (string) (
                    $product['seo_description']
                    ?: $product['short_description']
                    ?: mb_substr((string) $product['description'], 0, 300)
                ),
                'canonicalUrl' => $canonical,
                'ogType' => 'product',
                'structuredData' => $structuredData,
                'product' => $product,
                'isFavorite' => $favoriteStates[(int) $product['id']] ?? false,
                'deliveryReady' => $deliveryReadiness[(int) $product['id']] ?? false,
                'price' => $price,
                'images' => $images,
                'targets' => $this->products->publicServerTargets((int) $product['id']),
                'relatedProducts' => $this->decorate($this->products->relatedPublic(
                    (int) $product['id'],
                    (int) $product['category_id'],
                    4
                )),
                'inStock' => $inStock,
                'csrf' => $this->csrf->token(),
            ])
        );
    }

    public function favoriteToggle(Request $request, array $params = []): Response
    {
        $userId = $this->auth->currentUserId();
        if ($userId === null) return Response::redirect('/login');
        $productId = filter_var($request->body('product_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!is_int($productId)) throw new HttpException(422, 'Geçersiz ürün.', 'favorite_product_invalid');
        $this->favorites->toggle($userId, $productId);
        $returnTo = $request->body('return_to', '/favoriler');
        $returnTo = is_string($returnTo) && (
            $returnTo === '/favoriler'
            || $returnTo === '/magaza'
            || preg_match('#^/magaza/(?:kategori|urun)/[a-z0-9-]{2,190}$#', $returnTo) === 1
        ) ? $returnTo : '/favoriler';
        return Response::redirect($returnTo, 303);
    }

    public function favoriteIndex(Request $request, array $params = []): Response
    {
        $userId = $this->auth->currentUserId();
        if ($userId === null) return Response::redirect('/login');
        $products = $this->decorate($this->favorites->products($userId));
        $states = $this->withFavoriteStates($products);
        foreach ($products as &$product) $product['is_favorite'] = $states[(int) $product['id']] ?? false;
        unset($product);
        return Response::html($this->views->page('store.favorites', [
            'pageTitle' => 'Favorilerim', 'storeUi' => true, 'products' => $products,
            'csrf' => $this->csrf->token(),
        ]));
    }

    /** @param list<array<string,mixed>> $products @return array<int,bool> */
    private function withFavoriteStates(array $products): array
    {
        $userId = $this->auth->currentUserId();
        if ($userId === null) return [];
        $states = $this->favorites->states($userId, $products);
        return $states;
    }

    /**
     * Default/newest sorts can be paged in MySQL with identical WHERE clauses
     * for COUNT and page fetch. Campaign-adjusted price sorting and natural
     * language name sorting still require global PHP ordering for correctness.
     *
     * @param array{q:string,server:string,stock:string,featured:string,sort:string,price_min:string,price_max:string} $filters
     * @return array{items:list<array<string,mixed>>,total:int,page:int,pages:int,start:int,end:int}
     */
    private function catalogListing(?int $categoryId, array $filters, int $requestedPage): array
    {
        $sort = (string) $filters['sort'];
        if (!in_array($sort, ['featured', 'newest'], true)
            || $filters['price_min'] !== '' || $filters['price_max'] !== '') {
            $products = $this->decorate($this->products->publicCatalog($categoryId, $filters));
            if ($filters['price_min'] !== '' || $filters['price_max'] !== '') {
                $minimum = $filters['price_min'] === '' ? null : $this->priceToMinor($filters['price_min']);
                $maximum = $filters['price_max'] === '' ? null : $this->priceToMinor($filters['price_max']);
                $products = array_values(array_filter($products, static function (array $product) use ($minimum, $maximum): bool {
                    $price = (int) ($product['price_data']['effective_minor'] ?? 0);
                    return ($minimum === null || $price >= $minimum)
                        && ($maximum === null || $price <= $maximum);
                }));
            }
            $products = $this->sortCatalog($products, $sort);

            return CatalogPaginator::paginate($products, $requestedPage);
        }

        $total = $this->products->countPublicCatalog($categoryId, $filters);
        $perPage = 24;
        $pages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($pages, $requestedPage));
        $products = $this->products->publicCatalogPage(
            $categoryId,
            $filters,
            $page,
            $perPage,
            $sort
        );

        return CatalogPaginator::fromPage($this->decorate($products), $total, $page, $perPage);
    }

    private function requestedPage(Request $request): int
    {
        $raw = $request->query('page', '1');

        return (is_string($raw) || is_int($raw))
            && preg_match('/^[1-9][0-9]{0,8}$/', (string) $raw) === 1
            ? (int) $raw : 1;
    }

    /** @return array{q:string,server:string,stock:string,featured:string,sort:string,price_min:string,price_max:string} */
    private function catalogFilters(Request $request): array
    {
        $rawQuery = $request->query('q', '');
        $query = trim(is_string($rawQuery) ? $rawQuery : '');
        $query = mb_substr($query, 0, 80);

        $rawServer = $request->query('server', '');
        $server = strtolower(trim(is_string($rawServer) ? $rawServer : ''));
        if ($server !== '' && preg_match('/^[a-z0-9-]{2,190}$/', $server) !== 1) {
            $server = '';
        }

        $rawStock = $request->query('stock', 'all');
        $stock = is_string($rawStock) ? $rawStock : 'all';
        if (!in_array($stock, ['all', 'in_stock'], true)) {
            $stock = 'all';
        }

        $rawFeatured = $request->query('featured', 'all');
        $featured = is_string($rawFeatured) ? $rawFeatured : 'all';
        if (!in_array($featured, ['all', '1'], true)) {
            $featured = 'all';
        }

        $rawSort = $request->query('sort', 'featured');
        $sort = is_string($rawSort) ? $rawSort : 'featured';
        if (!in_array($sort, ['featured', 'newest', 'price_asc', 'price_desc', 'name'], true)) {
            $sort = 'featured';
        }

        $priceMin = $this->normalizePriceFilter($request->query('price_min', ''));
        $priceMax = $this->normalizePriceFilter($request->query('price_max', ''));
        if ($priceMin !== '' && $priceMax !== ''
            && $this->priceToMinor($priceMin) > $this->priceToMinor($priceMax)) {
            [$priceMin, $priceMax] = [$priceMax, $priceMin];
        }

        return [
            'q' => $query,
            'server' => $server,
            'stock' => $stock,
            'featured' => $featured,
            'sort' => $sort,
            'price_min' => $priceMin,
            'price_max' => $priceMax,
        ];
    }

    private function normalizePriceFilter(mixed $value): string
    {
        if (!is_string($value) && !is_int($value)) return '';
        $value = trim((string) $value);
        if ($value === '' || preg_match('/^\d{1,7}(?:\.\d{1,2})?$/', $value) !== 1) return '';
        $value = ltrim($value, '0');
        if ($value === '' || $value[0] === '.') $value = '0' . $value;
        return $value;
    }

    private function priceToMinor(string $value): int
    {
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }

    /**
     * @param list<array<string,mixed>> $products
     * @return list<array<string,mixed>>
     */
    private function sortCatalog(array $products, string $sort): array
    {
        if ($sort === 'featured') {
            return $products;
        }

        usort($products, static function (array $left, array $right) use ($sort): int {
            return match ($sort) {
                'newest' => (int) ($right['id'] ?? 0) <=> (int) ($left['id'] ?? 0),
                'price_asc' => (int) ($left['price_data']['effective_minor'] ?? 0)
                    <=> (int) ($right['price_data']['effective_minor'] ?? 0),
                'price_desc' => (int) ($right['price_data']['effective_minor'] ?? 0)
                    <=> (int) ($left['price_data']['effective_minor'] ?? 0),
                'name' => strnatcasecmp((string) ($left['name'] ?? ''), (string) ($right['name'] ?? '')),
                default => 0,
            };
        });

        return $products;
    }

    /**
     * @param list<array<string,mixed>> $products
     * @return list<array<string,mixed>>
     */
    private function decorate(array $products): array
    {
        $prices = $this->pricing->pricesForProducts($products);
        $deliveryReadiness = $this->products->deliveryReadiness($products);
        foreach ($products as &$product) {
            $product['price_data'] = $prices[(int) $product['id']];
            $product['in_stock'] = $this->productService->isInStock($product);
            $product['delivery_ready'] = $deliveryReadiness[(int) $product['id']] ?? false;
        }
        unset($product);

        return $products;
    }

    /**
     * @param list<array<string,mixed>> $categories
     * @return array<string,mixed>|null
     */
    private function featuredCategory(array $categories, ?int $featuredCategoryId): ?array
    {
        foreach ($categories as $category) {
            if ($featuredCategoryId !== null && (int) $category['id'] === $featuredCategoryId) {
                return $category;
            }
        }

        return null;
    }

    /** @param array<string,string> $params */
    private function slug(array $params, string $key): string
    {
        $slug = $params[$key] ?? '';
        if (preg_match('/^[a-z0-9-]{2,190}$/', $slug) !== 1) {
            throw new HttpException(404, 'Store resource not found.', 'store_not_found');
        }

        return $slug;
    }

    private function canonical(string $path): string
    {
        $base = rtrim($this->appUrl, '/');

        return $base !== '' ? $base . $path : $path;
    }
}
