<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Controllers\Admin;

use Warext\MinecraftWeb\Auth\AuthService;
use Warext\MinecraftWeb\Http\HttpException;
use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;
use Warext\MinecraftWeb\Repositories\MinecraftServerRepository;
use Warext\MinecraftWeb\Repositories\StoreCategoryRepository;
use Warext\MinecraftWeb\Repositories\StoreProductRepository;
use Warext\MinecraftWeb\Security\Csrf;
use Warext\MinecraftWeb\Services\AuditService;
use Warext\MinecraftWeb\Services\Store\StoreProductService;
use Warext\MinecraftWeb\Services\Store\ProductInputNormalizer;
use Warext\MinecraftWeb\View\ViewRenderer;

final class StoreProductController
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly StoreProductRepository $products,
        private readonly StoreCategoryRepository $categories,
        private readonly MinecraftServerRepository $servers,
        private readonly StoreProductService $service,
        private readonly AuditService $audit,
        private readonly ViewRenderer $views,
        private readonly Csrf $csrf
    ) {
    }

    /** @param array<string,string> $params */
    public function index(Request $request, array $params = []): Response
    {
        return $this->renderIndex(
            null,
            null,
            200,
            trim((string) $request->query('q', '')),
            trim((string) $request->query('status', ''))
        );
    }

    /** @param array<string,string> $params */
    public function store(Request $request, array $params = []): Response
    {
        try {
            $input = (new ProductInputNormalizer($this->products))->normalize($request->allBody());
            $this->validateDeliveryInput($input);
            $id = $this->service->create($input);
            $this->saveDeliveryConfiguration($id, $input);
            $this->audit('store.product.create', $id, $request);

            return Response::redirect('/admin/store/products/' . $id);
        } catch (\Throwable $exception) {
            return $this->renderIndex(null, $exception->getMessage(), 422);
        }
    }

    /** @param array<string,string> $params */
    public function show(Request $request, array $params = []): Response
    {
        return $this->renderDetail($this->id($params), null, null);
    }

    /** @param array<string,string> $params */
    public function update(Request $request, array $params = []): Response
    {
        $id = $this->id($params);

        try {
            $input = (new ProductInputNormalizer($this->products))->normalize($request->allBody(), $id);
            $this->validateDeliveryInput($input);
            $this->service->update($id, $input);
            $this->saveDeliveryConfiguration($id, $input);
            $this->audit('store.product.update', $id, $request);

            return $this->renderDetail($id, 'Ürün güncellendi.', null);
        } catch (\Throwable $exception) {
            return $this->renderDetail($id, null, $exception->getMessage(), 422);
        }
    }

    /** @param array<string,string> $params */
    public function delete(Request $request, array $params = []): Response
    {
        $id = $this->id($params);

        try {
            $this->service->delete($id);
            $this->audit('store.product.delete', $id, $request);

            return Response::redirect('/admin/store/products');
        } catch (\Throwable $exception) {
            return $this->renderDetail($id, null, $exception->getMessage(), 422);
        }
    }

    /** @param array<string,string> $params */
    public function addImage(Request $request, array $params = []): Response
    {
        $id = $this->id($params);

        try {
            $this->service->addImage(
                $id,
                (string) $request->body('image_url', ''),
                $this->nullableString($request->body('alt_text')),
                (int) $request->body('sort_order', 0)
            );
            $this->audit('store.product.image.add', $id, $request);

            return $this->renderDetail($id, 'Galeri görseli eklendi.', null);
        } catch (\Throwable $exception) {
            return $this->renderDetail($id, null, $exception->getMessage(), 422);
        }
    }

    /** @param array<string,string> $params */
    public function deleteImage(Request $request, array $params = []): Response
    {
        $id = $this->id($params);
        $imageId = $params['imageId'] ?? '';

        if (!ctype_digit($imageId)) {
            throw new HttpException(404, 'Image not found.', 'store_product_image_not_found');
        }

        $this->service->deleteImage($id, (int) $imageId);
        $this->audit('store.product.image.delete', $id, $request);

        return $this->renderDetail($id, 'Galeri görseli kaldırıldı.', null);
    }

    /** @param array<string,string> $params */
    public function syncTargets(Request $request, array $params = []): Response
    {
        $id = $this->id($params);

        try {
            $this->service->syncServerTargets(
                $id,
                $this->intList($request->body('server_ids', []))
            );
            $this->audit('store.product.targets.sync', $id, $request);

            return $this->renderDetail($id, 'Sunucu hedefleri güncellendi.', null);
        } catch (\Throwable $exception) {
            return $this->renderDetail($id, null, $exception->getMessage(), 422);
        }
    }

    /** @param array<string,string> $params */
    public function syncCommands(Request $request, array $params = []): Response
    {
        $id = $this->id($params);

        try {
            $this->service->syncCommands(
                $id,
                $this->stringList($request->body('commands', ''))
            );
            $this->audit('store.product.commands.sync', $id, $request);

            return $this->renderDetail($id, 'Teslim komutları güncellendi.', null);
        } catch (\Throwable $exception) {
            return $this->renderDetail($id, null, $exception->getMessage(), 422);
        }
    }

    private function renderIndex(
        ?string $message,
        ?string $error,
        int $status = 200,
        string $query = '',
        string $filterStatus = ''
    ): Response {
        return Response::html(
            $this->views->adminPage('admin.store.products', [
                'pageTitle' => 'Mağaza Ürünleri',
                'csrf' => $this->csrf->token(),
                'products' => $this->products->searchAdmin($query, $filterStatus),
                'categories' => $this->categories->all(),
                'servers' => $this->servers->all(),
                'q' => $query,
                'filterStatus' => $filterStatus,
                'message' => $message,
                'error' => $error,
            ]),
            $status
        );
    }

    /** @param array<string,mixed> $input */
    private function validateDeliveryInput(array $input): void
    {
        $serverId = (int)($input['server_id'] ?? 0);
        if ($serverId < 1 || $this->servers->find($serverId) === null) {
            throw new \InvalidArgumentException('Ürün için bir Minecraft sunucusu seçin.');
        }
        $category = $this->categories->find((int)($input['category_id'] ?? 0));
        if ($category === null || ((int)($category['server_id'] ?? 0) > 0 && (int)$category['server_id'] !== $serverId)) {
            throw new \InvalidArgumentException('Seçilen kategori ürünün sunucusuna bağlı olmalı.');
        }
        $command = trim((string)($input['console_command'] ?? ''));
        if ($command === '' || strlen($command) > 1000 || !str_contains($command, '%player%')
            || preg_match('/[;\x00-\x1f\x7f]/', $command) === 1
            || preg_match('/%(?!player%)[a-z_]+%/i', $command) === 1) {
            throw new \InvalidArgumentException('Komutta %player% kullanın; tek ve geçerli bir komut yazın.');
        }
    }

    /** @param array<string,mixed> $input */
    private function saveDeliveryConfiguration(int $id, array $input): void
    {
        $this->service->syncServerTargets($id, [(int)$input['server_id']]);
        $command = ltrim(trim((string)$input['console_command']), '/');
        $this->service->syncCommands($id, [str_replace('%player%', '{username}', $command)]);
    }

    private function renderDetail(
        int $id,
        ?string $message,
        ?string $error,
        int $status = 200
    ): Response {
        $product = $this->products->find($id);
        if ($product === null) {
            throw new HttpException(404, 'Product not found.', 'store_product_not_found');
        }

        $targets = $this->products->serverTargets($id);
        $commands = $this->products->commands($id);

        return Response::html(
            $this->views->adminPage('admin.store.product', [
                'pageTitle' => 'Ürün: ' . (string) $product['name'],
                'csrf' => $this->csrf->token(),
                'product' => $product,
                'categories' => $this->categories->all(),
                'images' => $this->products->images($id),
                'servers' => $this->servers->all(),
                'selectedServerIds' => array_map(
                    static fn(array $row): int => (int) $row['id'],
                    $targets
                ),
                'commandsText' => implode("\n", array_map(
                    static fn(array $row): string => (string) $row['command_text'],
                    $commands
                )),
                'message' => $message,
                'error' => $error,
            ]),
            $status
        );
    }

    /** @param array<string,string> $params */
    private function id(array $params): int
    {
        $value = $params['id'] ?? '';
        if (!ctype_digit($value)) {
            throw new HttpException(404, 'Product not found.', 'store_product_not_found');
        }

        return (int) $value;
    }

    /** @return list<int> */
    private function intList(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        $ids = [];
        foreach ($value as $item) {
            if (is_scalar($item) && ctype_digit((string) $item)) {
                $ids[] = (int) $item;
            }
        }

        return array_values(array_unique($ids));
    }

    /** @return list<string> */
    private function stringList(mixed $value): array
    {
        if (!is_string($value)) {
            return [];
        }

        return array_values(array_filter(array_map('trim', preg_split('/\R/', $value) ?: []),
            static fn(string $item): bool => $item !== ''));
    }

    private function nullableString(mixed $value): ?string
    {
        return is_scalar($value) ? (string) $value : null;
    }

    private function audit(string $action, int $targetId, Request $request): void
    {
        $this->audit->record(
            $this->auth->currentUserId(),
            $action,
            'store_product',
            (string) $targetId,
            $request->ip(),
            $request->userAgent()
        );
    }
}
