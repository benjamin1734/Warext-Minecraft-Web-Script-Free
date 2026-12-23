<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20260925_000007_wallet';
    }

    public function up(PDO $pdo): void
    {
        foreach ([
            "CREATE TABLE IF NOT EXISTS wallets (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id BIGINT UNSIGNED NOT NULL UNIQUE,
                currency CHAR(3) NOT NULL DEFAULT 'TRY',
                balance_minor BIGINT UNSIGNED NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                CONSTRAINT fk_wallets_user
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS wallet_transactions (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                public_id CHAR(26) NOT NULL UNIQUE,
                wallet_id BIGINT UNSIGNED NOT NULL,
                user_id BIGINT UNSIGNED NOT NULL,
                transaction_type VARCHAR(32) NOT NULL,
                amount_minor BIGINT NOT NULL,
                balance_before_minor BIGINT UNSIGNED NOT NULL,
                balance_after_minor BIGINT UNSIGNED NOT NULL,
                currency CHAR(3) NOT NULL,
                reference_type VARCHAR(64) NULL,
                reference_id VARCHAR(120) NULL,
                actor_user_id BIGINT UNSIGNED NULL,
                reason VARCHAR(500) NULL,
                idempotency_key VARCHAR(190) NOT NULL UNIQUE,
                metadata JSON NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_wallet_transactions_wallet (wallet_id, id),
                INDEX idx_wallet_transactions_user (user_id, id),
                INDEX idx_wallet_transactions_reference (reference_type, reference_id),
                INDEX idx_wallet_transactions_type (transaction_type, created_at),
                CONSTRAINT fk_wallet_transactions_wallet
                    FOREIGN KEY (wallet_id) REFERENCES wallets(id) ON DELETE RESTRICT,
                CONSTRAINT fk_wallet_transactions_user
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
                CONSTRAINT fk_wallet_transactions_actor
                    FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        ] as $sql) {
            $pdo->exec($sql);
        }

        $pdo->exec(
            "INSERT IGNORE INTO wallets (user_id, currency, balance_minor)
             SELECT id, 'TRY', 0 FROM users"
        );

        $permission = $pdo->prepare(
            'INSERT IGNORE INTO permissions (permission_key, description) VALUES (?, ?)'
        );
        $permission->execute([
            'wallet.manage',
            'View wallets and perform audited wallet adjustments and bonuses',
        ]);

        $pdo->exec(
            "INSERT IGNORE INTO role_permissions (role_id, permission_id)
             SELECT r.id, p.id
             FROM roles r
             CROSS JOIN permissions p
             WHERE r.role_key = 'administrator'
               AND p.permission_key = 'wallet.manage'"
        );
    }
};
