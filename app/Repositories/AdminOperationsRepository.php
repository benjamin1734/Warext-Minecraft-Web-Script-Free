<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Repositories;

final class AdminOperationsRepository
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    /** @return array<string,int> */
    public function dashboardStats(): array
    {
        $queries = [
            'users' => 'SELECT COUNT(*) FROM users',
            'active_users' => "SELECT COUNT(*) FROM users WHERE status = 'active'",
            'orders' => 'SELECT COUNT(*) FROM orders',
            'pending_orders' => "SELECT COUNT(*) FROM orders WHERE status IN ('pending_payment','payment_pending','paid','processing')",
            'active_products' => "SELECT COUNT(*) FROM store_products WHERE status = 'active'",
            'queue_due' => "SELECT COUNT(*) FROM minecraft_delivery_jobs WHERE status IN ('queued','retrying')",
            'failed_notifications' => "SELECT COUNT(*) FROM notification_deliveries WHERE status = 'failed'",
        ];

        $result = [];
        foreach ($queries as $key => $sql) {
            $result[$key] = (int) $this->pdo->query($sql)->fetchColumn();
        }

        return $result;
    }

    /**
     * @return list<array{date:string,label:string,users:int,orders:int}>
     */
    public function dashboardTrends(int $days = 7): array
    {
        $days = max(3, min(30, $days));
        $start = gmdate('Y-m-d 00:00:00', time() - (($days - 1) * 86400));
        $sources = [
            'users' => 'users',
            'orders' => 'orders',
        ];
        $byDate = [];

        foreach ($sources as $key => $table) {
            $statement = $this->pdo->prepare(
                'SELECT DATE(created_at) AS day, COUNT(*) AS total
                 FROM ' . $table . '
                 WHERE created_at >= ?
                 GROUP BY DATE(created_at)'
            );
            $statement->execute([$start]);
            foreach ($statement->fetchAll() as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $day = (string) ($row['day'] ?? '');
                if ($day === '') {
                    continue;
                }
                $byDate[$day][$key] = (int) ($row['total'] ?? 0);
            }
        }

        $result = [];
        for ($offset = $days - 1; $offset >= 0; $offset--) {
            $timestamp = time() - ($offset * 86400);
            $day = gmdate('Y-m-d', $timestamp);
            $result[] = [
                'date' => $day,
                'label' => gmdate('d.m', $timestamp),
                'users' => (int) ($byDate[$day]['users'] ?? 0),
                'orders' => (int) ($byDate[$day]['orders'] ?? 0),
            ];
        }

        return $result;
    }

    /** @return list<array<string,mixed>> */
    public function recentAudit(int $limit = 8): array
    {
        $limit = max(1, min(50, $limit));
        return $this->rows(
            'SELECT a.*, u.username AS actor_username
             FROM audit_logs a
             LEFT JOIN users u ON u.id = a.actor_user_id
             ORDER BY a.id DESC LIMIT ' . $limit
        );
    }

    /**
     * @param list<string>|null $allowedTypes
     * @return list<array{type:string,title:string,meta:string,url:string,status:string}>
     */
    public function search(
        string $query,
        string $type = 'all',
        string $status = '',
        ?array $allowedTypes = null
    ): array
    {
        $query = trim($query);
        if ($query === '') {
            return [];
        }

        $like = '%' . $query . '%';
        $result = [];
        $allowed = $allowedTypes ?? ['users', 'orders', 'products', 'content'];
        $limit = $type === 'all' ? 8 : 50;

        if (in_array('users', $allowed, true) && ($type === 'all' || $type === 'users')) {
            $sql = 'SELECT id, username, email, status FROM users
                    WHERE (username LIKE ? OR email LIKE ?)';
            $params = [$like, $like];
            if ($status !== '') {
                $sql .= ' AND status = ?';
                $params[] = $status;
            }
            $sql .= ' ORDER BY id DESC LIMIT ' . $limit;
            $statement = $this->pdo->prepare($sql);
            $statement->execute($params);
            foreach ($statement->fetchAll() as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $result[] = [
                    'type' => 'user',
                    'title' => (string) $row['username'],
                    'meta' => (string) $row['email'],
                    'url' => '/admin/users/' . (int) $row['id'],
                    'status' => (string) $row['status'],
                ];
            }
        }

        if (in_array('orders', $allowed, true) && ($type === 'all' || $type === 'orders')) {
            $statement = $this->pdo->prepare(
                'SELECT o.id, o.order_number, o.status, u.username
                 FROM orders o JOIN users u ON u.id = o.user_id
                 WHERE (o.order_number LIKE ? OR u.username LIKE ?)'
                 . ($status !== '' ? ' AND o.status = ?' : '')
                 . ' ORDER BY o.id DESC LIMIT ' . $limit
            );
            $params = [$like, $like];
            if ($status !== '') {
                $params[] = $status;
            }
            $statement->execute($params);
            foreach ($statement->fetchAll() as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $result[] = [
                    'type' => 'order',
                    'title' => (string) $row['order_number'],
                    'meta' => (string) $row['username'],
                    'url' => '/admin/orders/' . (int) $row['id'],
                    'status' => (string) $row['status'],
                ];
            }
        }

        if (in_array('products', $allowed, true) && ($type === 'all' || $type === 'products')) {
            $statement = $this->pdo->prepare(
                'SELECT id, name, sku, status FROM store_products
                 WHERE (name LIKE ? OR sku LIKE ? OR slug LIKE ?)'
                 . ($status !== '' ? ' AND status = ?' : '')
                 . ' ORDER BY id DESC LIMIT ' . $limit
            );
            $params = [$like, $like, $like];
            if ($status !== '') {
                $params[] = $status;
            }
            $statement->execute($params);
            foreach ($statement->fetchAll() as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $result[] = [
                    'type' => 'product',
                    'title' => (string) $row['name'],
                    'meta' => (string) ($row['sku'] ?? ''),
                    'url' => '/admin/store/products/' . (int) $row['id'],
                    'status' => (string) $row['status'],
                ];
            }
        }

        if (in_array('content', $allowed, true) && ($type === 'all' || $type === 'content')) {
            foreach ([
                ['table' => 'content_posts', 'kind' => 'post', 'label' => 'Haber'],
                ['table' => 'content_announcements', 'kind' => 'announcement', 'label' => 'Duyuru'],
            ] as $definition) {
                $sql = 'SELECT id, title, slug, status FROM ' . $definition['table'] . '
                        WHERE (title LIKE ? OR slug LIKE ?)'
                    . ($status !== '' ? ' AND status = ?' : '')
                    . ' ORDER BY id DESC LIMIT ' . $limit;
                $params = [$like, $like];
                if ($status !== '') {
                    $params[] = $status;
                }
                $statement = $this->pdo->prepare($sql);
                $statement->execute($params);
                foreach ($statement->fetchAll() as $row) {
                    if (!is_array($row)) {
                        continue;
                    }
                    $kind = $definition['kind'];
                    $result[] = [
                        'type' => $kind,
                        'title' => (string) $row['title'],
                        'meta' => $definition['label'] . ' · ' . (string) $row['slug'],
                        'url' => '/admin/content?edit_type=' . $kind . '&edit_id=' . (int) $row['id']
                            . ($kind === 'post' ? '#content-post-editor' : '#content-announcement-editor'),
                        'status' => (string) $row['status'],
                    ];
                }
            }
        }

        return array_slice($result, 0, 50);
    }

    /** @return list<array<string,mixed>> */
    public function auditLogs(
        string $query = '',
        string $action = '',
        string $actor = '',
        int $limit = 100
    ): array {
        $where = [];
        $params = [];

        if ($query !== '') {
            $where[] = '(a.target_id LIKE ? OR a.target_type LIKE ? OR a.action LIKE ?)';
            $like = '%' . $query . '%';
            array_push($params, $like, $like, $like);
        }
        if ($action !== '') {
            $where[] = 'a.action LIKE ?';
            $params[] = $action . '%';
        }
        if ($actor !== '') {
            $where[] = 'u.username LIKE ?';
            $params[] = '%' . $actor . '%';
        }

        $limit = max(1, min(500, $limit));
        $sql = 'SELECT a.*, u.username AS actor_username
                FROM audit_logs a LEFT JOIN users u ON u.id = a.actor_user_id'
            . ($where !== [] ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY a.id DESC LIMIT ' . $limit;
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return array_values(array_filter($statement->fetchAll(), 'is_array'));
    }

    /** @return list<array<string,mixed>> */
    public function modules(): array
    {
        return $this->rows(
            'SELECT module_key, name, version, enabled, metadata, updated_at
             FROM modules ORDER BY name, module_key'
        );
    }

    public function setModuleEnabled(string $moduleKey, bool $enabled): bool
    {
        $statement = $this->pdo->prepare(
            'UPDATE modules SET enabled = ?, updated_at = UTC_TIMESTAMP() WHERE module_key = ?'
        );
        $statement->execute([$enabled ? 1 : 0, $moduleKey]);

        return $statement->rowCount() === 1;
    }

    /** @param list<int> $ids */
    public function moderateComments(array $ids, string $status): int
    {
        if ($ids === []) {
            return 0;
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $params = [$status, ...$ids];
        $statement = $this->pdo->prepare(
            'UPDATE content_comments
             SET status = ?, updated_at = UTC_TIMESTAMP()
             WHERE id IN (' . $placeholders . ')'
        );
        $statement->execute($params);

        return $statement->rowCount();
    }

    /** @return array<string,mixed> */
    public function permissionQa(): array
    {
        $administratorId = $this->pdo->query(
            "SELECT id FROM roles WHERE role_key = 'administrator' LIMIT 1"
        )->fetchColumn();

        $missingAdmin = [];
        if ($administratorId !== false) {
            $statement = $this->pdo->prepare(
                'SELECT p.permission_key
                 FROM permissions p
                 LEFT JOIN role_permissions rp
                   ON rp.permission_id = p.id AND rp.role_id = ?
                 WHERE rp.permission_id IS NULL
                 ORDER BY p.permission_key'
            );
            $statement->execute([(int) $administratorId]);
            $missingAdmin = array_values(array_filter($statement->fetchAll(\PDO::FETCH_COLUMN), 'is_string'));
        }

        $invalidOverrides = (int) $this->pdo->query(
            "SELECT COUNT(*) FROM user_permissions WHERE effect NOT IN ('allow','deny')"
        )->fetchColumn();

        return [
            'permission_count' => (int) $this->pdo->query('SELECT COUNT(*) FROM permissions')->fetchColumn(),
            'role_count' => (int) $this->pdo->query('SELECT COUNT(*) FROM roles')->fetchColumn(),
            'administrator_exists' => $administratorId !== false,
            'administrator_missing_permissions' => $missingAdmin,
            'invalid_user_overrides' => $invalidOverrides,
        ];
    }

    /** @return list<array<string,mixed>> */
    private function rows(string $sql): array
    {
        return array_values(array_filter($this->pdo->query($sql)->fetchAll(), 'is_array'));
    }
}
