<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Store;

/**
 * Slice fully sorted/decorated product data so sale-price sorting remains exact.
 */
final class CatalogPaginator
{
    /**
     * @param list<array<string,mixed>> $products
     * @return array{items:list<array<string,mixed>>,total:int,page:int,pages:int,start:int,end:int}
     */
    public static function paginate(array $products, int $requestedPage, int $perPage = 24): array
    {
        $perPage = max(1, min(100, $perPage));
        $total = count($products);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($pages, $requestedPage));
        $start = $total > 0 ? (($page - 1) * $perPage) + 1 : 0;
        $items = array_slice($products, ($page - 1) * $perPage, $perPage);

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'start' => $start,
            'end' => $start > 0 ? $start + count($items) - 1 : 0,
        ];
    }
    /**
     * Build consistent metadata for a database-backed page without slicing a
     * fully hydrated product catalog. The caller clamps the page before SQL.
     *
     * @param list<array<string,mixed>> $items
     * @return array{items:list<array<string,mixed>>,total:int,page:int,pages:int,start:int,end:int}
     */
    public static function fromPage(array $items, int $total, int $requestedPage, int $perPage = 24): array
    {
        $perPage = max(1, min(100, $perPage));
        $total = max(0, $total);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($pages, $requestedPage));
        $start = $total > 0 ? (($page - 1) * $perPage) + 1 : 0;

        return [
            'items' => array_values($items),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'start' => $start,
            'end' => $start > 0 ? $start + count($items) - 1 : 0,
        ];
    }

}
