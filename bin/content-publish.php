<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\DatabaseManager;
use Warext\MinecraftWeb\Repositories\ContentRepository;
use Warext\MinecraftWeb\Services\Content\ContentSanitizer;
use Warext\MinecraftWeb\Services\Content\ContentService;
use Warext\MinecraftWeb\Support\Env;

$basePath = dirname(__DIR__);
require $basePath . '/vendor/autoload.php';

$env = new Env($basePath . '/.env');
$env->load();
$database = new DatabaseManager([
    'host' => $env->get('DB_HOST', '127.0.0.1') ?? '127.0.0.1',
    'port' => (int) ($env->get('DB_PORT', '3306') ?? '3306'),
    'database' => $env->get('DB_DATABASE', '') ?? '',
    'username' => $env->get('DB_USERNAME', '') ?? '',
    'password' => $env->get('DB_PASSWORD', '') ?? '',
    'charset' => $env->get('DB_CHARSET', 'utf8mb4') ?? 'utf8mb4',
]);
$pdo = $database->connection();
$service = new ContentService($pdo, new ContentRepository($pdo), new ContentSanitizer());
$result = $service->publishDue();

echo sprintf(
    "Published due content: posts=%d pages=%d announcements=%d\n",
    $result['posts'],
    $result['pages'],
    $result['announcements']
);