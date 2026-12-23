<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Api;

use Warext\MinecraftWeb\Repositories\ApiTokenRepository;
use Warext\MinecraftWeb\Repositories\UserRepository;
use Warext\MinecraftWeb\Services\AuditService;
use Warext\MinecraftWeb\Services\BanService;

final class ApiTokenService
{
    public const SCOPES = [
        'account:read',
        'store:read',
        'orders:read',
        'wallet:read',
        'news:read',
        'server:read',
        'discord:sync',
    ];

    public function __construct(
        private readonly ApiTokenRepository $tokens,
        private readonly UserRepository $users,
        private readonly BanService $bans,
        private readonly AuditService $audit
    ) {
    }

    /**
     * @param list<string> $scopes
     * @return array{id:int,token:string,name:string,scopes:list<string>,expires_at:?string}
     */
    public function createToken(
        int $userId,
        string $name,
        array $scopes,
        ?int $expiresInDays,
        string $ipAddress,
        string $userAgent
    ): array {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 80) {
            throw new \InvalidArgumentException('Token name must be between 1 and 80 characters.');
        }

        $scopes = array_values(array_unique(array_map('trim', $scopes)));
        if ($scopes === []) {
            throw new \InvalidArgumentException('At least one API scope is required.');
        }
        foreach ($scopes as $scope) {
            if (!in_array($scope, self::SCOPES, true)) {
                throw new \InvalidArgumentException('Unknown API scope: ' . $scope);
            }
        }

        if ($this->tokens->activeCountForUser($userId) >= 20) {
            throw new \InvalidArgumentException('Active API token limit reached.');
        }

        if ($expiresInDays !== null && ($expiresInDays < 1 || $expiresInDays > 365)) {
            throw new \InvalidArgumentException('Token expiry must be between 1 and 365 days.');
        }

        $selector = bin2hex(random_bytes(12));
        $validator = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $expiresAt = $expiresInDays !== null
            ? gmdate('Y-m-d H:i:s', time() + ($expiresInDays * 86400))
            : null;

        $id = $this->tokens->create(
            $userId,
            $name,
            $selector,
            hash('sha256', $validator),
            $scopes,
            $expiresAt
        );

        $this->audit->record(
            $userId,
            'api.token.create',
            'api_token',
            (string) $id,
            $ipAddress,
            $userAgent,
            null,
            ['name' => $name, 'scopes' => $scopes, 'expires_at' => $expiresAt]
        );

        return [
            'id' => $id,
            'token' => 'wxt_' . $selector . '.' . $validator,
            'name' => $name,
            'scopes' => $scopes,
            'expires_at' => $expiresAt,
        ];
    }

    /** @return list<array<string,mixed>> */
    public function listForUser(int $userId): array
    {
        $result = [];
        foreach ($this->tokens->forUser($userId) as $row) {
            $scopes = json_decode((string) $row['scopes_json'], true);
            $result[] = [
                'id' => (int) $row['id'],
                'name' => (string) $row['name'],
                'token_hint' => 'wxt_' . (string) $row['selector'] . '.…',
                'scopes' => is_array($scopes) ? array_values(array_filter($scopes, 'is_string')) : [],
                'expires_at' => $row['expires_at'],
                'revoked_at' => $row['revoked_at'],
                'last_used_at' => $row['last_used_at'],
                'created_at' => $row['created_at'],
            ];
        }

        return $result;
    }

    public function revoke(
        int $userId,
        int $tokenId,
        string $ipAddress,
        string $userAgent
    ): bool {
        $revoked = $this->tokens->revokeForUser($tokenId, $userId);
        if ($revoked) {
            $this->audit->record(
                $userId,
                'api.token.revoke',
                'api_token',
                (string) $tokenId,
                $ipAddress,
                $userAgent
            );
        }

        return $revoked;
    }

    /**
     * @return array{id:int,user_id:int,scopes:list<string>}
     */
    public function authenticate(string $authorizationHeader, string $ipAddress): array
    {
        if (!preg_match('/^Bearer\s+(wxt_([a-f0-9]{24})\.([A-Za-z0-9_-]{43}))$/i', trim($authorizationHeader), $matches)) {
            throw new \InvalidArgumentException('A valid Bearer token is required.');
        }

        $selector = strtolower($matches[2]);
        $validator = $matches[3];
        $row = $this->tokens->findBySelector($selector);

        if (
            $row === null
            || !hash_equals((string) $row['token_hash'], hash('sha256', $validator))
        ) {
            throw new \InvalidArgumentException('API token is invalid or expired.');
        }

        $userId = (int) $row['user_id'];
        $user = $this->users->findById($userId);
        if ($user === null || (string) $user['status'] !== 'active' || $this->bans->activeBan($userId) !== null) {
            throw new \InvalidArgumentException('API token owner is not active.');
        }

        $decoded = json_decode((string) $row['scopes_json'], true);
        $scopes = is_array($decoded)
            ? array_values(array_filter($decoded, 'is_string'))
            : [];

        $this->tokens->touchUsage((int) $row['id'], $ipAddress);

        return [
            'id' => (int) $row['id'],
            'user_id' => $userId,
            'scopes' => $scopes,
        ];
    }
}
