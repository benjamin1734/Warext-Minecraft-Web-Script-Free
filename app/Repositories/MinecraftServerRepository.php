<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Repositories;

final class MinecraftServerRepository
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    /** @return list<array<string,mixed>> */
    public function all(): array
    {
        $rows = $this->pdo->query(
            'SELECT s.*, g.name AS group_name
             FROM minecraft_servers s
             LEFT JOIN minecraft_server_groups g ON g.id = s.group_id
             ORDER BY s.is_primary DESC, s.name ASC'
        )->fetchAll();

        return array_values(array_filter($rows, 'is_array'));
    }

    /** @return list<array<string,mixed>> */
    public function groups(): array
    {
        $rows = $this->pdo->query(
            'SELECT g.id, g.group_key, g.name, g.image_url, g.sort_order, g.enabled,
                    COUNT(s.id) AS server_count
             FROM minecraft_server_groups g
             LEFT JOIN minecraft_servers s ON s.group_id = g.id
             GROUP BY g.id, g.group_key, g.name, g.image_url, g.sort_order, g.enabled
             ORDER BY g.sort_order ASC, g.name ASC'
        )->fetchAll();

        return array_values(array_filter($rows, 'is_array'));
    }

    public function groupExists(int $id): bool
    {
        $statement = $this->pdo->prepare(
            'SELECT 1 FROM minecraft_server_groups WHERE id = ? LIMIT 1'
        );
        $statement->execute([$id]);

        return (bool) $statement->fetchColumn();
    }

    public function groupKeyExists(string $key): bool
    {
        $statement = $this->pdo->prepare(
            'SELECT 1 FROM minecraft_server_groups WHERE group_key = ? LIMIT 1'
        );
        $statement->execute([$key]);

        return (bool) $statement->fetchColumn();
    }

    /** @param array{group_key:string,name:string,image_url:?string,sort_order:int,enabled:int} $data */
    public function createGroup(array $data): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO minecraft_server_groups (group_key, name, image_url, sort_order, enabled)
             VALUES (?, ?, ?, ?, ?)'
        );
        $statement->execute([
            $data['group_key'], $data['name'], $data['image_url'],
            $data['sort_order'], $data['enabled'],
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /** @param array{name:string,image_url:?string,sort_order:int,enabled:int} $data */
    public function updateGroup(int $id, array $data): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE minecraft_server_groups
             SET name = ?, image_url = ?, sort_order = ?, enabled = ?, updated_at = UTC_TIMESTAMP()
             WHERE id = ?'
        );
        $statement->execute([
            $data['name'], $data['image_url'], $data['sort_order'], $data['enabled'], $id,
        ]);
    }

    /** @return array<string,mixed>|null */
    public function find(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM minecraft_servers WHERE id = ? LIMIT 1'
        );
        $statement->execute([$id]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    /** @return array<string,mixed>|null */
    public function primaryPublic(): ?array
    {
        $row = $this->pdo->query(
            "SELECT * FROM minecraft_servers
             WHERE enabled = 1 AND is_public = 1
             ORDER BY is_primary DESC, id ASC
             LIMIT 1"
        )->fetch();

        return is_array($row) ? $row : null;
    }

    /** @return list<array<string,mixed>> Public connection and cached health fields only. */
    public function publicEnabled(): array
    {
        $rows = $this->pdo->query(
            "SELECT id, public_id, name, slug, public_address, port, is_primary,
                    health_status, last_checked_at, last_latency_ms,
                    online_players, max_players
             FROM minecraft_servers
             WHERE enabled = 1 AND is_public = 1
             ORDER BY is_primary DESC, name ASC, id ASC"
        )->fetchAll();

        return array_values(array_filter($rows, 'is_array'));
    }

    /** @param array<string,mixed> $data */
    public function create(array $data): int
    {
        if (!empty($data['is_primary'])) {
            $this->pdo->exec('UPDATE minecraft_servers SET is_primary = 0');
        }

        $statement = $this->pdo->prepare(
            'INSERT INTO minecraft_servers (
                group_id, public_id, name, slug, host, public_address, port, rcon_port,
                rcon_password_encrypted, provider, enabled,
                is_public, is_primary, timeout_ms
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $statement->execute([
            $data['group_id'],
            strtoupper(substr(bin2hex(random_bytes(16)), 0, 26)),
            $data['name'],
            $data['slug'],
            $data['host'],
            $data['public_address'],
            $data['port'],
            $data['rcon_port'],
            $data['rcon_password_encrypted'],
            $data['provider'] ?? 'rcon',
            !empty($data['enabled']) ? 1 : 0,
            !empty($data['is_public']) ? 1 : 0,
            !empty($data['is_primary']) ? 1 : 0,
            $data['timeout_ms'],
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /** @param array<string,mixed> $data */
    public function update(int $id, array $data): void
    {
        if (!empty($data['is_primary'])) {
            $statement = $this->pdo->prepare(
                'UPDATE minecraft_servers SET is_primary = 0 WHERE id <> ?'
            );
            $statement->execute([$id]);
        }

        $sql = 'UPDATE minecraft_servers
                SET group_id = ?, name = ?, slug = ?, host = ?, public_address = ?, port = ?, rcon_port = ?,
                    provider = ?, enabled = ?, is_public = ?, is_primary = ?,
                    timeout_ms = ?';
        $params = [
            $data['group_id'],
            $data['name'], $data['slug'], $data['host'], $data['public_address'], $data['port'],
            $data['rcon_port'], $data['provider'] ?? 'rcon',
            !empty($data['enabled']) ? 1 : 0,
            !empty($data['is_public']) ? 1 : 0,
            !empty($data['is_primary']) ? 1 : 0,
            $data['timeout_ms'],
        ];

        if (isset($data['rcon_password_encrypted'])) {
            $sql .= ', rcon_password_encrypted = ?';
            $params[] = $data['rcon_password_encrypted'];
        }

        $sql .= ', updated_at = UTC_TIMESTAMP() WHERE id = ?';
        $params[] = $id;
        $this->pdo->prepare($sql)->execute($params);
    }

    public function delete(int $id): void
    {
        $this->pdo->prepare('DELETE FROM minecraft_servers WHERE id = ?')->execute([$id]);
    }

    public function recordHealth(
        int $id,
        string $status,
        ?int $latencyMs,
        ?string $response,
        ?string $error,
        ?int $onlinePlayers = null,
        ?int $maxPlayers = null
    ): void {
        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare(
                'UPDATE minecraft_servers
                 SET health_status = ?, last_checked_at = UTC_TIMESTAMP(),
                     last_latency_ms = ?, online_players = ?, max_players = ?,
                     last_error = ?, updated_at = UTC_TIMESTAMP()
                 WHERE id = ?'
            )->execute([$status, $latencyMs, $onlinePlayers, $maxPlayers, $error, $id]);

            $this->pdo->prepare(
                'INSERT INTO minecraft_server_health_checks
                    (server_id, status, latency_ms, response_excerpt, error)
                 VALUES (?, ?, ?, ?, ?)'
            )->execute([$id, $status, $latencyMs, $response, $error]);

            $this->pdo->commit();
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

}
