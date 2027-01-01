<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Minecraft;

use Warext\MinecraftWeb\Repositories\MinecraftServerRepository;
use Warext\MinecraftWeb\Security\AppKeyCipher;

final class MinecraftServerService
{
    public function __construct(
        private readonly MinecraftServerRepository $servers,
        private readonly AppKeyCipher $cipher
    ) {
    }

    /** @param array<string,mixed> $input */
    public function create(array $input): int
    {
        $data = $this->validate($input, true);
        $data['rcon_password_encrypted'] = $this->cipher->encrypt(
            (string) $input['rcon_password'],
            'warext:minecraft:rcon:v1'
        );

        return $this->servers->create($data);
    }

    /** @param array<string,mixed> $input */
    public function update(int $id, array $input): void
    {
        if ($this->servers->find($id) === null) {
            throw new \InvalidArgumentException('Minecraft server not found.');
        }

        $data = $this->validate($input, false);
        $password = trim((string) ($input['rcon_password'] ?? ''));

        if ($password !== '') {
            $data['rcon_password_encrypted'] = $this->cipher->encrypt(
                $password,
                'warext:minecraft:rcon:v1'
            );
        }

        $this->servers->update($id, $data);
    }

    public function delete(int $id): void
    {
        if ($this->servers->find($id) === null) {
            throw new \InvalidArgumentException('Minecraft server not found.');
        }

        $this->servers->delete($id);
    }

    /** @param array<string,mixed> $input
     *  @return array<string,mixed>
     */
    private function validate(array $input, bool $passwordRequired): array
    {
        $name = trim((string) ($input['name'] ?? ''));
        $slug = strtolower(trim((string) ($input['slug'] ?? '')));
        $host = trim((string) ($input['host'] ?? ''));
        $publicAddress = trim((string) ($input['public_address'] ?? ''));
        $password = (string) ($input['rcon_password'] ?? '');
        $port = (int) ($input['port'] ?? 25565);
        $rconPort = (int) ($input['rcon_port'] ?? 25575);
        $timeoutMs = (int) ($input['timeout_ms'] ?? 3000);
        $provider = strtolower(trim((string) ($input['provider'] ?? 'rcon')));
        $groupId = (int) ($input['group_id'] ?? 0);

        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            throw new \InvalidArgumentException('Server name must be 2-120 characters.');
        }
        if ($slug === '') {
            $slug = $this->generateUniqueSlug($name);
        }
        if (preg_match('/^[a-z0-9][a-z0-9-]{0,118}[a-z0-9]$/', $slug) !== 1) {
            throw new \InvalidArgumentException('Server slug is invalid.');
        }
        if (
            $host === ''
            || strlen($host) > 255
            || preg_match('/^[A-Za-z0-9.\-:]+$/', $host) !== 1
        ) {
            throw new \InvalidArgumentException('Server host is invalid.');
        }
        if ($publicAddress !== '') {
            $validAddress = preg_match(
                '/^(?:[A-Za-z0-9](?:[A-Za-z0-9.-]*[A-Za-z0-9])?|\[[0-9A-Fa-f:]+\])(?::([0-9]{1,5}))?$/D',
                $publicAddress,
                $addressMatch
            ) === 1;
            $addressPortValid = !isset($addressMatch[1])
                || ((int) $addressMatch[1] >= 1 && (int) $addressMatch[1] <= 65535);
            if (strlen($publicAddress) > 255 || !$validAddress || !$addressPortValid) {
                throw new \InvalidArgumentException('Oyunculara gösterilecek sunucu adresi geçersiz.');
            }
        }
        if ($port < 1 || $port > 65535 || $rconPort < 1 || $rconPort > 65535) {
            throw new \InvalidArgumentException('Server port is invalid.');
        }
        if ($timeoutMs < 250 || $timeoutMs > 10000) {
            throw new \InvalidArgumentException('Timeout must be between 250 and 10000 ms.');
        }
        if (!in_array($provider, ['rcon', 'websend', 'websender'], true)) {
            throw new \InvalidArgumentException('Minecraft bağlantı yöntemi desteklenmiyor.');
        }
        if ($groupId < 0 || ($groupId > 0 && !$this->servers->groupExists($groupId))) {
            throw new \InvalidArgumentException('Seçilen oyun grubu bulunamadı.');
        }
        if ($passwordRequired && trim($password) === '') {
            throw new \InvalidArgumentException('RCON password is required.');
        }
        if (strlen($password) > 255) {
            throw new \InvalidArgumentException('RCON password is too long.');
        }

        return [
            'group_id' => $groupId > 0 ? $groupId : null,
            'name' => $name,
            'slug' => $slug,
            'host' => $host,
            'public_address' => $publicAddress !== '' ? $publicAddress : null,
            'port' => $port,
            'rcon_port' => $rconPort,
            'provider' => $provider,
            'enabled' => !empty($input['enabled']),
            'is_public' => !empty($input['is_public']),
            'is_primary' => !empty($input['is_primary']),
            'timeout_ms' => $timeoutMs,
        ];
    }

    private function generateUniqueSlug(string $name): string
    {
        $replaced = strtr($name, ['ç' => 'c', 'Ç' => 'c', 'ğ' => 'g', 'Ğ' => 'g', 'ı' => 'i', 'İ' => 'i', 'ö' => 'o', 'Ö' => 'o', 'ş' => 's', 'Ş' => 's', 'ü' => 'u', 'Ü' => 'u']);
        $converted = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $replaced);
        $ascii = strtolower(is_string($converted) ? $converted : $replaced);
        $base = trim((string) preg_replace('/[^a-z0-9]+/', '-', $ascii), '-');
        if ($base === '') {
            $base = 'server';
        }
        if (strlen($base) < 2) {
            $base .= '-1';
        }
        $base = rtrim(substr($base, 0, 120), '-');
        if (strlen($base) < 2) {
            $base = 'server';
        }
        $existing = [];
        foreach ($this->servers->all() as $server) {
            $s = strtolower(trim((string) ($server['slug'] ?? '')));
            if ($s !== '') {
                $existing[$s] = true;
            }
        }
        if (!isset($existing[$base])) {
            return $base;
        }
        $counter = 2;
        do {
            $suffix = '-' . $counter;
            $candidate = rtrim(substr($base, 0, 120 - strlen($suffix)), '-') . $suffix;
            $counter++;
        } while (isset($existing[$candidate]));

        return $candidate;
    }
}
