<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\DatabaseManager;
use Warext\MinecraftWeb\Database\SchemaInspector;
use Warext\MinecraftWeb\Security\Csrf;
use Warext\MinecraftWeb\Services\Admin\AdminToastLogger;
use Warext\MinecraftWeb\Services\Store\StoreSortService;
use Warext\MinecraftWeb\Session\SessionManager;
use Warext\MinecraftWeb\Support\Env;

/**
 * Clean-room Free dispatcher for drag-and-drop regular store product reordering.
 * Contains zero VIP or Global VIP logic.
 */
return static function (string $basePath): bool {
    $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    $path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
    if ($method !== 'POST' || $path !== '/admin/store/products/reorder') {
        return false;
    }

    $logger = new AdminToastLogger($basePath);
    $sendJson = static function (array $payload, int $status = 200): bool {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        return true;
    };

    try {
        $env = new Env($basePath . '/.env');
        $env->load();
        $session = new SessionManager(
            $env->get('SESSION_NAME', 'warext_session') ?? 'warext_session',
            $env->bool('SESSION_SECURE', true),
            $env->get('SESSION_SAME_SITE', 'Lax') ?? 'Lax'
        );
        $session->start();
        $csrfHelper = new Csrf();
        $userId = (int) ($session->get('auth_user_id', 0) ?: ($_SESSION['auth_user_id'] ?? $_SESSION['user_id'] ?? 0));
        if ($userId < 1) {
            return $sendJson($logger->fail('store.reorder', 'Oturum açmanız gerekiyor.'), 401);
        }
        $csrfInput = (string) ($_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if (!$csrfHelper->verify($csrfInput)) {
            return $sendJson($logger->fail('store.reorder', 'Güvenlik anahtarı geçersiz.'), 403);
        }
        $db = new DatabaseManager([
            'host' => $env->get('DB_HOST', '127.0.0.1') ?? '127.0.0.1',
            'port' => (int) ($env->get('DB_PORT', '3306') ?? '3306'),
            'database' => $env->get('DB_DATABASE', '') ?? '',
            'username' => $env->get('DB_USERNAME', '') ?? '',
            'password' => $env->get('DB_PASSWORD', '') ?? '',
            'charset' => $env->get('DB_CHARSET', 'utf8mb4') ?? 'utf8mb4',
        ]);
        $pdo = $db->connection();
        if (strtolower((string) $pdo->getAttribute(\PDO::ATTR_DRIVER_NAME)) === 'mysql') {
            SchemaInspector::ensureColumn($pdo, 'store_categories', 'server_id', 'BIGINT UNSIGNED NULL');
            SchemaInspector::ensureColumn($pdo, 'store_products', 'sort_order', 'INT NOT NULL DEFAULT 0');
        }

        $perm = $pdo->prepare(
            'SELECT 1 FROM user_roles ur
             JOIN roles r ON r.id = ur.role_id
             WHERE ur.user_id = ? AND (LOWER(r.role_key) IN (\'administrator\',\'admin\') OR LOWER(r.name) IN (\'administrator\',\'admin\'))
             LIMIT 1'
        );
        $perm->execute([$userId]);
        if (!$perm->fetchColumn()) {
            $perm2 = $pdo->prepare(
                'SELECT 1 FROM user_roles ur
                 JOIN role_permissions rp ON rp.role_id = ur.role_id
                 JOIN permissions p ON p.id = rp.permission_id
                 WHERE ur.user_id = ? AND p.permission_key IN (\'store.products.manage\',\'store.products.view\')
                 LIMIT 1'
            );
            $perm2->execute([$userId]);
            if (!$perm2->fetchColumn()) {
                return $sendJson($logger->fail('store.reorder', 'Bu işlem için yetkiniz yok.'), 403);
            }
        }

        (new StoreSortService($pdo))->reorderCategoryProducts((int) ($_POST['category_id'] ?? 0), (array) ($_POST['order'] ?? []));
        return $sendJson($logger->ok('Ürün sıralaması kaydedildi.'));
    } catch (\Throwable $e) {
        return $sendJson($logger->fail('store.reorder', $e->getMessage()), 422);
    }
};
