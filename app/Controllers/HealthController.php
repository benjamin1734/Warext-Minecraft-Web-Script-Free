<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Controllers;

use Warext\MinecraftWeb\Database\DatabaseManager;
use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;
use Warext\MinecraftWeb\Support\RuntimeRequirements;

final class HealthController
{
    /** @param list<string> $requiredExtensions */
    public function __construct(
        private readonly string $basePath,
        private readonly array $requiredExtensions,
        private readonly ?DatabaseManager $database = null,
    ) {
    }

    /** @param array<string,string> $params */
    public function __invoke(Request $request, array $params = []): Response
    {
        $checks = [
            'php' => RuntimeRequirements::phpSupported(),
            'storage' => is_writable($this->basePath . '/storage'),
        ];

        foreach ($this->requiredExtensions as $extension) {
            $checks['ext:' . $extension] = extension_loaded($extension);
        }

        if ($this->database instanceof DatabaseManager) {
            try {
                $checks['database'] = $this->database->connection()->query('SELECT 1')->fetchColumn() == 1;
            } catch (\Throwable) {
                $checks['database'] = false;
            }
        }

        $healthy = !in_array(false, $checks, true);

        return Response::json([
            'success' => $healthy,
            'data' => [
                'status' => $healthy ? 'ok' : 'degraded',
                'version' => trim((string) @file_get_contents($this->basePath . '/VERSION')),
                'checks' => $checks,
            ],
            'error' => $healthy ? null : [
                'code' => 'health_check_failed',
                'message' => 'One or more health checks failed.',
            ],
            'meta' => ['time' => gmdate('c')],
        ], $healthy ? 200 : 503);
    }
}
