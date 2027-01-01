<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Admin;

/**
 * Resolves the highest active rank banner label for the admin sidebar profile card.
 */
final class AdminRankResolver
{
    /** @return array{label:string,kind:string} */
    public static function forUser(\PDO $pdo, ?int $userId, ?array $user = null): array
    {
        if ($userId !== null && $userId > 0 && ($user === null || !array_key_exists('role_names', $user))) {
            try {
                $rq = $pdo->prepare(
                    'SELECT GROUP_CONCAT(r.name ORDER BY r.id SEPARATOR \'||\')
                     FROM user_roles ur
                     JOIN roles r ON r.id = ur.role_id
                     WHERE ur.user_id = ?'
                );
                $rq->execute([$userId]);
                $roleNamesRaw = $rq->fetchColumn();
                if (is_string($roleNamesRaw) && $roleNamesRaw !== '') {
                    $user = array_merge($user ?? [], ['role_names' => $roleNamesRaw]);
                }
            } catch (\Throwable) {
            }
        }

        $roleNamesRaw = is_array($user) ? (string) ($user['role_names'] ?? '') : '';
        $roles = array_values(array_filter(array_map('trim', explode('||', $roleNamesRaw)), static fn(string $v): bool => $v !== ''));
        if ($roles !== []) {
            return ['label' => self::pickHighestRole($roles), 'kind' => 'role'];
        }

        return ['label' => 'Yönetici', 'kind' => 'role'];
    }

    /** @param list<string> $roles */
    private static function pickHighestRole(array $roles): string
    {
        $priority = ['kurucu', 'founder', 'owner', 'super admin', 'administrator', 'admin', 'yönetici', 'yonetici', 'moderatör', 'moderator', 'destek', 'support', 'staff', 'yetkili', 'vip'];
        foreach ($priority as $needle) {
            foreach ($roles as $role) {
                if (str_contains(mb_strtolower($role, 'UTF-8'), $needle)) {
                    return $role;
                }
            }
        }
        return $roles[0];
    }
}
