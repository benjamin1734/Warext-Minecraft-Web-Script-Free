<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Integrations;

use Warext\MinecraftWeb\Repositories\DiscordRoleSyncRepository;
use Warext\MinecraftWeb\Repositories\SettingsRepository;
use Warext\MinecraftWeb\Security\AppKeyCipher;
use Warext\MinecraftWeb\Services\PermissionService;

final class DiscordRoleSyncService
{
    public function __construct(
        private readonly DiscordRoleSyncRepository $repository,
        private readonly PermissionService $permissions,
        private readonly SettingsRepository $settings,
        private readonly AppKeyCipher $cipher
    ) {
    }

    /** @return list<array<string,mixed>> */
    public function roles(): array
    {
        return $this->permissions->allRoles();
    }

    /** @return list<array{role_key:string,role_name:string,discord_role_id:string}> */
    public function mappings(): array
    {
        return $this->repository->mappings();
    }

    /** @return array{guild_id:string,bot_token_configured:bool} */
    public function configurationView(): array
    {
        return [
            'guild_id' => $this->settings->get('discord_role_sync', 'guild_id', '') ?? '',
            'bot_token_configured' => ($this->settings->get('discord_role_sync', 'encrypted_bot_token', '') ?? '') !== '',
        ];
    }

    public function saveConfiguration(int $actorUserId, string $guildId, string $botToken): void
    {
        $this->assertCanManage($actorUserId);
        $guildId = trim($guildId);
        if (preg_match('/^[0-9]{18,20}$/', $guildId) !== 1) {
            throw new \InvalidArgumentException('Discord sunucu kimliği 18–20 rakam olmalıdır.');
        }
        $botToken = trim($botToken);
        $existingToken = $this->settings->get('discord_role_sync', 'encrypted_bot_token', '');
        if ($botToken === '' && ($existingToken === null || $existingToken === '')) {
            throw new \InvalidArgumentException('Discord bot tokenı gerekli.');
        }
        if ($botToken !== '') {
            if (strlen($botToken) < 20 || strlen($botToken) > 256 || preg_match('/[\r\n\x00-\x20]/', $botToken)) {
                throw new \InvalidArgumentException('Discord bot tokenı biçimi geçersiz.');
            }
            $this->settings->set(
                'discord_role_sync',
                'encrypted_bot_token',
                $this->cipher->encrypt($botToken, 'discord.role_sync.bot_token')
            );
        }
        $this->settings->set('discord_role_sync', 'guild_id', $guildId);
    }

    /** @return array{guild_name:string,bot_username:string,role_count:int,can_manage_roles:bool,warnings:list<string>} */
    public function testConnection(int $actorUserId): array
    {
        $this->assertCanManage($actorUserId);
        [$guildId, $token] = $this->credentials();
        $bot = $this->discordRequest('GET', '/users/@me', $token);
        if ($bot['status'] !== 200 || !is_string($bot['json']['id'] ?? null)) {
            throw new \RuntimeException('Discord bot kimliği doğrulanamadı. Tokenı ve bot uygulamasını kontrol et.');
        }
        $guild = $this->discordRequest('GET', '/guilds/' . rawurlencode($guildId), $token);
        if ($guild['status'] !== 200 || !is_string($guild['json']['name'] ?? null)) {
            throw new \RuntimeException('Bot Discord sunucusuna erişemedi. Bot davetini ve sunucu kimliğini kontrol et.');
        }
        $member = $this->discordRequest(
            'GET',
            '/guilds/' . rawurlencode($guildId) . '/members/' . rawurlencode((string) $bot['json']['id']),
            $token
        );
        if ($member['status'] !== 200 || !is_array($member['json']['roles'] ?? null)) {
            throw new \RuntimeException('Bot seçilen Discord sunucusunun üyesi değil veya üye bilgisi okunamıyor.');
        }
        $rolesResponse = $this->discordRequest('GET', '/guilds/' . rawurlencode($guildId) . '/roles', $token);
        if ($rolesResponse['status'] !== 200 || !array_is_list($rolesResponse['json'])) {
            throw new \RuntimeException('Discord sunucu rolleri alınamadı. Bot izinlerini kontrol et.');
        }
        $rolesById = [];
        foreach ($rolesResponse['json'] as $role) {
            if (is_array($role) && is_string($role['id'] ?? null)) {
                $rolesById[$role['id']] = $role;
            }
        }
        $memberRoleIds = array_values(array_filter($member['json']['roles'], 'is_string'));
        $permissionBits = 0;
        $highestPosition = -1;
        foreach ($rolesById as $roleId => $role) {
            if ($roleId === $guildId || in_array($roleId, $memberRoleIds, true)) {
                $permissionBits |= (int) ($role['permissions'] ?? 0);
                if ($roleId !== $guildId) {
                    $highestPosition = max($highestPosition, (int) ($role['position'] ?? -1));
                }
            }
        }
        $canManageRoles = ($permissionBits & ((1 << 28) | (1 << 3))) !== 0;
        $warnings = [];
        if (!$canManageRoles) {
            $warnings[] = 'Bot hesabında Rolleri Yönet veya Yönetici izni bulunmuyor.';
        }
        foreach ($this->managedRoleIds() as $roleId) {
            $role = $rolesById[$roleId] ?? null;
            if ($role === null) {
                $warnings[] = 'Eşlenmiş Discord rolü sunucuda bulunamadı: ' . $roleId;
            } elseif ((int) ($role['position'] ?? -1) >= $highestPosition) {
                $warnings[] = 'Botun en üst rolü şu eşlenmiş rolün üstüne taşınmalı: ' . (string) ($role['name'] ?? $roleId);
            }
        }
        return [
            'guild_name' => (string) $guild['json']['name'],
            'bot_username' => (string) ($bot['json']['username'] ?? 'Discord Bot'),
            'role_count' => count($rolesById),
            'can_manage_roles' => $canManageRoles,
            'warnings' => array_values(array_unique($warnings)),
        ];
    }

    /** @return array{processed:int,updated:int,unchanged:int,not_in_server:int,next_after_id:int,has_more:bool} */
    public function synchronizeBatch(int $actorUserId, int $afterUserId, int $limit = 5): array
    {
        $this->assertCanManage($actorUserId);
        [$guildId, $token] = $this->credentials();
        $limit = max(1, min(10, $limit));
        $managedRoleIds = $this->managedRoleIds();
        $page = $this->repository->linkedUsers($afterUserId, $limit);
        if ($managedRoleIds === []) {
            throw new \RuntimeException('Önce en az bir Warext rolünü Discord rolüyle eşle.');
        }
        $processed = 0;
        $updated = 0;
        $unchanged = 0;
        $notInServer = 0;
        foreach ($page as $account) {
            $member = $this->discordRequest(
                'GET',
                '/guilds/' . rawurlencode($guildId) . '/members/' . rawurlencode($account['discord_user_id']),
                $token
            );
            if ($member['status'] === 404) {
                $notInServer++;
                $processed++;
                continue;
            }
            if ($member['status'] !== 200 || !is_array($member['json']['roles'] ?? null)) {
                throw new \RuntimeException('Discord üyesi okunamadı. Bot izinlerini ve sunucu bağlantısını kontrol et.');
            }
            $current = array_values(array_unique(array_filter($member['json']['roles'], 'is_string')));
            $desired = array_values(array_intersect($account['role_ids'], $managedRoleIds));
            $unmanaged = array_values(array_diff($current, $managedRoleIds));
            $target = array_values(array_unique(array_merge($unmanaged, $desired)));
            sort($target, SORT_STRING);
            $compare = $current;
            sort($compare, SORT_STRING);
            if ($target === $compare) {
                $unchanged++;
                $processed++;
                continue;
            }
            $result = $this->discordRequest(
                'PATCH',
                '/guilds/' . rawurlencode($guildId) . '/members/' . rawurlencode($account['discord_user_id']),
                $token,
                ['roles' => $target]
            );
            if ($result['status'] < 200 || $result['status'] >= 300) {
                throw new \RuntimeException('Discord rolü uygulanamadı. Bot rol sırasını ve Rolleri Yönet iznini kontrol et.');
            }
            $updated++;
            $processed++;
        }
        $lastUserId = $page === [] ? $afterUserId : (int) end($page)['user_id'];
        $hasMore = count($page) === $limit && $this->repository->linkedUserCountAfter($lastUserId, 1) > 0;
        return [
            'processed' => $processed,
            'updated' => $updated,
            'unchanged' => $unchanged,
            'not_in_server' => $notInServer,
            'next_after_id' => $lastUserId,
            'has_more' => $hasMore,
        ];
    }

    /** @param array<string,mixed> $submitted */
    public function saveMappings(int $actorUserId, array $submitted): void
    {
        $this->assertCanManage($actorUserId);
        $known = [];
        foreach ($this->permissions->allRoles() as $role) {
            $key = (string) ($role['role_key'] ?? '');
            if ($key !== '') {
                $known[$key] = true;
            }
        }
        foreach ($submitted as $roleKey => $rawIds) {
            if (!is_string($roleKey) || !isset($known[$roleKey])) {
                throw new \InvalidArgumentException('Bilinmeyen Warext rolü.');
            }
            if (!is_string($rawIds)) {
                throw new \InvalidArgumentException('Discord rol kimlikleri metin olmalıdır.');
            }
            $ids = preg_split('/[\s,]+/', trim($rawIds), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $normalized = [];
            foreach ($ids as $id) {
                if (preg_match('/^[0-9]{18,20}$/', $id) !== 1) {
                    throw new \InvalidArgumentException('Discord rol kimliği 18–20 rakam olmalıdır.');
                }
                $normalized[$id] = true;
            }
            $mappings[$roleKey] = array_keys($normalized);
        }
        $this->repository->replaceAll($mappings ?? []);
    }

    /** @return array{items:list<array{user_id:int,discord_user_id:string,discord_username:string,role_ids:list<string>}>,next_after_id:int,has_more:bool} */
    public function linkedUsers(int $afterUserId, int $limit): array
    {
        $limit = max(1, min(500, $limit));
        $items = $this->repository->linkedUsers($afterUserId, $limit);
        $hasMore = count($items) === $limit
            && $this->repository->linkedUserCountAfter((int) end($items)['user_id'], 1) > 0;
        return [
            'items' => $items,
            'next_after_id' => $items === [] ? $afterUserId : (int) end($items)['user_id'],
            'has_more' => $hasMore,
        ];
    }

    public function assertCanManage(int $userId): void
    {
        if (!$this->permissions->can($userId, 'integrations.discord.sync')) {
            throw new \RuntimeException('Discord rol eşitleme yönetim izni gerekli.');
        }
    }

    /** @return list<string> */
    private function managedRoleIds(): array
    {
        $ids = [];
        foreach ($this->repository->mappings() as $mapping) {
            $id = (string) ($mapping['discord_role_id'] ?? '');
            if ($id !== '') {
                $ids[$id] = true;
            }
        }
        return array_keys($ids);
    }

    /** @return array{0:string,1:string} */
    private function credentials(): array
    {
        $guildId = $this->settings->get('discord_role_sync', 'guild_id', '') ?? '';
        $encrypted = $this->settings->get('discord_role_sync', 'encrypted_bot_token', '') ?? '';
        if (preg_match('/^[0-9]{18,20}$/', $guildId) !== 1 || $encrypted === '') {
            throw new \RuntimeException('Önce Discord sunucu kimliğini ve bot tokenını kaydet.');
        }
        try {
            return [$guildId, $this->cipher->decrypt($encrypted, 'discord.role_sync.bot_token')];
        } catch (\Throwable $exception) {
            throw new \RuntimeException('Kayıtlı Discord bot tokenı çözülemedi. Tokenı yeniden kaydet.', 0, $exception);
        }
    }

    /** @param array<string,mixed>|null $payload @return array{status:int,json:array<string,mixed>|list<mixed>} */
    private function discordRequest(string $method, string $path, string $token, ?array $payload = null): array
    {
        $handle = curl_init('https://discord.com/api/v10' . $path);
        if ($handle === false) {
            throw new \RuntimeException('Discord bağlantısı başlatılamadı.');
        }
        $headers = ['Accept: application/json', 'Authorization: Bot ' . $token];
        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
        ];
        if ($payload !== null) {
            $options[CURLOPT_POSTFIELDS] = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
            $options[CURLOPT_HTTPHEADER][] = 'Content-Type: application/json';
        }
        curl_setopt_array($handle, $options);
        $body = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        if (!is_string($body)) {
            throw new \RuntimeException('Discord servisine ulaşılamadı. SSL, DNS ve sunucu çıkış bağlantısını kontrol et.');
        }
        if ($body === '') {
            return ['status' => $status, 'json' => []];
        }
        try {
            $decoded = json_decode($body, true, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new \RuntimeException('Discord yanıtı okunamadı.', 0, $exception);
        }
        if (!is_array($decoded)) {
            throw new \RuntimeException('Discord yanıtı beklenen biçimde değil.');
        }
        return ['status' => $status, 'json' => $decoded];
    }
}
