<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Controllers\Api;

use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;
use Warext\MinecraftWeb\Services\Api\ApiRateLimiter;
use Warext\MinecraftWeb\Services\Api\ApiTokenService;
use Warext\MinecraftWeb\Services\Integrations\DiscordRoleSyncService;

final class DiscordSyncApiController
{
    public function __construct(
        private readonly ApiTokenService $tokens,
        private readonly ApiRateLimiter $rateLimiter,
        private readonly DiscordRoleSyncService $sync
    ) {
    }

    /** @param array<string,string> $params */
    public function linkedUsers(Request $request, array $params = []): Response
    {
        try {
            $token = $this->tokens->authenticate(
                (string) ($request->header('Authorization') ?? ''),
                $request->ip()
            );
        } catch (\InvalidArgumentException $exception) {
            return $this->error(401, 'invalid_token', $exception->getMessage())
                ->withHeader('WWW-Authenticate', 'Bearer');
        }

        if (!in_array('discord:sync', $token['scopes'], true)) {
            return $this->error(403, 'insufficient_scope', 'API token discord:sync kapsamına sahip değil.')
                ->withHeader('WWW-Authenticate', 'Bearer scope="discord:sync"');
        }
        try {
            $this->sync->assertCanManage($token['user_id']);
        } catch (\RuntimeException $exception) {
            return $this->error(403, 'integration_permission_required', $exception->getMessage());
        }

        $rate = $this->rateLimiter->consume($token['id']);
        if (!$rate['allowed']) {
            return $this->error(429, 'rate_limited', 'API istek sınırına ulaşıldı.')
                ->withHeader('Retry-After', (string) max(1, $rate['reset'] - time()));
        }

        $afterRaw = $request->query('after_id', '0');
        $limitRaw = $request->query('limit', '100');
        if (!is_scalar($afterRaw) || !ctype_digit((string) $afterRaw)
            || !is_scalar($limitRaw) || !ctype_digit((string) $limitRaw)) {
            return $this->error(422, 'invalid_pagination', 'after_id ve limit pozitif tam sayı olmalıdır.');
        }

        try {
            $result = $this->sync->linkedUsers((int) $afterRaw, (int) $limitRaw);
        } catch (\Throwable) {
            return $this->error(500, 'discord_sync_failed', 'Discord rol eşitleme verisi alınamadı.');
        }
        return Response::json([
            'data' => $result,
            'error' => null,
            'meta' => ['count' => count($result['items']), 'limit' => max(1, min(500, (int) $limitRaw))],
        ])
            ->withHeader('X-RateLimit-Limit', (string) $rate['limit'])
            ->withHeader('X-RateLimit-Remaining', (string) $rate['remaining'])
            ->withHeader('X-RateLimit-Reset', (string) $rate['reset']);
    }

    private function error(int $status, string $code, string $message): Response
    {
        return Response::json(['error' => ['code' => $code, 'message' => $message]], $status);
    }
}
