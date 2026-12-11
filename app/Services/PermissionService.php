<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services;

final class PermissionService
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    public function can(
        int $userId,
        string $permissionKey
    ): bool {
        $override = $this->pdo->prepare(
            'SELECT up.effect
             FROM user_permissions up
             JOIN permissions p ON p.id = up.permission_id
             WHERE up.user_id = ?
               AND p.permission_key = ?
             LIMIT 1'
        );
        $override->execute([
            $userId,
            $permissionKey,
        ]);
        $effect = $override->fetchColumn();

        if ($effect === 'deny') {
            return false;
        }

        if ($effect === 'allow') {
            return true;
        }

        $rolePermission = $this->pdo->prepare(
            'SELECT 1
             FROM user_roles ur
             JOIN role_permissions rp ON rp.role_id = ur.role_id
             JOIN permissions p ON p.id = rp.permission_id
             WHERE ur.user_id = ?
               AND p.permission_key = ?
             LIMIT 1'
        );
        $rolePermission->execute([
            $userId,
            $permissionKey,
        ]);

        return (bool) $rolePermission->fetchColumn();
    }

    /**
     * Resolve many permissions using two bounded queries while preserving
     * per-user allow/deny overrides over role grants.
     *
     * @param list<string> $permissionKeys
     * @return array<string,bool>
     */
    public function mapForUser(int $userId, array $permissionKeys): array
    {
        $keys = array_values(array_unique(array_filter(
            array_map('trim', $permissionKeys),
            static fn(string $key): bool => $key !== ''
        )));
        if ($keys === []) {
            return [];
        }

        $result = array_fill_keys($keys, false);
        $placeholders = implode(',', array_fill(0, count($keys), '?'));

        $roles = $this->pdo->prepare(
            'SELECT DISTINCT p.permission_key
             FROM user_roles ur
             JOIN role_permissions rp ON rp.role_id = ur.role_id
             JOIN permissions p ON p.id = rp.permission_id
             WHERE ur.user_id = ?
               AND p.permission_key IN (' . $placeholders . ')'
        );
        $roles->execute([$userId, ...$keys]);
        foreach ($roles->fetchAll(\PDO::FETCH_COLUMN) as $permissionKey) {
            if (is_string($permissionKey) && array_key_exists($permissionKey, $result)) {
                $result[$permissionKey] = true;
            }
        }

        $overrides = $this->pdo->prepare(
            'SELECT p.permission_key, up.effect
             FROM user_permissions up
             JOIN permissions p ON p.id = up.permission_id
             WHERE up.user_id = ?
               AND p.permission_key IN (' . $placeholders . ')'
        );
        $overrides->execute([$userId, ...$keys]);
        foreach ($overrides->fetchAll() as $row) {
            if (!is_array($row)) {
                continue;
            }
            $permissionKey = (string) ($row['permission_key'] ?? '');
            if (array_key_exists($permissionKey, $result)) {
                $result[$permissionKey] = (string) ($row['effect'] ?? '') === 'allow';
            }
        }

        return $result;
    }

    public function setUserOverride(
        int $userId,
        string $permissionKey,
        ?string $effect
    ): void {
        $permissionId = $this->permissionId(
            $permissionKey
        );

        if ($effect === null || $effect === '') {
            $statement = $this->pdo->prepare(
                'DELETE FROM user_permissions
                 WHERE user_id = ? AND permission_id = ?'
            );
            $statement->execute([
                $userId,
                $permissionId,
            ]);

            return;
        }

        if (!in_array($effect, ['allow', 'deny'], true)) {
            throw new \InvalidArgumentException(
                'Permission effect must be allow, deny or empty.'
            );
        }

        $statement = $this->pdo->prepare(
            'INSERT INTO user_permissions (
                user_id,
                permission_id,
                effect
             ) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE
                effect = VALUES(effect),
                updated_at = UTC_TIMESTAMP()'
        );
        $statement->execute([
            $userId,
            $permissionId,
            $effect,
        ]);
    }

    public function assignRole(
        int $userId,
        string $roleKey
    ): void {
        $roleId = $this->roleId($roleKey);

        $statement = $this->pdo->prepare(
            'INSERT IGNORE INTO user_roles (
                user_id,
                role_id
             ) VALUES (?, ?)'
        );
        $statement->execute([
            $userId,
            $roleId,
        ]);
    }

    public function removeRole(
        int $userId,
        string $roleKey
    ): void {
        $roleId = $this->roleId($roleKey);

        $statement = $this->pdo->prepare(
            'DELETE FROM user_roles
             WHERE user_id = ? AND role_id = ?'
        );
        $statement->execute([
            $userId,
            $roleId,
        ]);
    }

    /**
     * @return list<array<string,mixed>>
     */
    public function rolesForUser(int $userId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT r.role_key, r.name
             FROM user_roles ur
             JOIN roles r ON r.id = ur.role_id
             WHERE ur.user_id = ?
             ORDER BY r.name'
        );
        $statement->execute([$userId]);

        return array_values(
            array_filter(
                $statement->fetchAll(),
                'is_array'
            )
        );
    }

    /** @return list<array{permission_key:string,effect:string,updated_at:string}> */
    public function overridesForUser(int $userId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT p.permission_key, up.effect, up.updated_at
             FROM user_permissions up
             JOIN permissions p ON p.id = up.permission_id
             WHERE up.user_id = ?
             ORDER BY p.permission_key'
        );
        $statement->execute([$userId]);

        return array_values(array_filter($statement->fetchAll(), 'is_array'));
    }

    /**
     * @return list<array<string,mixed>>
     */
    public function allRoles(): array
    {
        return array_values(
            array_filter(
                $this->pdo->query(
                    'SELECT role_key, name
                     FROM roles
                     ORDER BY name'
                )->fetchAll(),
                'is_array'
            )
        );
    }

    /**
     * @return list<array<string,mixed>>
     */
    public function allPermissions(): array
    {
        $catalog = PermissionCatalog::all();
        $rows = $this->pdo->query(
            'SELECT permission_key, description FROM permissions ORDER BY permission_key'
        )->fetchAll();
        $available = [];
        foreach ($rows as $row) {
            if (!is_array($row)) continue;
            $key = (string) ($row['permission_key'] ?? '');
            if (array_key_exists($key, $catalog)) {
                $available[$key] = ['permission_key' => $key, 'description' => $catalog[$key]];
            }
        }
        return array_values($available);
    }

    private function roleId(string $roleKey): int
    {
        $statement = $this->pdo->prepare(
            'SELECT id FROM roles WHERE role_key = ? LIMIT 1'
        );
        $statement->execute([$roleKey]);
        $id = $statement->fetchColumn();

        if ($id === false) {
            throw new \InvalidArgumentException(
                'Unknown role.'
            );
        }

        return (int) $id;
    }

    private function permissionId(
        string $permissionKey
    ): int {
        if (!array_key_exists($permissionKey, PermissionCatalog::all())) {
            throw new \InvalidArgumentException('Bu sürümde bulunmayan bir izin seçildi.');
        }
        $statement = $this->pdo->prepare(
            'SELECT id
             FROM permissions
             WHERE permission_key = ?
             LIMIT 1'
        );
        $statement->execute([$permissionKey]);
        $id = $statement->fetchColumn();

        if ($id === false) {
            throw new \InvalidArgumentException(
                'Unknown permission.'
            );
        }

        return (int) $id;
    }
}
