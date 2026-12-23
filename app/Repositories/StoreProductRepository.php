<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Repositories;

final class StoreProductRepository
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    /** @return list<array<string,mixed>> */
    public function all(): array
    {
        $rows = $this->pdo->query(
            'SELECT p.*, c.name AS category_name,
                    (SELECT image_url FROM store_product_images i
                     WHERE i.product_id = p.id
                     ORDER BY i.sort_order ASC, i.id ASC LIMIT 1) AS cover_image
             FROM store_products p
             JOIN store_categories c ON c.id = p.category_id
             ORDER BY p.id DESC'
        )->fetchAll();

        return array_values(array_filter($rows, 'is_array'));
    }

    /**
     * @param array<string,string> $filters
     * @return list<array<string,mixed>>
     */
    public function publicCatalog(?int $categoryId = null, array $filters = []): array
    {
        [$whereSql, $params] = $this->publicCatalogWhere($categoryId, $filters);
        $statement = $this->pdo->prepare(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug,
                    (SELECT image_url FROM store_product_images i
                     WHERE i.product_id = p.id
                     ORDER BY i.sort_order ASC, i.id ASC LIMIT 1) AS cover_image'
            . $whereSql
            . ' ORDER BY p.is_featured DESC, p.id DESC'
        );
        $statement->execute($params);

        return array_values(array_filter($statement->fetchAll(), 'is_array'));
    }

    /** @param list<array<string,mixed>> $products @return array<int,bool> */
    public function deliveryReadiness(array $products): array
    {
        $readiness = [];
        $minecraftIds = [];
        foreach ($products as $product) {
            $id = (int) ($product['id'] ?? 0);
            if ($id < 1) {
                continue;
            }
            $mode = (string) ($product['delivery_mode'] ?? 'minecraft');
            $readiness[$id] = $mode === 'inventory';
            if ($mode === 'minecraft') {
                $minecraftIds[$id] = $id;
            }
        }

        if ($minecraftIds === []) {
            return $readiness;
        }

        $placeholders = implode(',', array_fill(0, count($minecraftIds), '?'));
        $targets = [];
        $targetQuery = $this->pdo->prepare(
            "SELECT t.product_id, s.enabled
             FROM store_product_server_targets t
             JOIN minecraft_servers s ON s.id = t.server_id
             WHERE t.product_id IN ({$placeholders})"
        );
        $targetQuery->execute(array_values($minecraftIds));
        foreach ($targetQuery->fetchAll() as $row) {
            if (!is_array($row)) {
                continue;
            }
            $id = (int) $row['product_id'];
            $targets[$id]['count'] = ($targets[$id]['count'] ?? 0) + 1;
            if ((int) $row['enabled'] !== 1) {
                $targets[$id]['valid'] = false;
            }
        }

        $commands = [];
        $commandQuery = $this->pdo->prepare(
            "SELECT pc.product_id, pc.enabled, pc.command_text
             FROM store_product_commands pc
             WHERE pc.product_id IN ({$placeholders})"
        );
        $commandQuery->execute(array_values($minecraftIds));
        foreach ($commandQuery->fetchAll() as $row) {
            if (!is_array($row)) {
                continue;
            }
            $id = (int) $row['product_id'];
            $commands[$id]['count'] = ($commands[$id]['count'] ?? 0) + 1;
            if ((int) $row['enabled'] !== 1 || trim((string) $row['command_text']) === '') {
                $commands[$id]['valid'] = false;
            }
        }

        foreach ($minecraftIds as $id) {
            $hasTargets = (int) ($targets[$id]['count'] ?? 0) > 0;
            $hasCommands = (int) ($commands[$id]['count'] ?? 0) > 0;
            $targetsValid = ($targets[$id]['valid'] ?? true) === true;
            $commandsValid = ($commands[$id]['valid'] ?? true) === true;
            $readiness[$id] = $hasTargets && $hasCommands && $targetsValid && $commandsValid;
        }

        return $readiness;
    }

    /**
     * Return only one catalog page from MySQL for sorting modes that do not
     * depend on campaign-adjusted prices. Pricing is applied to these rows
     * only, instead of hydrating and decorating every matching product.
     *
     * @param array<string,string> $filters
     * @return list<array<string,mixed>>
     */
    public function publicCatalogPage(
        ?int $categoryId,
        array $filters,
        int $page,
        int $perPage = 24,
        string $sort = 'featured'
    ): array {
        if (!in_array($sort, ['featured', 'newest'], true)) {
            throw new \InvalidArgumentException('Catalog page sort requires a SQL-compatible sort.');
        }

        $perPage = max(1, min(100, $perPage));
        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;
        [$whereSql, $params] = $this->publicCatalogWhere($categoryId, $filters);
        $order = $sort === 'newest'
            ? ' ORDER BY p.id DESC'
            : ' ORDER BY p.is_featured DESC, p.id DESC';
        $statement = $this->pdo->prepare(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug,
                    (SELECT image_url FROM store_product_images i
                     WHERE i.product_id = p.id
                     ORDER BY i.sort_order ASC, i.id ASC LIMIT 1) AS cover_image'
            . $whereSql
            . $order
            . ' LIMIT ? OFFSET ?'
        );
        foreach ($params as $index => $value) {
            $statement->bindValue($index + 1, $value, is_int($value) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
        }
        $statement->bindValue(count($params) + 1, $perPage, \PDO::PARAM_INT);
        $statement->bindValue(count($params) + 2, $offset, \PDO::PARAM_INT);
        $statement->execute();

        return array_values(array_filter($statement->fetchAll(), 'is_array'));
    }

    /** @param array<string,string> $filters */
    public function countPublicCatalog(?int $categoryId = null, array $filters = []): int
    {
        [$whereSql, $params] = $this->publicCatalogWhere($categoryId, $filters);
        $statement = $this->pdo->prepare('SELECT COUNT(*)' . $whereSql);
        $statement->execute($params);

        return (int) $statement->fetchColumn();
    }

    /**
     * Resolve featured-category banner without loading all product rows.
     * Uses the exact same availability and search filters as the listing.
     *
     * @param array<string,string> $filters
     */
    public function firstFeaturedPublicCategoryId(?int $categoryId = null, array $filters = []): ?int
    {
        [$whereSql, $params] = $this->publicCatalogWhere($categoryId, $filters);
        $statement = $this->pdo->prepare(
            'SELECT p.category_id' . $whereSql
            . ' AND p.is_featured = 1 ORDER BY p.id DESC LIMIT 1'
        );
        $statement->execute($params);
        $value = $statement->fetchColumn();

        return $value === false ? null : (int) $value;
    }

    /**
     * One shared filter definition prevents count/page/featured-banner drift.
     *
     * @param array<string,string> $filters
     * @return array{0:string,1:list<int|string>}
     */
    private function publicCatalogWhere(?int $categoryId, array $filters): array
    {
        $sql = " FROM store_products p
                 JOIN store_categories c ON c.id = p.category_id
                 WHERE p.status = 'active'
                   AND c.is_active = 1
                   AND (p.published_at IS NULL OR p.published_at <= UTC_TIMESTAMP())";
        $params = [];

        if ($categoryId !== null) {
            $sql .= ' AND p.category_id = ?';
            $params[] = $categoryId;
        }

        $query = trim((string) ($filters['q'] ?? ''));
        if ($query !== '') {
            // Match literal user text, not SQL LIKE wildcards. The explicit
            // escape character works in both default and NO_BACKSLASH_ESCAPES
            // MySQL modes and keeps count/page/banner results consistent.
            $sql .= " AND (p.name LIKE ? ESCAPE '!'
                        OR p.short_description LIKE ? ESCAPE '!'
                        OR p.sku LIKE ? ESCAPE '!')";
            $literal = str_replace(
                ['!', '%', '_'],
                ['!!', '!%', '!_'],
                mb_substr($query, 0, 80)
            );
            $like = '%' . $literal . '%';
            array_push($params, $like, $like, $like);
        }

        $serverSlug = trim((string) ($filters['server'] ?? ''));
        if ($serverSlug !== '') {
            $sql .= " AND EXISTS (
                SELECT 1
                FROM store_product_server_targets pst
                JOIN minecraft_servers ms ON ms.id = pst.server_id
                WHERE pst.product_id = p.id
                  AND ms.slug = ?
                  AND ms.enabled = 1
                  AND ms.is_public = 1
            )";
            $params[] = $serverSlug;
        }

        if (($filters['stock'] ?? '') === 'in_stock') {
            $sql .= " AND (p.stock_mode <> 'finite' OR p.stock_quantity > 0)";
        }
        if (($filters['featured'] ?? '') === '1') {
            $sql .= ' AND p.is_featured = 1';
        }

        return [$sql, $params];
    }

    /** @return list<array{id:int,name:string,slug:string,is_primary:int}> */
    public function publicFilterServers(): array
    {
        $rows = $this->pdo->query(
            "SELECT DISTINCT s.id, s.name, s.slug, s.is_primary
             FROM minecraft_servers s
             JOIN store_product_server_targets t ON t.server_id = s.id
             JOIN store_products p ON p.id = t.product_id
             JOIN store_categories c ON c.id = p.category_id
             WHERE s.enabled = 1
               AND s.is_public = 1
               AND p.status = 'active'
               AND c.is_active = 1
               AND (p.published_at IS NULL OR p.published_at <= UTC_TIMESTAMP())
             ORDER BY s.is_primary DESC, s.name ASC"
        )->fetchAll();

        return array_values(array_filter($rows, 'is_array'));
    }

    /** @return array<string,mixed>|null */
    public function find(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug,
                    c.is_active AS category_active
             FROM store_products p
             JOIN store_categories c ON c.id = p.category_id
             WHERE p.id = ? LIMIT 1'
        );
        $statement->execute([$id]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    /** @return array<string,mixed>|null */
    public function findPublicBySlug(string $slug): ?array
    {
        $statement = $this->pdo->prepare(
            "SELECT p.*, c.name AS category_name, c.slug AS category_slug
             FROM store_products p
             JOIN store_categories c ON c.id = p.category_id
             WHERE p.slug = ?
               AND p.status = 'active'
               AND c.is_active = 1
               AND (p.published_at IS NULL OR p.published_at <= UTC_TIMESTAMP())
             LIMIT 1"
        );
        $statement->execute([$slug]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    /** @param array<string,mixed> $data */
    public function create(array $data): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO store_products (
                category_id, public_id, sku, name, slug, short_description,
                description, base_price_minor, compare_at_minor, currency,
                stock_mode, stock_quantity, per_order_limit, delivery_mode,
                inventory_expiry_days, status, is_featured, seo_title,
                seo_description, published_at
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $statement->execute([
            $data['category_id'],
            strtoupper(substr(bin2hex(random_bytes(16)), 0, 26)),
            $data['sku'],
            $data['name'],
            $data['slug'],
            $data['short_description'],
            $data['description'],
            $data['base_price_minor'],
            $data['compare_at_minor'],
            $data['currency'],
            $data['stock_mode'],
            $data['stock_quantity'],
            $data['per_order_limit'],
            $data['delivery_mode'],
            $data['inventory_expiry_days'],
            $data['status'],
            $data['is_featured'] ? 1 : 0,
            $data['seo_title'],
            $data['seo_description'],
            $data['published_at'],
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /** @param array<string,mixed> $data */
    public function update(int $id, array $data): void
    {
        $this->pdo->prepare(
            'UPDATE store_products
             SET category_id = ?, sku = ?, name = ?, slug = ?,
                 short_description = ?, description = ?, base_price_minor = ?,
                 compare_at_minor = ?, currency = ?, stock_mode = ?,
                 stock_quantity = ?, per_order_limit = ?, delivery_mode = ?,
                 inventory_expiry_days = ?, status = ?, is_featured = ?,
                 seo_title = ?, seo_description = ?, published_at = ?,
                 updated_at = UTC_TIMESTAMP()
             WHERE id = ?'
        )->execute([
            $data['category_id'],
            $data['sku'],
            $data['name'],
            $data['slug'],
            $data['short_description'],
            $data['description'],
            $data['base_price_minor'],
            $data['compare_at_minor'],
            $data['currency'],
            $data['stock_mode'],
            $data['stock_quantity'],
            $data['per_order_limit'],
            $data['delivery_mode'],
            $data['inventory_expiry_days'],
            $data['status'],
            $data['is_featured'] ? 1 : 0,
            $data['seo_title'],
            $data['seo_description'],
            $data['published_at'],
            $id,
        ]);
    }

    public function delete(int $id): void
    {
        $this->pdo->prepare('DELETE FROM store_products WHERE id = ?')->execute([$id]);
    }

    /** @return list<array<string,mixed>> */
    public function relatedPublic(int $productId, int $categoryId, int $limit = 4): array
    {
        $limit = max(1, min(12, $limit));
        $statement = $this->pdo->prepare(
            "SELECT p.*, c.name AS category_name, c.slug AS category_slug,
                    (SELECT image_url FROM store_product_images i
                     WHERE i.product_id = p.id
                     ORDER BY i.sort_order ASC, i.id ASC LIMIT 1) AS cover_image
             FROM store_products p
             JOIN store_categories c ON c.id = p.category_id
             WHERE p.category_id = ?
               AND p.id <> ?
               AND p.status = 'active'
               AND c.is_active = 1
               AND (p.published_at IS NULL OR p.published_at <= UTC_TIMESTAMP())
             ORDER BY p.is_featured DESC, p.id DESC
             LIMIT {$limit}"
        );
        $statement->execute([$categoryId, $productId]);

        return array_values(array_filter($statement->fetchAll(), 'is_array'));
    }

    /** @return list<array<string,mixed>> */
    public function images(int $productId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM store_product_images
             WHERE product_id = ?
             ORDER BY sort_order ASC, id ASC'
        );
        $statement->execute([$productId]);

        return array_values(array_filter($statement->fetchAll(), 'is_array'));
    }

    public function addImage(
        int $productId,
        string $url,
        ?string $alt,
        int $sortOrder
    ): int {
        $statement = $this->pdo->prepare(
            'INSERT INTO store_product_images
                (product_id, image_url, alt_text, sort_order)
             VALUES (?, ?, ?, ?)'
        );
        $statement->execute([$productId, $url, $alt, $sortOrder]);

        return (int) $this->pdo->lastInsertId();
    }

    public function deleteImage(int $productId, int $imageId): void
    {
        $this->pdo->prepare(
            'DELETE FROM store_product_images WHERE id = ? AND product_id = ?'
        )->execute([$imageId, $productId]);
    }

    /** @return list<array<string,mixed>> */
    public function serverTargets(int $productId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT s.id, s.name, s.slug, s.enabled, s.is_public
             FROM store_product_server_targets t
             JOIN minecraft_servers s ON s.id = t.server_id
             WHERE t.product_id = ?
             ORDER BY s.name ASC'
        );
        $statement->execute([$productId]);

        return array_values(array_filter($statement->fetchAll(), 'is_array'));
    }

    /** @param list<int> $serverIds */
    public function syncServerTargets(int $productId, array $serverIds): void
    {
        $this->pdo->beginTransaction();

        try {
            $this->pdo->prepare(
                'DELETE FROM store_product_server_targets WHERE product_id = ?'
            )->execute([$productId]);

            $insert = $this->pdo->prepare(
                'INSERT INTO store_product_server_targets (product_id, server_id)
                 VALUES (?, ?)'
            );
            foreach (array_values(array_unique($serverIds)) as $serverId) {
                $insert->execute([$productId, $serverId]);
            }

            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    /** @return list<array<string,mixed>> */
    public function publicServerTargets(int $productId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT s.id, s.name, s.slug
             FROM store_product_server_targets t
             JOIN minecraft_servers s ON s.id = t.server_id
             WHERE t.product_id = ?
               AND s.enabled = 1
               AND s.is_public = 1
             ORDER BY s.name ASC'
        );
        $statement->execute([$productId]);

        return array_values(array_filter($statement->fetchAll(), 'is_array'));
    }

    /** @return list<array<string,mixed>> */
    public function commands(int $productId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT pc.id, pc.command_text, pc.sort_order, pc.enabled
             FROM store_product_commands pc
             WHERE pc.product_id = ?
             ORDER BY pc.sort_order ASC, pc.id ASC'
        );
        $statement->execute([$productId]);

        return array_values(array_filter($statement->fetchAll(), 'is_array'));
    }

    /** @param list<string> $commands */
    public function syncCommands(int $productId, array $commands): void
    {
        $this->pdo->beginTransaction();

        try {
            $this->pdo->prepare(
                'DELETE FROM store_product_commands WHERE product_id = ?'
            )->execute([$productId]);

            $insert = $this->pdo->prepare(
                'INSERT INTO store_product_commands
                    (product_id, command_text, sort_order, enabled)
                 VALUES (?, ?, ?, 1)'
            );
            $order = 0;
            foreach (array_values(array_unique($commands)) as $command) {
                $insert->execute([$productId, $command, $order]);
                $order++;
            }

            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }
    /**
     * @return list<array<string,mixed>>
     */
    public function searchAdmin(string $query = '', string $status = '', int $limit = 200): array
    {
        $where = [];
        $params = [];
        $query = trim($query);
        $status = trim($status);

        if ($query !== '') {
            $where[] = '(p.name LIKE ? OR p.slug LIKE ? OR p.sku LIKE ?)';
            $like = '%' . $query . '%';
            array_push($params, $like, $like, $like);
        }
        if ($status !== '') {
            $where[] = 'p.status = ?';
            $params[] = $status;
        }

        $limit = max(1, min(300, $limit));
        $statement = $this->pdo->prepare(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug,
                    (SELECT image_url FROM store_product_images i
                     WHERE i.product_id = p.id
                     ORDER BY i.sort_order ASC, i.id ASC LIMIT 1) AS cover_image
             FROM store_products p
             JOIN store_categories c ON c.id = p.category_id'
            . ($where !== [] ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY p.id DESC LIMIT ' . $limit
        );
        $statement->execute($params);

        return array_values(array_filter($statement->fetchAll(), 'is_array'));
    }

}
