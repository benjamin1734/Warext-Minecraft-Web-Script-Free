<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Repositories;

final class GithubAccountRepository
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    /** @return array{provider_subject:string,email:string,display_name:string,linked_at:string}|null */
    public function forUser(int $userId): ?array
    {
        $statement = $this->pdo->prepare(
            "SELECT provider_subject, email, display_name, linked_at
             FROM user_social_accounts WHERE user_id = ? AND provider_key = 'github' LIMIT 1"
        );
        $statement->execute([$userId]);
        $row = $statement->fetch(\PDO::FETCH_ASSOC);
        return is_array($row) ? $row : null;
    }

    public function findUserIdBySubject(string $subject): ?int
    {
        $statement = $this->pdo->prepare(
            "SELECT user_id FROM user_social_accounts WHERE provider_key = 'github' AND provider_subject = ? LIMIT 1"
        );
        $statement->execute([$subject]);
        $value = $statement->fetchColumn();
        return $value === false ? null : (int) $value;
    }

    public function link(int $userId, string $subject, string $email, string $displayName): void
    {
        if ($userId < 1 || trim($subject) === '' || strlen($subject) > 255 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new \InvalidArgumentException('GitHub hesap bilgisi geçersiz.');
        }
        $owner = $this->findUserIdBySubject($subject);
        if ($owner !== null && $owner !== $userId) {
            throw new \RuntimeException('Bu GitHub hesabı başka bir Warext hesabına bağlı.');
        }
        $existing = $this->forUser($userId);
        if ($existing !== null && !hash_equals((string) $existing['provider_subject'], $subject)) {
            throw new \RuntimeException('Önce bağlı GitHub hesabının bağlantısını kaldır.');
        }
        $statement = $this->pdo->prepare(
            "INSERT INTO user_social_accounts (user_id, provider_key, provider_subject, email, display_name)
             VALUES (?, 'github', ?, ?, ?)
             ON DUPLICATE KEY UPDATE email = VALUES(email), display_name = VALUES(display_name), updated_at = UTC_TIMESTAMP()"
        );
        $statement->execute([$userId, $subject, mb_strtolower(trim($email)), mb_substr(trim($displayName), 0, 100)]);
    }

    public function unlink(int $userId): void
    {
        $statement = $this->pdo->prepare("DELETE FROM user_social_accounts WHERE user_id = ? AND provider_key = 'github'");
        $statement->execute([$userId]);
    }
}
