<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20261102_000062_private_messages';
    }

    public function up(PDO $pdo): void
    {
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS private_message_threads (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                public_id CHAR(26) NOT NULL UNIQUE,
                participant_low_id BIGINT UNSIGNED NOT NULL,
                participant_high_id BIGINT UNSIGNED NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uq_private_message_pair (participant_low_id, participant_high_id),
                INDEX idx_private_message_low_updated (participant_low_id, updated_at),
                INDEX idx_private_message_high_updated (participant_high_id, updated_at),
                CONSTRAINT fk_private_message_low_user FOREIGN KEY (participant_low_id) REFERENCES users(id) ON DELETE CASCADE,
                CONSTRAINT fk_private_message_high_user FOREIGN KEY (participant_high_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS private_messages (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                thread_id BIGINT UNSIGNED NOT NULL,
                sender_user_id BIGINT UNSIGNED NOT NULL,
                body TEXT NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_private_messages_thread_id (thread_id, id),
                INDEX idx_private_messages_sender_created (sender_user_id, created_at),
                CONSTRAINT fk_private_messages_thread FOREIGN KEY (thread_id) REFERENCES private_message_threads(id) ON DELETE CASCADE,
                CONSTRAINT fk_private_messages_sender FOREIGN KEY (sender_user_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS private_message_reads (
                thread_id BIGINT UNSIGNED NOT NULL,
                user_id BIGINT UNSIGNED NOT NULL,
                last_read_message_id BIGINT UNSIGNED NULL,
                archived_at DATETIME NULL,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (thread_id, user_id),
                INDEX idx_private_message_reads_user_archive (user_id, archived_at),
                CONSTRAINT fk_private_message_reads_thread FOREIGN KEY (thread_id) REFERENCES private_message_threads(id) ON DELETE CASCADE,
                CONSTRAINT fk_private_message_reads_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                CONSTRAINT fk_private_message_reads_last FOREIGN KEY (last_read_message_id) REFERENCES private_messages(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }
};
