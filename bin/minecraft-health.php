<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\DatabaseManager;
use Warext\MinecraftWeb\Repositories\MinecraftServerRepository;
use Warext\MinecraftWeb\Security\AppKeyCipher;
use Warext\MinecraftWeb\Services\Minecraft\MinecraftConnectorRouter;
use Warext\MinecraftWeb\Services\Minecraft\MinecraftHealthService;
use Warext\MinecraftWeb\Services\Minecraft\RconConnector;
use Warext\MinecraftWeb\Services\Minecraft\WebSendConnector;
use Warext\MinecraftWeb\Services\Minecraft\WebSenderConnector;
use Warext\MinecraftWeb\Support\Env;

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "CLI only.\n");
    exit(1);
}

$basePath = dirname(__DIR__);
$autoload = $basePath . '/vendor/autoload.php';
require is_file($autoload) ? $autoload : $basePath . '/bootstrap/autoload.php';

$env = new Env($basePath . '/.env');
$env->load();

$db = new DatabaseManager([
    'host' => $env->get('DB_HOST', '127.0.0.1') ?? '127.0.0.1',
    'port' => (int) ($env->get('DB_PORT', '3306') ?? '3306'),
    'database' => $env->get('DB_DATABASE', '') ?? '',
    'username' => $env->get('DB_USERNAME', '') ?? '',
    'password' => $env->get('DB_PASSWORD', '') ?? '',
    'charset' => $env->get('DB_CHARSET', 'utf8mb4') ?? 'utf8mb4',
]);
$pdo = $db->connection();

$servers = new MinecraftServerRepository($pdo);
$connector = new MinecraftConnectorRouter(
    new RconConnector(),
    new WebSendConnector(),
    new WebSenderConnector()
);
$service = new MinecraftHealthService(
    $servers,
    new AppKeyCipher($env->get('APP_KEY', '') ?? ''),
    $connector
);

$checked = 0;
$failed = 0;
foreach ($servers->all() as $server) {
    if ((int) $server['enabled'] !== 1) {
        continue;
    }

    $checked++;
    try {
        $result = $service->check((int) $server['id']);
        if ($result['status'] !== 'online') {
            $failed++;
        }
        fwrite(
            STDOUT,
            sprintf(
                "%s: %s (%s ms)\n",
                (string) $server['name'],
                $result['status'],
                (string) ($result['latency_ms'] ?? '-')
            )
        );
    } catch (Throwable $exception) {
        $failed++;
        fwrite(STDERR, (string) $server['name'] . ': ' . $exception->getMessage() . PHP_EOL);
    }
}

fwrite(STDOUT, "Checked {$checked} server(s); {$failed} not online.\n");
exit($failed > 0 ? 2 : 0);
