<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\DatabaseManager;
use Warext\MinecraftWeb\Repositories\MinecraftCommandTemplateRepository;
use Warext\MinecraftWeb\Repositories\MinecraftDeliveryQueueRepository;
use Warext\MinecraftWeb\Repositories\MinecraftServerRepository;
use Warext\MinecraftWeb\Security\AppKeyCipher;
use Warext\MinecraftWeb\Services\Minecraft\CommandTemplateRenderer;
use Warext\MinecraftWeb\Services\Minecraft\MinecraftConnectorRouter;
use Warext\MinecraftWeb\Services\Minecraft\MinecraftDeliveryQueueService;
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

$connector = new MinecraftConnectorRouter(
    new RconConnector(),
    new WebSendConnector(),
    new WebSenderConnector()
);
$queue = new MinecraftDeliveryQueueService(
    new MinecraftDeliveryQueueRepository($pdo),
    new MinecraftServerRepository($pdo),
    new MinecraftCommandTemplateRepository($pdo),
    new CommandTemplateRenderer(),
    new AppKeyCipher($env->get('APP_KEY', '') ?? ''),
    $connector
);

$max = 50;
foreach ($argv as $arg) {
    if (preg_match('/^--max=(\d+)$/', $arg, $matches) === 1) {
        $max = max(1, min(1000, (int) $matches[1]));
    }
}

$processed = 0;
while ($processed < $max && $queue->processNext()) {
    $processed++;
}

fwrite(STDOUT, "Processed {$processed} Minecraft delivery job(s).\n");
