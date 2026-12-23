<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Repositories;

final class DiscordAccountRepository
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    /** @return array{discord_user_id:string,discord_username:string,linked_at:string}|null */
    public function forUser(int $userId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT discord_user_id, discord_username, linked_at
             FROM user_discord_accounts WHERE user_id = ? LIMIT 1'
        );
        $statement->execute([$userId]);
        $row = $statement->fetch(\PDO::FETCH_ASSOC);
        return is_array($row) ? $row : null;
    }

    public function ownerOf(string $discordUserId): ?int
    {
        $statement = $this->pdo->prepare(
            'SELECT user_id FROM user_discord_accounts WHERE discord_user_id = ? LIMIT 1'
        );
        $statement->execute([$discordUserId]);
        $value = $statement->fetchColumn();
        return $value === false ? null : (int) $value;
    }

    public function link(int $userId, string $discordUserId, string $discordUsername): void
    {
        $existing = $this->forUser($userId);
        if ($existing !== null && !hash_equals((string) $existing['discord_user_id'], $discordUserId)) {
            throw new \InvalidArgumentException('Önce mevcut Discord hesabının bağlantısını kaldır.');
        }
        if ($existing !== null) {
            $statement = $this->pdo->prepare(
                'UPDATE user_discord_accounts
                 SET discord_username = ?, updated_at = UTC_TIMESTAMP()
                 WHERE user_id = ?'
            );
            $statement->execute([$discordUsername, $userId]);
            return;
        }
        $owner = $this->ownerOf($discordUserId);
        if ($owner !== null && $owner !== $userId) {
            throw new \InvalidArgumentException('Bu Discord hesabı başka bir Warext hesabına bağlı.');
        }

        try {
            $statement = $this->pdo->prepare(
                'INSERT INTO user_discord_accounts (user_id, discord_user_id, discord_username)
                 VALUES (?, ?, ?)'
            );
            $statement->execute([$userId, $discordUserId, $discordUsername]);
        } catch (\PDOException $exception) {
            if ((string) $exception->getCode() === '23000') {
                throw new \InvalidArgumentException('Bu Discord hesabı başka bir Warext hesabına bağlı.', 0, $exception);
            }
            throw $exception;
        }
    }

    public function unlink(int $userId): void
    {
        $statement = $this->pdo->prepare('DELETE FROM user_discord_accounts WHERE user_id = ?');
        $statement->execute([$userId]);
    }
}
