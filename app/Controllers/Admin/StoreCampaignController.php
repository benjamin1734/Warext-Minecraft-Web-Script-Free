<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Controllers\Admin;

use Warext\MinecraftWeb\Auth\AuthService;
use Warext\MinecraftWeb\Http\HttpException;
use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;
use Warext\MinecraftWeb\Repositories\StoreCampaignRepository;
use Warext\MinecraftWeb\Repositories\StoreProductRepository;
use Warext\MinecraftWeb\Security\Csrf;
use Warext\MinecraftWeb\Services\AuditService;
use Warext\MinecraftWeb\Services\Store\StoreCampaignService;
use Warext\MinecraftWeb\View\ViewRenderer;

final class StoreCampaignController
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly StoreCampaignRepository $campaigns,
        private readonly StoreProductRepository $products,
        private readonly StoreCampaignService $service,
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
            $this->audit('store.campaign.create', $id, $request);

            return Response::redirect('/admin/store/campaigns/' . $id);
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
            $this->audit('store.campaign.update', $id, $request);

            return $this->renderDetail($id, 'Kampanya güncellendi.', null);
        } catch (\Throwable $exception) {
            return $this->renderDetail($id, null, $exception->getMessage(), 422);
        }
    }

    /** @param array<string,string> $params */
    public function syncProducts(Request $request, array $params = []): Response
    {
        $id = $this->id($params);

        try {
            $this->service->syncProducts(
                $id,
                $this->intList($request->body('product_ids', []))
            );
            $this->audit('store.campaign.products.sync', $id, $request);

            return $this->renderDetail($id, 'Kampanya ürünleri güncellendi.', null);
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
            $this->audit('store.campaign.delete', $id, $request);

            return Response::redirect('/admin/store/campaigns');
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
            $this->views->adminPage('admin.store.campaigns', [
                'pageTitle' => 'Mağaza Kampanyaları',
                'csrf' => $this->csrf->token(),
                'campaigns' => $this->campaigns->all(),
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
        $campaign = $this->campaigns->find($id);
        if ($campaign === null) {
            throw new HttpException(404, 'Campaign not found.', 'store_campaign_not_found');
        }

        return Response::html(
            $this->views->adminPage('admin.store.campaign', [
                'pageTitle' => 'Kampanya: ' . (string) $campaign['name'],
                'csrf' => $this->csrf->token(),
                'campaign' => $campaign,
                'products' => $this->products->all(),
                'selectedProductIds' => $this->campaigns->productIds($id),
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
            throw new HttpException(404, 'Campaign not found.', 'store_campaign_not_found');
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

    private function audit(string $action, int $targetId, Request $request): void
    {
        $this->audit->record(
            $this->auth->currentUserId(),
            $action,
            'store_campaign',
            (string) $targetId,
            $request->ip(),
            $request->userAgent()
        );
    }
}
