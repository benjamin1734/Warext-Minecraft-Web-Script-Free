<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\DatabaseManager;
use Warext\MinecraftWeb\Repositories\NotificationRepository;
use Warext\MinecraftWeb\Security\AppKeyCipher;
use Warext\MinecraftWeb\Services\Mail\PhpMailSender;
use Warext\MinecraftWeb\Services\Notifications\CurlWebhookHttpClient;
use Warext\MinecraftWeb\Services\Notifications\NotificationDeliveryService;
use Warext\MinecraftWeb\Services\Notifications\OutboundUrlPolicy;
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

$limit = 50;
foreach ($argv as $arg) {
    if (preg_match('/^--max=(\d+)$/', $arg, $matches) === 1) {
        $limit = max(1, min(500, (int) $matches[1]));
    }
}

$policy = new OutboundUrlPolicy();
$service = new NotificationDeliveryService(
    new NotificationRepository($db->connection()),
    new PhpMailSender(),
    new CurlWebhookHttpClient($policy),
    new AppKeyCipher($env->get('APP_KEY', '') ?? '')
);
$summary = $service->processDue($limit);
fwrite(
    STDOUT,
    sprintf(
        "Processed %d notification delivery job(s): %d delivered, %d retrying, %d failed.\n",
        $summary['processed'],
        $summary['delivered'],
        $summary['retrying'],
        $summary['failed']
    )
);
