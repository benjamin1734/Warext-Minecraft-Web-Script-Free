<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Repositories;

final class UserRepository
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    /** @return array<string,mixed>|null */
    public function findById(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT u.*, p.display_name, p.bio, p.avatar_url,
                    p.banner_url, p.minecraft_username, p.profile_public,
                    (SELECT GROUP_CONCAT(r.name ORDER BY r.id SEPARATOR \'||\')
                     FROM user_roles ur
                     JOIN roles r ON r.id = ur.role_id
                     WHERE ur.user_id = u.id) AS role_names
             FROM users u
             LEFT JOIN user_profiles p ON p.user_id = u.id
             WHERE u.id = ?
             LIMIT 1'
        );
        $statement->execute([$id]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    /** @return array<string,mixed>|null */
    public function findByIdentity(string $identity): ?array
    {
        $normalized = mb_strtolower(trim($identity));

        $statement = $this->pdo->prepare(
            'SELECT *
             FROM users
             WHERE LOWER(username) = ? OR LOWER(email) = ?
             LIMIT 1'
        );
        $statement->execute([$normalized, $normalized]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    /** @return array<string,mixed>|null */
    public function findPublicProfileByUsername(string $username): ?array
    {
        $normalized = trim($username);
        if (preg_match('/^[A-Za-z0-9_]{3,32}$/', $normalized) !== 1) {
            return null;
        }

        $statement = $this->pdo->prepare(
            'SELECT u.id, u.username, u.status, u.created_at,
                    p.display_name, p.bio, p.avatar_url, p.banner_url, p.minecraft_username,
                    p.profile_public,
                    (SELECT GROUP_CONCAT(r.name ORDER BY r.id SEPARATOR \'||\')
                     FROM user_roles ur
                     JOIN roles r ON r.id = ur.role_id
                     WHERE ur.user_id = u.id) AS role_names
             FROM users u
             LEFT JOIN user_profiles p ON p.user_id = u.id
             WHERE LOWER(u.username) = ?
             LIMIT 1'
        );
        $statement->execute([mb_strtolower($normalized)]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    /** @return array{members:list<array<string,mixed>>,total:int} */
    public function publicMemberGroups(): array
    {
        $statement = $this->pdo->query(
            "SELECT r.role_key, r.name, COUNT(DISTINCT u.id) AS member_count
             FROM roles r
             JOIN user_roles ur ON ur.role_id = r.id
             JOIN users u ON u.id = ur.user_id AND u.status = 'active'
             LEFT JOIN user_profiles p ON p.user_id = u.id
             WHERE COALESCE(p.profile_public, 1) = 1
             GROUP BY r.id, r.role_key, r.name
             ORDER BY member_count DESC, r.name, r.id"
        );

        return $statement->fetchAll();
    }

    /** @return array{members:list<array<string,mixed>>,total:int} */
    public function publicMembers(string $query, int $limit, int $offset, string $roleKey = ''): array
    {
        $query = mb_substr(trim($query), 0, 80);
        $where = "u.status = 'active' AND COALESCE(p.profile_public, 1) = 1";
        $params = [];
        if ($roleKey !== '') {
            $where .= ' AND EXISTS (
                SELECT 1 FROM user_roles filter_ur
                JOIN roles filter_r ON filter_r.id = filter_ur.role_id
                WHERE filter_ur.user_id = u.id AND filter_r.role_key = ?
            )';
            $params[] = $roleKey;
        }
        if ($query !== '') {
            $where .= ' AND (u.username LIKE ? OR p.display_name LIKE ? OR p.minecraft_username LIKE ?)';
            $like = '%' . addcslashes($query, '%_\\\\') . '%';
            array_push($params, $like, $like, $like);
        }

        $count = $this->pdo->prepare(
            'SELECT COUNT(*) FROM users u
             LEFT JOIN user_profiles p ON p.user_id = u.id
             WHERE ' . $where
        );
        $count->execute($params);

        $statement = $this->pdo->prepare(
            'SELECT u.username, u.created_at,
                    p.display_name, p.avatar_url, p.minecraft_username,
                    (SELECT GROUP_CONCAT(r.name ORDER BY r.id SEPARATOR \'||\')
                     FROM user_roles ur
                     JOIN roles r ON r.id = ur.role_id
                     WHERE ur.user_id = u.id) AS role_names
             FROM users u
             LEFT JOIN user_profiles p ON p.user_id = u.id
             WHERE ' . $where . '
             ORDER BY u.created_at DESC, u.id DESC
             LIMIT ? OFFSET ?'
        );
        foreach ($params as $index => $value) {
            $statement->bindValue($index + 1, $value, \PDO::PARAM_STR);
        }
        $statement->bindValue(count($params) + 1, max(1, min(60, $limit)), \PDO::PARAM_INT);
        $statement->bindValue(count($params) + 2, max(0, $offset), \PDO::PARAM_INT);
        $statement->execute();

        return [
            'members' => $statement->fetchAll(),
            'total' => (int) $count->fetchColumn(),
        ];
    }

    /** @return array<string,mixed>|null */
    public function findByEmail(string $email): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT *
             FROM users
             WHERE LOWER(email) = ?
             LIMIT 1'
        );
        $statement->execute([mb_strtolower(trim($email))]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    public function create(
        string $username,
        string $email,
        string $passwordHash,
        string $status,
        bool $termsAccepted,
        ?string $minecraftUsername = null
    ): int {
        $publicId = strtoupper(
            substr(bin2hex(random_bytes(16)), 0, 26)
        );

        $statement = $this->pdo->prepare(
            'INSERT INTO users (
                public_id,
                username,
                email,
                password_hash,
                status,
                terms_accepted_at
             ) VALUES (?, ?, ?, ?, ?, ?)'
        );

        $statement->execute([
            $publicId,
            trim($username),
            mb_strtolower(trim($email)),
            $passwordHash,
            $status,
            $termsAccepted ? gmdate('Y-m-d H:i:s') : null,
        ]);

        $userId = (int) $this->pdo->lastInsertId();

        $this->pdo->prepare('INSERT INTO user_profiles (user_id, display_name, minecraft_username)
             VALUES (?, ?, ?)')->execute([$userId, $username, $minecraftUsername]);

        $this->pdo->prepare(
            "INSERT INTO wallets (user_id, currency, balance_minor)
             VALUES (?, 'TRY', 0)"
        )->execute([$userId]);

        $memberRoleId = (int) ($this->pdo->query("SELECT id FROM roles WHERE role_key = 'member' LIMIT 1")?->fetchColumn() ?: 0);
        if ($memberRoleId > 0) {
            $existsStmt = $this->pdo->prepare('SELECT 1 FROM user_roles WHERE user_id = ? AND role_id = ? LIMIT 1');
            $existsStmt->execute([$userId, $memberRoleId]);
            if (!$existsStmt->fetchColumn()) {
                $this->pdo->prepare('INSERT INTO user_roles (user_id, role_id) VALUES (?, ?)')->execute([$userId, $memberRoleId]);
            }
        }

        return $userId;
    }

    public function updatePassword(
        int $userId,
        string $passwordHash
    ): void {
        $statement = $this->pdo->prepare(
            'UPDATE users
             SET password_hash = ?, updated_at = UTC_TIMESTAMP()
             WHERE id = ?'
        );
        $statement->execute([$passwordHash, $userId]);
    }

    public function updateAdminAccount(
        int $userId,
        string $username,
        string $email,
        string $status,
        bool $emailVerified,
        ?string $displayName,
        ?string $minecraftUsername,
        bool $profilePublic
    ): void {
        $ownsTransaction = !$this->pdo->inTransaction();
        if ($ownsTransaction) {
            $this->pdo->beginTransaction();
        }
        try {
            $this->pdo->prepare(
                'UPDATE users
                 SET username = ?, email = ?, status = ?,
                     email_verified_at = ?, updated_at = UTC_TIMESTAMP()
                 WHERE id = ?'
            )->execute([
                $username,
                mb_strtolower($email),
                $status,
                $emailVerified ? gmdate('Y-m-d H:i:s') : null,
                $userId,
            ]);

            $this->pdo->prepare(
                'INSERT INTO user_profiles (user_id, display_name, minecraft_username, profile_public)
                 VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE
                    display_name = VALUES(display_name),
                    minecraft_username = VALUES(minecraft_username),
                    profile_public = VALUES(profile_public),
                    updated_at = UTC_TIMESTAMP()'
            )->execute([$userId, $displayName, $minecraftUsername, $profilePublic ? 1 : 0]);

            if ($status !== 'active') {
                $this->pdo->prepare(
                    'UPDATE user_sessions SET revoked_at = UTC_TIMESTAMP()
                     WHERE user_id = ? AND revoked_at IS NULL'
                )->execute([$userId]);
            }
            if ($ownsTransaction) {
                $this->pdo->commit();
            }
        } catch (\Throwable $exception) {
            if ($ownsTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function updateAdminPassword(int $userId, string $passwordHash): void
    {
        $ownsTransaction = !$this->pdo->inTransaction();
        if ($ownsTransaction) {
            $this->pdo->beginTransaction();
        }
        try {
            $this->updatePassword($userId, $passwordHash);
            $this->pdo->prepare(
                'UPDATE user_sessions SET revoked_at = UTC_TIMESTAMP()
                 WHERE user_id = ? AND revoked_at IS NULL'
            )->execute([$userId]);
            $this->pdo->prepare(
                'UPDATE password_resets SET used_at = UTC_TIMESTAMP()
                 WHERE user_id = ? AND used_at IS NULL'
            )->execute([$userId]);
            if ($ownsTransaction) {
                $this->pdo->commit();
            }
        } catch (\Throwable $exception) {
            if ($ownsTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function markEmailVerified(int $userId): void
    {
        $statement = $this->pdo->prepare(
            "UPDATE users
             SET email_verified_at = UTC_TIMESTAMP(),
                 status = CASE
                    WHEN status = 'pending_verification' THEN 'active'
                    ELSE status
                 END,
                 updated_at = UTC_TIMESTAMP()
             WHERE id = ?"
        );
        $statement->execute([$userId]);
    }

    public function updateProfile(
        int $userId,
        ?string $displayName,
        ?string $bio,
        ?string $minecraftUsername,
        bool $profilePublic
    ): void {
        $statement = $this->pdo->prepare(
            'INSERT INTO user_profiles (
                user_id,
                display_name,
                bio,
                minecraft_username,
                profile_public
             ) VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                display_name = VALUES(display_name),
                bio = VALUES(bio),
                minecraft_username = VALUES(minecraft_username),
                profile_public = VALUES(profile_public),
                updated_at = UTC_TIMESTAMP()'
        );

        $statement->execute([
            $userId,
            $displayName,
            $bio,
            $minecraftUsername,
            $profilePublic ? 1 : 0,
        ]);
    }

    /**
     * @return list<array<string,mixed>>
     */
    public function list(int $limit = 50): array
    {
        $limit = max(1, min(100, $limit));
        $statement = $this->pdo->query(
            'SELECT u.id, u.public_id, u.username, u.email, u.status,
                    u.email_verified_at, u.created_at, p.display_name
             FROM users u
             LEFT JOIN user_profiles p ON p.user_id = u.id
             ORDER BY u.id DESC
             LIMIT ' . $limit
        );

        $rows = $statement->fetchAll();

        return array_values(
            array_filter($rows, 'is_array')
        );
    }
    /**
     * @return list<array<string,mixed>>
     */
    public function searchAdmin(
        string $query = '',
        string $status = '',
        int $limit = 100,
        int $offset = 0
    ): array
    {
        $where = [];
        $params = [];
        $query = trim($query);
        $status = trim($status);

        if ($query !== '') {
            $where[] = '(u.username LIKE ? OR u.email LIKE ? OR p.display_name LIKE ? OR p.minecraft_username LIKE ?)';
            $like = '%' . $query . '%';
            array_push($params, $like, $like, $like, $like);
        }
        if ($status !== '') {
            $where[] = 'u.status = ?';
            $params[] = $status;
        }

        $limit = max(1, min(200, $limit));
        $offset = max(0, $offset);
        $statement = $this->pdo->prepare(
            'SELECT u.id, u.public_id, u.username, u.email, u.status,
                    u.email_verified_at, u.created_at, p.display_name,
                    p.avatar_url, p.minecraft_username,
                    (SELECT GROUP_CONCAT(r.name ORDER BY r.name SEPARATOR \'||\')
                     FROM user_roles ur JOIN roles r ON r.id = ur.role_id
                     WHERE ur.user_id = u.id) AS role_names
             FROM users u
             LEFT JOIN user_profiles p ON p.user_id = u.id'
            . ($where !== [] ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY u.id DESC LIMIT ' . $limit . ' OFFSET ' . $offset
        );
        $statement->execute($params);

        return array_values(array_filter($statement->fetchAll(), 'is_array'));
    }

    public function countAdmin(string $query = '', string $status = ''): int
    {
        $where = [];
        $params = [];
        $query = trim($query);
        $status = trim($status);

        if ($query !== '') {
            $where[] = '(u.username LIKE ? OR u.email LIKE ? OR p.display_name LIKE ? OR p.minecraft_username LIKE ?)';
            $like = '%' . $query . '%';
            array_push($params, $like, $like, $like, $like);
        }
        if ($status !== '') {
            $where[] = 'u.status = ?';
            $params[] = $status;
        }

        $statement = $this->pdo->prepare(
            'SELECT COUNT(*)
             FROM users u
             LEFT JOIN user_profiles p ON p.user_id = u.id'
            . ($where !== [] ? ' WHERE ' . implode(' AND ', $where) : '')
        );
        $statement->execute($params);

        return (int) $statement->fetchColumn();
    }

    public function countActiveAdministrators(): int
    {
        $statement = $this->pdo->prepare(
            'SELECT COUNT(DISTINCT u.id)
             FROM users u
             JOIN user_roles ur ON ur.user_id = u.id
             JOIN roles r ON r.id = ur.role_id
             WHERE r.role_key = ?
               AND u.status = ?
               AND NOT EXISTS (
                   SELECT 1
                   FROM bans b
                   WHERE b.user_id = u.id
                     AND b.revoked_at IS NULL
                     AND b.starts_at <= UTC_TIMESTAMP()
                     AND (b.expires_at IS NULL OR b.expires_at > UTC_TIMESTAMP())
               )'
        );
        $statement->execute(['administrator', 'active']);

        return (int) $statement->fetchColumn();
    }

}

