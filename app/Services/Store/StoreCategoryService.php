<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Store;

use Warext\MinecraftWeb\Repositories\StoreCategoryRepository;

final class StoreCategoryService
{
    public function __construct(
        private readonly StoreCategoryRepository $categories
    ) {
    }

    /** @param array<string,mixed> $input */
    public function create(array $input): int
    {
        return $this->categories->create($this->validate($input));
    }

    /** @param array<string,mixed> $input */
    public function update(int $id, array $input): void
    {
        if ($this->categories->find($id) === null) {
            throw new \InvalidArgumentException('Category not found.');
        }

        $data = $this->validate($input, $id);
        if ($data['parent_id'] === $id) {
            throw new \InvalidArgumentException('Category cannot be its own parent.');
        }

        $this->categories->update($id, $data);
    }

    public function delete(int $id): void
    {
        if ($this->categories->find($id) === null) {
            throw new \InvalidArgumentException('Category not found.');
        }

        $this->categories->delete($id);
    }

    /** @param array<string,mixed> $input
     *  @return array<string,mixed>
     */
    private function validate(array $input, ?int $categoryId = null): array
    {
        $name = trim((string) ($input['name'] ?? ''));
        $slug = strtolower(trim((string) ($input['slug'] ?? '')));
        $description = trim((string) ($input['description'] ?? ''));
        $imageUrl = trim((string) ($input['image_url'] ?? ''));
        $seoTitle = trim((string) ($input['seo_title'] ?? ''));
        $seoDescription = trim((string) ($input['seo_description'] ?? ''));
        $parentId = (int) ($input['parent_id'] ?? 0);
        $old = $categoryId !== null ? $this->categories->find($categoryId) : null;
        $serverId = (int)($input['server_id'] ?? ($old['server_id'] ?? 0));
        if ($serverId < 1 && $categoryId === null) {
            throw new \InvalidArgumentException('Kategori için sunucu seçin.');
        }
        if ($serverId > 0 && !$this->categories->serverExists($serverId)) {
            throw new \InvalidArgumentException('Seçilen sunucu bulunamadı.');
        }

        if (mb_strlen($name) < 2 || mb_strlen($name) > 160) {
            throw new \InvalidArgumentException('Category name must be 2-160 characters.');
        }
        if (preg_match('/^[a-z0-9][a-z0-9-]{0,158}[a-z0-9]$/', $slug) !== 1) {
            throw new \InvalidArgumentException('Category slug is invalid.');
        }
        if (mb_strlen($description) > 4000) {
            throw new \InvalidArgumentException('Category description is too long.');
        }
        if ($imageUrl !== '' && !$this->validUrl($imageUrl)) {
            throw new \InvalidArgumentException('Category image URL is invalid.');
        }
        if (mb_strlen($seoTitle) > 190 || mb_strlen($seoDescription) > 320) {
            throw new \InvalidArgumentException('Category SEO fields are too long.');
        }
        $parent = $parentId > 0 ? $this->categories->find($parentId) : null;
        if ($parentId > 0 && $parent === null) {
            throw new \InvalidArgumentException('Üst kategori bulunamadı.');
        }
        if ($parent !== null && (int)($parent['server_id'] ?? 0) !== $serverId) {
            throw new \InvalidArgumentException('Üst kategori aynı sunucuya bağlı olmalı.');
        }

        return [
            'server_id' => $serverId > 0 ? $serverId : null,
            'parent_id' => $parentId > 0 ? $parentId : null,
            'name' => $name,
            'slug' => $slug,
            'description' => $description !== '' ? $description : null,
            'image_url' => $imageUrl !== '' ? $imageUrl : null,
            'is_active' => !empty($input['is_active']),
            'sort_order' => max(-100000, min(100000, (int) ($input['sort_order'] ?? 0))),
            'seo_title' => $seoTitle !== '' ? $seoTitle : null,
            'seo_description' => $seoDescription !== '' ? $seoDescription : null,
        ];
    }

    private function validUrl(string $url): bool
    {
        if (strlen($url) > 500 || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https'], true);
    }
}
