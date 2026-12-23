<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services;

use Warext\MinecraftWeb\Repositories\UserRepository;

final class UserAdministrationService
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly PermissionService $permissions,
        private readonly BanService $bans,
        private readonly AuditService $audit
    ) {
    }

    public function setRole(
        int $actorUserId,
        int $targetUserId,
        string $roleKey,
        bool $assign,
        string $ipAddress,
        string $userAgent
    ): void {
                $target = $this->users->findById($targetUserId);
        if ($target === null) {
            throw new \InvalidArgumentException('User not found.');
        }

        if (
            !$assign
            && $actorUserId === $targetUserId
            && $roleKey === 'administrator'
        ) {
            throw new \InvalidArgumentException(
                'You cannot remove your own administrator role.'
            );
        }

        if (
            !$assign
            && $roleKey === 'administrator'
            && (string) ($target['status'] ?? '') === 'active'
            && $this->isActiveAdministrator($targetUserId)
            && $this->users->countActiveAdministrators() <= 1
        ) {
            throw new \InvalidArgumentException(
                'Son aktif yöneticinin yönetici rolü kaldırılamaz. Önce başka bir etkin yönetici ata.'
            );
        }

        if ($assign) {            $this->permissions->assignRole(
                $targetUserId,
                $roleKey
            );
        } else {
            $this->permissions->removeRole(
                $targetUserId,
                $roleKey
            );
        }

        $this->audit->record(
            $actorUserId,
            $assign ? 'users.role_assign' : 'users.role_remove',
            'user',
            (string) $targetUserId,
            $ipAddress,
            $userAgent,
            null,
            ['role' => $roleKey]
        );
    }

    /** @param array<string,mixed> $values */
    public function updateAccount(
        int $actorUserId,
        int $targetUserId,
        array $values,
        string $ipAddress,
        string $userAgent
    ): void {
        $before = $this->users->findById($targetUserId);
        if ($before === null) {
            throw new \InvalidArgumentException('Kullanıcı bulunamadı.');
        }

        $username = trim((string) ($values['username'] ?? ''));
        $email = mb_strtolower(trim((string) ($values['email'] ?? '')));
        $status = trim((string) ($values['status'] ?? ''));
        $displayName = $username;
        // Account usernames are the Minecraft identities throughout this product.
        $minecraftUsername = $username;
        $emailVerified = !empty($values['email_verified']);
        $profilePublic = !empty($values['profile_public']);

        if (preg_match('/^[A-Za-z0-9_]{3,16}$/', $username) !== 1) {
            throw new \InvalidArgumentException('Kullanıcı adı 3–16 karakter olmalı; harf, sayı ve alt çizgi kullan.');
        }
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || mb_strlen($email) > 190) {
            throw new \InvalidArgumentException('Geçerli bir e-posta adresi gir.');
        }
        if (!in_array($status, ['active', 'pending_verification', 'suspended', 'disabled'], true)) {
            throw new \InvalidArgumentException('Geçersiz hesap durumu.');
        }
        if ($actorUserId === $targetUserId && $status !== 'active') {
            throw new \InvalidArgumentException('Kendi yönetici hesabını devre dışı bırakamazsın.');
        }
        if (mb_strlen($displayName) > 80) {
            throw new \InvalidArgumentException('Görünen ad en fazla 80 karakter olabilir.');
        }

        foreach ([$username, $email] as $identity) {
            $existing = $this->users->findByIdentity($identity);
            if ($existing !== null && (int) ($existing['id'] ?? 0) !== $targetUserId) {
                throw new \InvalidArgumentException('Bu kullanıcı adı veya e-posta başka bir hesapta kullanılıyor.');
            }
        }

        if (
            $status !== 'active'
            && (string) ($before['status'] ?? '') === 'active'
            && $this->isActiveAdministrator($targetUserId)
            && $this->users->countActiveAdministrators() <= 1
        ) {
            throw new \InvalidArgumentException(
                'Son aktif yönetici hesabı devre dışı bırakılamaz. Önce başka bir etkin yönetici ata.'
            );
        }

        $this->users->updateAdminAccount(
            $targetUserId,
            $username,
            $email,
            $status,
            $emailVerified,
            $displayName !== '' ? $displayName : null,
            $minecraftUsername !== '' ? $minecraftUsername : null,
            $profilePublic
        );
        $this->audit->record(
            $actorUserId,
            'users.account_update',
            'user',
            (string) $targetUserId,
            $ipAddress,
            $userAgent,
            ['username' => $before['username'] ?? null, 'email' => $before['email'] ?? null, 'status' => $before['status'] ?? null],
            ['username' => $username, 'email' => $email, 'status' => $status, 'email_verified' => $emailVerified]
        );
    }

    public function resetPassword(
        int $actorUserId,
        int $targetUserId,
        string $password,
        string $ipAddress,
        string $userAgent
    ): void {
        if ($this->users->findById($targetUserId) === null) {
            throw new \InvalidArgumentException('Kullanıcı bulunamadı.');
        }
        if (strlen($password) < 12 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
            throw new \InvalidArgumentException('Şifre en az 12 karakter olmalı ve harf ile rakam içermeli.');
        }

        $this->users->updateAdminPassword($targetUserId, password_hash($password, PASSWORD_DEFAULT));
        $this->audit->record(
            $actorUserId,
            'users.password_reset',
            'user',
            (string) $targetUserId,
            $ipAddress,
            $userAgent,
            null,
            ['sessions_revoked' => true]
        );
    }

    public function setPermissionOverride(
        int $actorUserId,
        int $targetUserId,
        string $permissionKey,
        ?string $effect,
        string $ipAddress,
        string $userAgent
    ): void {
        if ($this->users->findById($targetUserId) === null) {
            throw new \InvalidArgumentException('User not found.');
        }

        $this->permissions->setUserOverride(
            $targetUserId,
            $permissionKey,
            $effect
        );

        $this->audit->record(
            $actorUserId,
            'users.permission_override',
            'user',
            (string) $targetUserId,
            $ipAddress,
            $userAgent,
            null,
            [
                'permission' => $permissionKey,
                'effect' => $effect,
            ]
        );
    }

    public function ban(
        int $actorUserId,
        int $targetUserId,
        string $reason,
        ?int $hours,
        string $ipAddress,
        string $userAgent
    ): void {
        if ($actorUserId === $targetUserId) {
            throw new \InvalidArgumentException(
                'You cannot ban your own account.'
            );
        }

        $target = $this->users->findById($targetUserId);
        if ($target === null) {
            throw new \InvalidArgumentException('User not found.');
        }
        if (
            (string) ($target['status'] ?? '') === 'active'
            && $this->isActiveAdministrator($targetUserId)
            && $this->users->countActiveAdministrators() <= 1
        ) {
            throw new \InvalidArgumentException(
                'Son etkin yönetici banlanamaz. Önce başka bir etkin yönetici ata.'
            );
        }

        $banId = $this->bans->ban(
            $targetUserId,
            $actorUserId,
            $reason,
            $hours
        );

        $this->audit->record(
            $actorUserId,
            'users.ban',
            'user',
            (string) $targetUserId,
            $ipAddress,
            $userAgent,
            null,
            [
                'ban_id' => $banId,
                'hours' => $hours,
                'reason' => $reason,
            ]
        );
    }

    public function unban(
        int $actorUserId,
        int $targetUserId,
        string $reason,
        string $ipAddress,
        string $userAgent
    ): void {
        $this->bans->revoke(
            $targetUserId,
            $actorUserId,
            $reason
        );

        $this->audit->record(
            $actorUserId,
            'users.unban',
            'user',
            (string) $targetUserId,
            $ipAddress,
            $userAgent,
            null,
            ['reason' => $reason]
        );
    }

    private function isActiveAdministrator(int $userId): bool
    {
        $user = $this->users->findById($userId);
        if ($user === null || (string) ($user['status'] ?? '') !== 'active') {
            return false;
        }

        foreach ($this->permissions->rolesForUser($userId) as $role) {
            if ((string) ($role['role_key'] ?? '') === 'administrator') {
                return true;
            }
        }

        return false;
    }}

