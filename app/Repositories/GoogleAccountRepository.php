<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Repositories;

final class GoogleAccountRepository
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    /** @return array{google_subject:string,email:string,linked_at:string}|null */
    public function forUser(int $userId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT google_subject, email, linked_at
             FROM user_google_accounts
             WHERE user_id = ?
             LIMIT 1'
        );
        $statement->execute([$userId]);
        $row = $statement->fetch();
        return is_array($row) ? $row : null;
    }

    public function findUserIdBySubject(string $subject): ?int
    {
        $statement = $this->pdo->prepare(
            'SELECT user_id FROM user_google_accounts WHERE google_subject = ? LIMIT 1'
        );
        $statement->execute([$subject]);
        $userId = $statement->fetchColumn();
        return $userId === false ? null : (int) $userId;
    }

    public function link(int $userId, string $subject, string $email): void
    {
        if ($userId < 1 || trim($subject) === '' || strlen($subject) > 255) {
            throw new \InvalidArgumentException('Google hesap bilgisi geçersiz.');
        }
        $bySubject = $this->findUserIdBySubject($subject);
        if ($bySubject !== null && $bySubject !== $userId) {
            throw new \RuntimeException('Bu Google hesabı başka bir Warext hesabına bağlı.');
        }
        $existing = $this->forUser($userId);
        if ($existing !== null && $existing['google_subject'] !== $subject) {
            throw new \RuntimeException('Önce bağlı Google hesabının bağlantısını kaldır.');
        }
        $statement = $this->pdo->prepare(
            'INSERT INTO user_google_accounts (user_id, google_subject, email)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE email = VALUES(email), updated_at = UTC_TIMESTAMP()'
        );
        $statement->execute([$userId, $subject, mb_strtolower(trim($email))]);
    }

    public function unlink(int $userId): void
    {
        $statement = $this->pdo->prepare('DELETE FROM user_google_accounts WHERE user_id = ?');
        $statement->execute([$userId]);
    }
}
