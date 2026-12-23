<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Repositories;

use InvalidArgumentException;

final class DirectMessageRepository
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    /** @return list<array<string,mixed>> */
    public function conversationsForUser(int $userId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT t.public_id, t.updated_at,
                    u.username AS partner_username,
                    COALESCE(NULLIF(p.display_name, \'\'), u.username) AS partner_name,
                    p.avatar_url AS partner_avatar, p.minecraft_username AS partner_minecraft_username,
                    lm.body AS last_message_body,
                    lm.sender_user_id AS last_message_sender_id,
                    lm.created_at AS last_message_at,
                    (SELECT COUNT(*)
                     FROM private_messages unread
                     WHERE unread.thread_id = t.id
                       AND unread.sender_user_id <> :unread_user
                       AND unread.id > COALESCE(r.last_read_message_id, 0)) AS unread_count
             FROM private_message_threads t
             JOIN users u ON u.id = CASE WHEN t.participant_low_id = :current_user
                                        THEN t.participant_high_id ELSE t.participant_low_id END
             LEFT JOIN user_profiles p ON p.user_id = u.id
             LEFT JOIN private_message_reads r ON r.thread_id = t.id AND r.user_id = :read_user
             LEFT JOIN private_messages lm ON lm.id = (
                 SELECT latest.id FROM private_messages latest
                 WHERE latest.thread_id = t.id ORDER BY latest.id DESC LIMIT 1
             )
             WHERE (t.participant_low_id = :low_user OR t.participant_high_id = :high_user)
               AND r.archived_at IS NULL
             ORDER BY COALESCE(lm.created_at, t.updated_at) DESC, t.id DESC
             LIMIT 100'
        );
        $statement->execute([
            'unread_user' => $userId,
            'current_user' => $userId,
            'read_user' => $userId,
            'low_user' => $userId,
            'high_user' => $userId,
        ]);
        $rows = $statement->fetchAll(\PDO::FETCH_ASSOC);
        return array_values(array_filter($rows, 'is_array'));
    }

    /** @return array<string,mixed>|null */
    public function conversationForUser(string $publicId, int $userId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT t.id, t.public_id, t.updated_at,
                    u.id AS partner_id, u.username AS partner_username,
                    COALESCE(NULLIF(p.display_name, \'\'), u.username) AS partner_name,
                    p.avatar_url AS partner_avatar, p.minecraft_username AS partner_minecraft_username
             FROM private_message_threads t
             JOIN users u ON u.id = CASE WHEN t.participant_low_id = :current_user
                                        THEN t.participant_high_id ELSE t.participant_low_id END
             LEFT JOIN user_profiles p ON p.user_id = u.id
             WHERE t.public_id = :public_id
               AND (t.participant_low_id = :low_user OR t.participant_high_id = :high_user)
             LIMIT 1'
        );
        $statement->execute([
            'current_user' => $userId,
            'public_id' => $publicId,
            'low_user' => $userId,
            'high_user' => $userId,
        ]);
        $row = $statement->fetch(\PDO::FETCH_ASSOC);
        return is_array($row) ? $row : null;
    }

    /** @return list<array<string,mixed>> */
    public function messages(int $threadId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT pm.id, pm.sender_user_id, pm.body, pm.created_at,
                    u.username, COALESCE(NULLIF(p.display_name, \'\'), u.username) AS display_name,
                    p.avatar_url, p.minecraft_username
             FROM (
                 SELECT id, sender_user_id, body, created_at
                 FROM private_messages WHERE thread_id = ?
                 ORDER BY id DESC LIMIT 200
             ) pm
             JOIN users u ON u.id = pm.sender_user_id
             LEFT JOIN user_profiles p ON p.user_id = u.id
             ORDER BY pm.id ASC'
        );
        $statement->execute([$threadId]);
        $rows = $statement->fetchAll(\PDO::FETCH_ASSOC);
        return array_values(array_filter($rows, 'is_array'));
    }

    public function startConversation(int $senderId, string $recipientUsername, string $body): string
    {
        $recipientUsername = trim($recipientUsername);
        $body = $this->validateBody($body);
        if ($recipientUsername === '' || mb_strlen($recipientUsername) > 64) {
            throw new InvalidArgumentException('recipient_invalid');
        }

        $lookup = $this->pdo->prepare(
            "SELECT id FROM users WHERE LOWER(username) = LOWER(?) AND status = 'active' LIMIT 1"
        );
        $lookup->execute([$recipientUsername]);
        $recipientId = (int) $lookup->fetchColumn();
        if ($recipientId < 1) {
            throw new InvalidArgumentException('recipient_not_found');
        }
        if ($recipientId === $senderId) {
            throw new InvalidArgumentException('recipient_self');
        }

        $lowId = min($senderId, $recipientId);
        $highId = max($senderId, $recipientId);
        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare(
                'INSERT IGNORE INTO private_message_threads
                    (public_id, participant_low_id, participant_high_id)
                 VALUES (?, ?, ?)'
            )->execute([strtoupper(substr(bin2hex(random_bytes(16)), 0, 26)), $lowId, $highId]);
            $find = $this->pdo->prepare(
                'SELECT id, public_id FROM private_message_threads
                 WHERE participant_low_id = ? AND participant_high_id = ? LIMIT 1'
            );
            $find->execute([$lowId, $highId]);
            $thread = $find->fetch(\PDO::FETCH_ASSOC);
            if (!is_array($thread)) {
                throw new \RuntimeException('Direct message thread could not be created.');
            }
            $threadId = (int) $thread['id'];
            $this->ensureReadRows($threadId, $lowId, $highId);
            $this->insertMessage($threadId, $senderId, $body);
            $this->pdo->commit();
            return (string) $thread['public_id'];
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function sendToConversation(string $publicId, int $senderId, string $body): void
    {
        $body = $this->validateBody($body);
        $conversation = $this->conversationForUser($publicId, $senderId);
        if ($conversation === null) {
            throw new InvalidArgumentException('conversation_not_found');
        }

        $threadId = (int) $conversation['id'];
        $this->pdo->beginTransaction();
        try {
            $this->insertMessage($threadId, $senderId, $body);
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function markRead(int $threadId, int $userId): void
    {
        $this->pdo->prepare(
            'INSERT IGNORE INTO private_message_reads (thread_id, user_id)
             SELECT id, ? FROM private_message_threads
             WHERE id = ? AND (participant_low_id = ? OR participant_high_id = ?)'
        )->execute([$userId, $threadId, $userId, $userId]);
        $this->pdo->prepare(
            'UPDATE private_message_reads r
             SET r.last_read_message_id = (
                 SELECT MAX(pm.id) FROM private_messages pm WHERE pm.thread_id = r.thread_id
             ), r.archived_at = NULL, r.updated_at = UTC_TIMESTAMP()
             WHERE r.thread_id = ? AND r.user_id = ?'
        )->execute([$threadId, $userId]);
    }

    private function insertMessage(int $threadId, int $senderId, string $body): void
    {
        $rate = $this->pdo->prepare(
            'SELECT COUNT(*) FROM private_messages
             WHERE sender_user_id = ? AND created_at >= UTC_TIMESTAMP() - INTERVAL 1 MINUTE'
        );
        $rate->execute([$senderId]);
        if ((int) $rate->fetchColumn() >= 30) {
            throw new InvalidArgumentException('message_rate_limited');
        }

        $this->pdo->prepare(
            'INSERT INTO private_messages (thread_id, sender_user_id, body) VALUES (?, ?, ?)'
        )->execute([$threadId, $senderId, $body]);
        $messageId = (int) $this->pdo->lastInsertId();
        $this->pdo->prepare(
            'UPDATE private_message_threads SET updated_at = UTC_TIMESTAMP() WHERE id = ?'
        )->execute([$threadId]);
        $this->pdo->prepare(
            'UPDATE private_message_reads
             SET last_read_message_id = ?, archived_at = NULL, updated_at = UTC_TIMESTAMP()
             WHERE thread_id = ? AND user_id = ?'
        )->execute([$messageId, $threadId, $senderId]);
    }

    private function ensureReadRows(int $threadId, int $lowId, int $highId): void
    {
        $statement = $this->pdo->prepare(
            'INSERT IGNORE INTO private_message_reads (thread_id, user_id) VALUES (?, ?), (?, ?)'
        );
        $statement->execute([$threadId, $lowId, $threadId, $highId]);
    }

    private function validateBody(string $body): string
    {
        $body = trim(str_replace(["\r\n", "\r"], "\n", $body));
        if ($body === '') {
            throw new InvalidArgumentException('message_empty');
        }
        if (mb_strlen($body) > 3000) {
            throw new InvalidArgumentException('message_too_long');
        }
        return $body;
    }
}
