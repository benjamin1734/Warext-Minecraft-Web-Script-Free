<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Store;

/**
 * Handles drag-and-drop ordering of regular store products within a category
 * and auto-generates collision-free slugs (e.g. vip, vip1, vip2).
 */
final class StoreSortService
{
    public function __construct(private readonly \PDO $pdo) {}

    /**
     * Persist product sort order inside a single category atomically.
     *
     * @param list<int> $orderedProductIds
     */
    public function reorderCategoryProducts(int $categoryId, array $orderedProductIds): void
    {
        if ($categoryId < 1) {
            throw new \InvalidArgumentException('Kategori seçin.');
        }
        $stmt = $this->pdo->prepare('SELECT id FROM store_products WHERE category_id = ? ORDER BY sort_order ASC, id ASC');
        $stmt->execute([$categoryId]);
        $existing = array_map(static fn(mixed $row): int => (int) ($row['id'] ?? 0), $stmt->fetchAll(\PDO::FETCH_ASSOC));
        $ids = array_values(array_unique(array_filter(array_map('intval', $orderedProductIds), static fn(int $id): bool => $id > 0)));
        if ($existing === [] || count($ids) !== count($existing) || array_diff($ids, $existing) !== []) {
            throw new \InvalidArgumentException('Ürün sıralaması güncel kategori kayıtlarıyla eşleşmiyor.');
        }

        $this->pdo->beginTransaction();
        try {
            $update = $this->pdo->prepare('UPDATE store_products SET sort_order = ? WHERE id = ? AND category_id = ?');
            foreach ($ids as $position => $productId) {
                $update->execute([$position, $productId, $categoryId]);
            }
            $this->pdo->commit();
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /** Generate a unique URL-safe slug (e.g. vip, vip1, vip2). */
    public function uniqueProductSlug(string $name, ?int $excludeProductId = null): string
    {
        $base = $this->slugify($name);
        if ($base === '') {
            $base = 'urun';
        }
        $candidate = $base;
        $suffix = 1;
        while ($this->slugExists($candidate, $excludeProductId)) {
            $candidate = $base . $suffix;
            $suffix++;
        }
        return $candidate;
    }

    private function slugExists(string $slug, ?int $excludeProductId): bool
    {
        if ($excludeProductId !== null && $excludeProductId > 0) {
            $q = $this->pdo->prepare('SELECT 1 FROM store_products WHERE slug = ? AND id <> ? LIMIT 1');
            $q->execute([$slug, $excludeProductId]);
        } else {
            $q = $this->pdo->prepare('SELECT 1 FROM store_products WHERE slug = ? LIMIT 1');
            $q->execute([$slug]);
        }
        return (bool) $q->fetchColumn();
    }

    private function slugify(string $value): string
    {
        $map = [
            'ı' => 'i', 'İ' => 'i', 'I' => 'i',
            'ğ' => 'g', 'Ğ' => 'g',
            'ü' => 'u', 'Ü' => 'u',
            'ş' => 's', 'Ş' => 's',
            'ö' => 'o', 'Ö' => 'o',
            'ç' => 'c', 'Ç' => 'c',
        ];
        $normalized = strtr(trim($value), $map);
        $normalized = mb_strtolower($normalized, 'UTF-8');
        $normalized = preg_replace('/[^a-z0-9]+/', '-', $normalized) ?? '';
        return trim($normalized, '-');
    }
}
