<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services;

final class RoleManagementService
{
    public function __construct(
        private readonly \PDO $pdo,
        private readonly AuditService $audit
    ) {
    }

    /** @return list<array<string,mixed>> */
    public function all(): array
    {
        $rows = $this->pdo->query(
            'SELECT r.id, r.role_key, r.name,
                    (SELECT COUNT(*) FROM user_roles ur WHERE ur.role_id = r.id) AS user_count,
                    (SELECT COUNT(*) FROM role_permissions rp WHERE rp.role_id = r.id) AS permission_count
             FROM roles r
             ORDER BY CASE WHEN r.role_key = \'administrator\' THEN 0 ELSE 1 END, r.name'
        )->fetchAll();
        return array_values(array_filter($rows, 'is_array'));
    }

    /** @return list<string> */
    public function permissionsForRole(int $roleId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT p.permission_key
             FROM role_permissions rp
             JOIN permissions p ON p.id = rp.permission_id
             WHERE rp.role_id = ?
             ORDER BY p.permission_key'
        );
        $statement->execute([$roleId]);
        return array_values(array_filter($statement->fetchAll(\PDO::FETCH_COLUMN), 'is_string'));
    }

    /** @param list<string> $permissionKeys */
    public function save(
        int $actorId,
        ?int $roleId,
        string $roleKey,
        string $name,
        array $permissionKeys,
        string $ip,
        string $userAgent
    ): int {
        $roleKey = strtolower(trim($roleKey));
        $name = trim($name);
        if (preg_match('/^[a-z][a-z0-9_-]{1,79}$/', $roleKey) !== 1) {
            throw new \InvalidArgumentException('Rol anahtarı 2–80 karakter olmalı; küçük harf, sayı, tire ve alt çizgi kullan.');
        }
        if ($name === '' || mb_strlen($name) > 120) {
            throw new \InvalidArgumentException('Rol adı 1–120 karakter olmalıdır.');
        }

        $role = null;
        if ($roleId !== null) {
            $find = $this->pdo->prepare('SELECT id, role_key, name FROM roles WHERE id = ? LIMIT 1');
            $find->execute([$roleId]);
            $role = $find->fetch();
            if (!is_array($role)) {
                throw new \InvalidArgumentException('Düzenlenecek rol bulunamadı.');
            }
            $existingKey = (string) $role['role_key'];
            if ($existingKey === 'administrator') {
                throw new \InvalidArgumentException('Administrator rolünün adı ve izinleri korunur.');
            }
            if ($roleKey !== $existingKey) {
                throw new \InvalidArgumentException('Mevcut rol anahtarı değiştirilemez.');
            }
        } elseif (in_array($roleKey, ['administrator', 'member'], true)) {
            throw new \InvalidArgumentException('Bu rol anahtarı sistem tarafından ayrılmıştır.');
        }

        $permissionRows = $this->pdo->query('SELECT permission_key, id FROM permissions')->fetchAll(\PDO::FETCH_KEY_PAIR);
        $available = is_array($permissionRows) ? $permissionRows : [];
        $selected = array_values(array_unique(array_filter(
            array_map(static fn (mixed $key): string => is_string($key) ? trim($key) : '', $permissionKeys),
            static fn (string $key): bool => $key !== ''
        )));
        $catalog = PermissionCatalog::all();
        foreach ($selected as $key) {
            if (!array_key_exists($key, $catalog) || !array_key_exists($key, $available)) {
                throw new \InvalidArgumentException('Bilinmeyen izin seçildi: ' . $key);
            }
        }

        $this->pdo->beginTransaction();
        try {
            if ($roleId === null) {
                $insert = $this->pdo->prepare('INSERT INTO roles (role_key, name) VALUES (?, ?)');
                $insert->execute([$roleKey, $name]);
                $roleId = (int) $this->pdo->lastInsertId();
                $before = null;
                $action = 'roles.create';
            } else {
                $before = ['role_key' => (string) $role['role_key'], 'name' => (string) $role['name'], 'permissions' => $this->permissionsForRole($roleId)];
                $update = $this->pdo->prepare('UPDATE roles SET name = ? WHERE id = ?');
                $update->execute([$name, $roleId]);
                $this->pdo->prepare('DELETE FROM role_permissions WHERE role_id = ?')->execute([$roleId]);
                $action = 'roles.update';
            }

            $grant = $this->pdo->prepare('INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)');
            foreach ($selected as $key) {
                $grant->execute([$roleId, (int) $available[$key]]);
            }
            $this->audit->record($actorId, $action, 'role', (string) $roleId, $ip, $userAgent, $before, [
                'role_key' => $roleKey,
                'name' => $name,
                'permissions' => $selected,
            ]);
            $this->pdo->commit();
            return $roleId;
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($exception instanceof \PDOException && (string) $exception->getCode() === '23000') {
                throw new \InvalidArgumentException('Bu rol anahtarı zaten kullanılıyor.');
            }
            throw $exception;
        }
    }

    public function delete(int $actorId, int $roleId, string $ip, string $userAgent): void
    {
        $this->pdo->beginTransaction();
        try {
        $statement = $this->pdo->prepare('SELECT id, role_key, name FROM roles WHERE id = ? LIMIT 1 FOR UPDATE');
        $statement->execute([$roleId]);
        $role = $statement->fetch();
        if (!is_array($role)) {
            throw new \InvalidArgumentException('Silinecek rol bulunamadı.');
        }
        $key = (string) $role['role_key'];
        if (in_array($key, ['administrator', 'member'], true)) {
            throw new \InvalidArgumentException('Sistem rolleri silinemez.');
        }
        $count = $this->pdo->prepare('SELECT COUNT(*) FROM user_roles WHERE role_id = ?');
        $count->execute([$roleId]);
        if ((int) $count->fetchColumn() > 0) {
            throw new \InvalidArgumentException('Bu role atanmış kullanıcılar var. Önce kullanıcıların rolünü değiştir.');
        }

        $before = ['role_key' => $key, 'name' => (string) $role['name'], 'permissions' => $this->permissionsForRole($roleId)];
        $delete = $this->pdo->prepare('DELETE FROM roles WHERE id = ?');
        $delete->execute([$roleId]);
        $this->audit->record($actorId, 'roles.delete', 'role', (string) $roleId, $ip, $userAgent, $before, null);
        $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    /** @param list<int> $roleIds @param list<string> $permissionKeys */
    public function bulkUpdatePermissions(
        int $actorId,
        array $roleIds,
        array $permissionKeys,
        string $operation,
        string $ip,
        string $userAgent
    ): int {
        if (!in_array($operation, ['grant', 'revoke'], true)) {
            throw new \InvalidArgumentException('Toplu işlem türü geçersiz.');
        }
        $roleIds = array_values(array_unique(array_filter($roleIds, static fn(int $id): bool => $id > 0)));
        $permissionKeys = array_values(array_unique(array_filter(
            array_map(static fn(mixed $key): string => is_string($key) ? trim($key) : '', $permissionKeys),
            static fn(string $key): bool => $key !== ''
        )));
        if ($roleIds === [] || $permissionKeys === []) {
            throw new \InvalidArgumentException('En az bir rol ve bir izin seç.');
        }

        $permissionRows = $this->pdo->query('SELECT permission_key, id FROM permissions')->fetchAll(\PDO::FETCH_KEY_PAIR);
        $available = is_array($permissionRows) ? $permissionRows : [];
        $catalog = PermissionCatalog::all();
        foreach ($permissionKeys as $key) {
            if (!array_key_exists($key, $catalog) || !array_key_exists($key, $available)) {
                throw new \InvalidArgumentException('Bilinmeyen izin seçildi: ' . $key);
            }
        }

        $this->pdo->beginTransaction();
        try {
            $roleLookup = $this->pdo->prepare('SELECT id, role_key, name FROM roles WHERE id = ? FOR UPDATE');
            $grant = $this->pdo->prepare('INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES (?, ?)');
            $revoke = $this->pdo->prepare('DELETE FROM role_permissions WHERE role_id = ? AND permission_id = ?');
            $changed = 0;
            foreach ($roleIds as $roleId) {
                $roleLookup->execute([$roleId]);
                $role = $roleLookup->fetch();
                if (!is_array($role)) {
                    throw new \InvalidArgumentException('Seçilen rollerden biri bulunamadı.');
                }
                if (in_array((string) $role['role_key'], ['administrator', 'member'], true)) {
                    throw new \InvalidArgumentException('Administrator ve üye sistem rolleri toplu işlemde değiştirilemez.');
                }
                $before = $this->permissionsForRole($roleId);
                foreach ($permissionKeys as $key) {
                    if ($operation === 'grant') {
                        $grant->execute([$roleId, (int) $available[$key]]);
                    } else {
                        $revoke->execute([$roleId, (int) $available[$key]]);
                    }
                    $changed += $operation === 'grant' ? $grant->rowCount() : $revoke->rowCount();
                }
                $after = $this->permissionsForRole($roleId);
                $this->audit->record(
                    $actorId,
                    'roles.permissions.bulk_' . $operation,
                    'role',
                    (string) $roleId,
                    $ip,
                    $userAgent,
                    ['permissions' => $before],
                    ['permissions' => $after, 'selected_permissions' => $permissionKeys]
                );
            }
            $this->pdo->commit();
            return $changed;
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $exception;
        }
    }
}
