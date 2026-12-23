<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Controllers\Admin;

use Warext\MinecraftWeb\Auth\AuthService;
use Warext\MinecraftWeb\Http\HttpException;
use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;
use Warext\MinecraftWeb\Repositories\StoreCategoryRepository;
use Warext\MinecraftWeb\Security\Csrf;
use Warext\MinecraftWeb\Services\AuditService;
use Warext\MinecraftWeb\Services\Store\StoreCategoryService;
use Warext\MinecraftWeb\View\ViewRenderer;

final class StoreCategoryController
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly StoreCategoryRepository $categories,
        private readonly StoreCategoryService $service,
        private readonly AuditService $audit,
        private readonly ViewRenderer $views,
        private readonly Csrf $csrf
    ) {
    }

    /** @param array<string,string> $params */
    public function index(Request $request, array $params = []): Response
    {
        return $this->renderIndex(null, null);
    }

    /** @param array<string,string> $params */
    public function store(Request $request, array $params = []): Response
    {
        try {
            $id = $this->service->create($request->allBody());
            $this->audit('store.category.create', $id, $request);

            return Response::redirect('/admin/store/categories/' . $id);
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
            $this->service->update($id, $request->allBody());
            $this->audit('store.category.update', $id, $request);

            return $this->renderDetail($id, 'Kategori güncellendi.', null);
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
            $this->audit('store.category.delete', $id, $request);

            return Response::redirect('/admin/store/categories');
        } catch (\Throwable $exception) {
            return $this->renderDetail($id, null, $exception->getMessage(), 422);
        }
    }

    private function renderIndex(
        ?string $message,
        ?string $error,
        int $status = 200
    ): Response {
        return Response::html(
            $this->views->adminPage('admin.store.categories', [
                'pageTitle' => 'Mağaza Kategorileri',
                'csrf' => $this->csrf->token(),
                'categories' => $this->categories->all(),
                'message' => $message,
                'error' => $error,
            ]),
            $status
        );
    }

    private function renderDetail(
        int $id,
        ?string $message,
        ?string $error,
        int $status = 200
    ): Response {
        $category = $this->categories->find($id);
        if ($category === null) {
            throw new HttpException(404, 'Category not found.', 'store_category_not_found');
        }

        return Response::html(
            $this->views->adminPage('admin.store.category', [
                'pageTitle' => 'Kategori: ' . (string) $category['name'],
                'csrf' => $this->csrf->token(),
                'category' => $category,
                'categories' => $this->categories->all(),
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
            throw new HttpException(404, 'Category not found.', 'store_category_not_found');
        }

        return (int) $value;
    }

    private function audit(string $action, int $targetId, Request $request): void
    {
        $this->audit->record(
            $this->auth->currentUserId(),
            $action,
            'store_category',
            (string) $targetId,
            $request->ip(),
            $request->userAgent()
        );
    }
}
