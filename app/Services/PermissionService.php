<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services;

final class PermissionService
{
    private ?bool $granularPermissionsMigrationApplied = null;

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

        if (($permissionKey === 'admin.access'
                || array_key_exists($permissionKey, PermissionCatalog::all()))
            && $this->hasAdministratorRole($userId)) {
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

        if ((bool) $rolePermission->fetchColumn()) {
            return true;
        }

        // Older installs can enforce the new granular route policy before the
        // updater has had a chance to run the permission-catalog migration.
        // Keep the old grouped grants working only until migration 125 repairs
        // the catalog and Administrator role; explicit user overrides above
        // continue to take precedence.
        if (!array_key_exists($permissionKey, PermissionCatalog::all())
            || $this->granularPermissionsMigrationApplied()) {
            return false;
        }

        foreach ($this->legacyPermissionKeys($permissionKey) as $legacyKey) {
            $legacyOverride = $this->pdo->prepare(
                'SELECT up.effect
                 FROM user_permissions up
                 JOIN permissions p ON p.id = up.permission_id
                 WHERE up.user_id = ? AND p.permission_key = ?
                 LIMIT 1'
            );
            $legacyOverride->execute([$userId, $legacyKey]);
            $legacyEffect = $legacyOverride->fetchColumn();
            if ($legacyEffect === 'deny') {
                return false;
            }
            if ($legacyEffect === 'allow') {
                return true;
            }

            $legacyRolePermission = $this->pdo->prepare(
                'SELECT 1
                 FROM user_roles ur
                 JOIN role_permissions rp ON rp.role_id = ur.role_id
                 JOIN permissions p ON p.id = rp.permission_id
                 WHERE ur.user_id = ? AND p.permission_key = ?
                 LIMIT 1'
            );
            $legacyRolePermission->execute([$userId, $legacyKey]);
            if ((bool) $legacyRolePermission->fetchColumn()) {
                return true;
            }
        }

        return false;
    }

    private function granularPermissionsMigrationApplied(): bool
    {
        if ($this->granularPermissionsMigrationApplied !== null) {
            return $this->granularPermissionsMigrationApplied;
        }

        try {
            $statement = $this->pdo->prepare(
                'SELECT 1 FROM schema_migrations WHERE migration = ? LIMIT 1'
            );
            $statement->execute(['20261211_000125_administrator_role_repair']);
            $this->granularPermissionsMigrationApplied = (bool) $statement->fetchColumn();
        } catch (\PDOException) {
            // A pre-migration database has no schema_migrations table yet.
            $this->granularPermissionsMigrationApplied = false;
        }

        return $this->granularPermissionsMigrationApplied;
    }

    private function hasAdministratorRole(int $userId): bool
    {
        $statement = $this->pdo->prepare(
            "SELECT 1
             FROM user_roles ur
             JOIN roles r ON r.id = ur.role_id
             WHERE ur.user_id = ?
               AND (LOWER(r.role_key) IN ('administrator', 'admin')
                    OR LOWER(r.name) = 'administrator')
             LIMIT 1"
        );
        $statement->execute([$userId]);
        return (bool) $statement->fetchColumn();
    }

    /** @return list<string> */
    private function legacyPermissionKeys(string $permissionKey): array
    {
        $exact = [
            'admin.dashboard.view' => ['admin.access'],
            'roles.view' => ['system.manage'],
            'roles.create' => ['system.manage'],
            'roles.edit' => ['system.manage'],
            'roles.delete' => ['system.manage'],
            'roles.permissions.assign' => ['system.manage'],
            'roles.permissions.bulk_assign' => ['system.manage'],
            'roles.permissions.assign_privileged' => ['system.manage'],
        ];
        if (isset($exact[$permissionKey])) {
            return $exact[$permissionKey];
        }

        $prefixes = [
            'users.ban' => ['users.ban'],
            'users.unban' => ['users.ban'],
            'users.' => ['users.edit'],
            'permissions.catalog.' => ['system.manage'],
            'system.logs.' => ['system.manage'],
            'system.health.' => ['system.manage'],
            'store.categories.' => ['store.catalog.manage', 'store.categories.manage'],
            'store.products.' => ['store.catalog.manage', 'store.products.manage'],
            'store.campaigns.' => ['store.catalog.manage'],
            'store.coupons.' => ['orders.manage'],
            'orders.' => ['orders.manage'],
            'gift_cards.' => ['wallet.gift_cards.manage', 'wallet.manage'],
            'wallet.' => ['wallet.manage'],
            'payments.' => ['payments.manage'],
            'delivery.' => ['delivery.manage'],
            'content.' => ['content.manage'],
            'minecraft.groups.' => ['minecraft.servers.manage'],
            'minecraft.servers.' => ['minecraft.servers.manage'],
            'minecraft.commands.' => ['minecraft.commands.manage'],
            'minecraft.queue.' => ['minecraft.commands.manage'],
            'settings.' => ['settings.manage'],
            'modules.' => ['settings.manage'],
            'homepage.' => ['settings.manage'],
            'themes.' => ['themes.manage'],
            'updates.' => ['updates.manage'],
            'backups.' => ['backups.manage'],
            'integrations.' => ['integrations.manage'],
            'security.turnstile.' => ['integrations.manage'],
            'support.' => ['support.manage', 'support.reply'],
            'forum.' => ['forum.moderate'],
            'applications.' => ['applications.manage'],
            'vote.' => ['vote.manage'],
            'gamification.' => ['gamification.manage'],
        ];
        foreach ($prefixes as $prefix => $legacyKeys) {
            if (str_starts_with($permissionKey, $prefix)) {
                return $legacyKeys;
            }
        }

        return [];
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
        $overrideEffects = [];
        foreach ($overrides->fetchAll() as $row) {
            if (!is_array($row)) {
                continue;
            }
            $permissionKey = (string) ($row['permission_key'] ?? '');
            if (array_key_exists($permissionKey, $result)) {
                $effect = (string) ($row['effect'] ?? '');
                $overrideEffects[$permissionKey] = $effect;
                $result[$permissionKey] = $effect === 'allow';
            }
        }

        if ($this->hasAdministratorRole($userId)) {
            foreach ($result as $permissionKey => $_allowed) {
                if (array_key_exists($permissionKey, $overrideEffects)
                    && $overrideEffects[$permissionKey] === 'deny') {
                    $result[$permissionKey] = false;
                    continue;
                }
                $result[$permissionKey] = true;
            }
        }

        // Keep the sidebar consistent with can() on installations that have
        // not yet run the granular-permission repair migration. Older releases
        // stored grouped permissions only, so resolve those aliases in batches.
        if (!$this->granularPermissionsMigrationApplied()) {
            $legacyByPermission = [];
            $legacyKeys = [];
            foreach ($keys as $permissionKey) {
                if (!array_key_exists($permissionKey, PermissionCatalog::all())) {
                    continue;
                }
                $aliases = $this->legacyPermissionKeys($permissionKey);
                if ($aliases === []) {
                    continue;
                }
                $legacyByPermission[$permissionKey] = $aliases;
                array_push($legacyKeys, ...$aliases);
            }
            $legacyKeys = array_values(array_unique($legacyKeys));

            if ($legacyKeys !== []) {
                $legacyPlaceholders = implode(',', array_fill(0, count($legacyKeys), '?'));
                $legacyRoleRows = $this->pdo->prepare(
                    'SELECT DISTINCT p.permission_key
                     FROM user_roles ur
                     JOIN role_permissions rp ON rp.role_id = ur.role_id
                     JOIN permissions p ON p.id = rp.permission_id
                     WHERE ur.user_id = ?
                       AND p.permission_key IN (' . $legacyPlaceholders . ')'
                );
                $legacyRoleRows->execute([$userId, ...$legacyKeys]);
                $legacyRoleGrants = array_fill_keys(
                    array_map('strval', $legacyRoleRows->fetchAll(\PDO::FETCH_COLUMN)),
                    true
                );

                $legacyOverrideRows = $this->pdo->prepare(
                    'SELECT p.permission_key, up.effect
                     FROM user_permissions up
                     JOIN permissions p ON p.id = up.permission_id
                     WHERE up.user_id = ?
                       AND p.permission_key IN (' . $legacyPlaceholders . ')'
                );
                $legacyOverrideRows->execute([$userId, ...$legacyKeys]);
                $legacyOverrideEffects = [];
                foreach ($legacyOverrideRows->fetchAll() as $row) {
                    if (is_array($row)) {
                        $legacyOverrideEffects[(string) ($row['permission_key'] ?? '')] =
                            (string) ($row['effect'] ?? '');
                    }
                }

                foreach ($legacyByPermission as $permissionKey => $aliases) {
                    if ($result[$permissionKey] || array_key_exists($permissionKey, $overrideEffects)) {
                        continue;
                    }
                    foreach ($aliases as $alias) {
                        $legacyEffect = $legacyOverrideEffects[$alias] ?? null;
                        if ($legacyEffect === 'deny') {
                            $result[$permissionKey] = false;
                            break;
                        }
                        if ($legacyEffect === 'allow' || isset($legacyRoleGrants[$alias])) {
                            $result[$permissionKey] = true;
                            break;
                        }
                    }
                }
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
        $permissions = [];
        foreach ($catalog as $key => $description) {
            $permissions[] = ['permission_key' => $key, 'description' => $description];
        }
        return $permissions;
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
