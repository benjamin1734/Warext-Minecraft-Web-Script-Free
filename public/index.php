<?php
declare(strict_types=1);

$basePath = dirname(__DIR__);

require_once $basePath . '/runtime-compatibility.php';
require_once $basePath . '/bootstrap/error-logging.php';

$autoload = $basePath . '/vendor/autoload.php';
require_once is_file($autoload) ? $autoload : $basePath . '/bootstrap/autoload.php';

// Keep health diagnostics available when the application database is down.
// The normal bootstrap opens PDO before HealthController can respond, which
// otherwise turns a degraded database into an opaque HTML 500 response.
$requestPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
if ($requestPath === '/health') {
    $requiredExtensions = \Warext\MinecraftWeb\Support\RuntimeRequirements::REQUIRED_EXTENSIONS;
    $checks = [
        'php' => \Warext\MinecraftWeb\Support\RuntimeRequirements::phpSupported(),
        'storage' => is_writable($basePath . '/storage'),
        'database' => false,
    ];
    try {
        $env = new \Warext\MinecraftWeb\Support\Env($basePath . '/.env');
        $env->load();
        $database = new \Warext\MinecraftWeb\Database\DatabaseManager([
            'host' => $env->get('DB_HOST', '127.0.0.1') ?? '127.0.0.1',
            'port' => (int) ($env->get('DB_PORT', '3306') ?? '3306'),
            'database' => $env->get('DB_DATABASE', '') ?? '',
            'username' => $env->get('DB_USERNAME', '') ?? '',
            'password' => $env->get('DB_PASSWORD', '') ?? '',
            'charset' => $env->get('DB_CHARSET', 'utf8mb4') ?? 'utf8mb4',
        ]);
        $checks['database'] = $database->connection()->query('SELECT 1')->fetchColumn() == 1;
    } catch (\Throwable) {
        $checks['database'] = false;
    }
    foreach ($requiredExtensions as $extension) {
        $checks['ext:' . $extension] = extension_loaded($extension);
    }
    $healthy = !in_array(false, $checks, true);
    http_response_code($healthy ? 200 : 503);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode([
        'success' => $healthy,
        'data' => [
            'status' => $healthy ? 'ok' : 'degraded',
            'version' => trim((string) @file_get_contents($basePath . '/VERSION')),
            'checks' => $checks,
        ],
        'error' => $healthy ? null : [
            'code' => 'health_check_failed',
            'message' => 'One or more PHP extensions are missing or the database is unavailable.',
        ],
        'meta' => ['time' => gmdate('c')],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    return;
}

if (!is_file($basePath . '/storage/installed.lock')) {
    require $basePath . '/install/index.php';
    return;
}

$missingExtensions = \Warext\MinecraftWeb\Support\RuntimeRequirements::missingExtensions();
if ($missingExtensions !== []) {
    http_response_code(503);
    header('Content-Type: text/html; charset=UTF-8');
    $extensionItems = implode('', array_map(
        static fn (string $extension): string => '<li><code>'
            . htmlspecialchars($extension, ENT_QUOTES, 'UTF-8')
            . '</code></li>',
        $missingExtensions
    ));
    echo '<!doctype html><html lang="tr"><head><meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>PHP eklentileri gerekli · Warext</title><style>';
    echo '*,*::before,*::after{box-sizing:border-box}body{min-height:100vh;margin:0;display:grid;place-items:center;padding:24px;background:radial-gradient(circle at 10% 0%,#fff0eb,transparent 42%),#f4f6f8;color:#171a20;font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif}.card{width:min(720px,100%);padding:clamp(30px,7vw,64px);border:1px solid #e3e7ec;border-radius:24px;background:#fff;box-shadow:0 18px 50px rgba(23,26,32,.09)}.eyebrow{margin:0;color:#f05432;font-size:.76rem;font-weight:850;letter-spacing:.12em}.card h1{margin:12px 0;font-size:clamp(2rem,5vw,3.4rem);line-height:1.04;letter-spacing:-.05em}.card p{color:#667085;line-height:1.65}.card ul{display:flex;flex-wrap:wrap;gap:10px;margin:20px 0;padding:0;list-style:none}.card li{padding:9px 12px;border:1px solid #f2d8d0;border-radius:10px;background:#fff0eb;color:#a92f17;font-weight:800}.card code{font:inherit}.hint{padding-top:14px;border-top:1px solid #e3e7ec;font-size:.92rem}@media(max-width:600px){body{padding:16px}.card{border-radius:18px}}';
    echo '</style></head><body><main class="card" role="alert" aria-labelledby="runtime-title">';
    echo '<p class="eyebrow">503 · SUNUCUYLA İLGİLİ AYAR GEREKLİ</p>';
    echo '<h1 id="runtime-title">PHP eklentileri etkin değil</h1>';
    echo '<p>Siteyi çalıştırmak için aşağıdaki PHP eklentilerinin sunucu ayarlarında etkinleştirilmesi gerekiyor:</p>';
    echo '<ul>' . $extensionItems . '</ul>';
    echo '<p class="hint">Hosting panelinizin PHP eklentileri ayarından bu modülleri açın. Değişiklikten sonra sayfayı yeniden yükleyin. Bu bilgi parola veya sunucu yapılandırma ayrıntısı içermez.</p>';
    echo '</main></body></html>';
    return;
}

$storeReorderDispatch = $basePath . '/bootstrap/store-reorder-dispatch.php';
if (is_file($storeReorderDispatch)) {
    $storeReorderHandler = require $storeReorderDispatch;
    if (is_callable($storeReorderHandler) && $storeReorderHandler($basePath) === true) {
        return;
    }
}
$app = require $basePath . '/bootstrap/app.php';
$response = $app->handle(\Warext\MinecraftWeb\Http\Request::capture());
$response->send();
