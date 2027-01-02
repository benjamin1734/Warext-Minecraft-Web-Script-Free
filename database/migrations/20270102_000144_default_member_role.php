<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20270102_000144_default_member_role';
    }

    public function up(PDO $pdo): void
    {
        $stmt = $pdo->prepare('SELECT id, name FROM roles WHERE role_key = ? LIMIT 1');
        $stmt->execute(['member']);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!is_array($existing)) {
            $pdo->prepare('INSERT INTO roles (role_key, name) VALUES (?, ?)')->execute(['member', 'Oyuncu']);
            $memberId = (int) $pdo->lastInsertId();
        } else {
            $memberId = (int) ($existing['id'] ?? 0);
            $name = trim((string) ($existing['name'] ?? ''));
            if ($memberId > 0 && ($name === '' || strcasecmp($name, 'Member') === 0)) {
                $pdo->prepare('UPDATE roles SET name = ? WHERE id = ?')->execute(['Oyuncu', $memberId]);
            }
        }

        if ($memberId > 0) {
            $usersWithoutRole = $pdo->query(
                'SELECT u.id
                 FROM users u
                 WHERE NOT EXISTS (
                     SELECT 1 FROM user_roles ur WHERE ur.user_id = u.id
                 )'
            );
            if ($usersWithoutRole !== false) {
                $attach = $pdo->prepare('INSERT INTO user_roles (user_id, role_id) VALUES (?, ?)');
                foreach ($usersWithoutRole->fetchAll(PDO::FETCH_COLUMN) as $uid) {
                    $attach->execute([(int) $uid, $memberId]);
                }
            }
        }
    }
};
