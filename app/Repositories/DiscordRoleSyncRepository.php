<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Repositories;

final class DiscordRoleSyncRepository
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    /** @return list<array{role_key:string,role_name:string,discord_role_id:string}> */
    public function mappings(): array
    {
        $rows = $this->pdo->query(
            'SELECT m.role_key, r.name AS role_name, m.discord_role_id
             FROM discord_role_mappings m
             JOIN roles r ON r.role_key = m.role_key
             ORDER BY r.name, m.discord_role_id'
        )->fetchAll(\PDO::FETCH_ASSOC);
        return array_values(array_filter($rows, 'is_array'));
    }

    /** @param array<string,list<string>> $mappings */
    public function replaceAll(array $mappings): void
    {
        $this->pdo->beginTransaction();
        try {
            $this->pdo->exec('DELETE FROM discord_role_mappings');
            if ($mappings !== []) {
                $insert = $this->pdo->prepare('INSERT INTO discord_role_mappings (role_key, discord_role_id) VALUES (?, ?)');
                foreach ($mappings as $roleKey => $roleIds) {
                    foreach ($roleIds as $roleId) {
                    $insert->execute([$roleKey, $roleId]);
                    }
                }
            }
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    /** @return list<array{user_id:int,discord_user_id:string,discord_username:string,role_ids:list<string>}> */
    public function linkedUsers(int $afterUserId, int $limit): array
    {
        // Page users first so a user's full role list is never split between pages.
        $statement = $this->pdo->prepare(
            "SELECT a.user_id, a.discord_user_id, a.discord_username, m.discord_role_id
             FROM (
                 SELECT a.user_id, a.discord_user_id, a.discord_username
                 FROM user_discord_accounts a
                 JOIN users u ON u.id = a.user_id AND u.status = 'active'
                 WHERE a.user_id > ?
                 ORDER BY a.user_id
                 LIMIT ?
             ) a
             JOIN users u ON u.id = a.user_id AND u.status = 'active'
             LEFT JOIN user_roles ur ON ur.user_id = a.user_id
             LEFT JOIN roles r ON r.id = ur.role_id
             LEFT JOIN discord_role_mappings m ON m.role_key = r.role_key
             ORDER BY a.user_id, m.discord_role_id"
        );
        $statement->bindValue(1, $afterUserId, \PDO::PARAM_INT);
        $statement->bindValue(2, $limit, \PDO::PARAM_INT);
        $statement->execute();
        $byUser = [];
        foreach ($statement->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $id = (int) $row['user_id'];
            if (!isset($byUser[$id])) {
                $byUser[$id] = [
                    'user_id' => $id,
                    'discord_user_id' => (string) $row['discord_user_id'],
                    'discord_username' => (string) $row['discord_username'],
                    'role_ids' => [],
                ];
            }
            if (is_string($row['discord_role_id'] ?? null) && $row['discord_role_id'] !== '') {
                $byUser[$id]['role_ids'][$row['discord_role_id']] = true;
            }
        }
        foreach ($byUser as &$user) {
            $user['role_ids'] = array_keys($user['role_ids']);
        }
        unset($user);
        return array_values($byUser);
    }

    public function linkedUserCountAfter(int $afterUserId, int $limit): int
    {
        $statement = $this->pdo->prepare(
            "SELECT COUNT(*) FROM (
                 SELECT a.user_id
                 FROM user_discord_accounts a
                 JOIN users u ON u.id = a.user_id AND u.status = 'active'
                 WHERE a.user_id > ?
                 ORDER BY a.user_id
                 LIMIT ?
             ) page"
        );
        $statement->bindValue(1, $afterUserId, \PDO::PARAM_INT);
        $statement->bindValue(2, $limit, \PDO::PARAM_INT);
        $statement->execute();
        return (int) $statement->fetchColumn();
    }
}
