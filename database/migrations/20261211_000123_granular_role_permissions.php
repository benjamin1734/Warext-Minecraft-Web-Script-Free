<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;
use Warext\MinecraftWeb\Services\PermissionCatalog;

return new class implements MigrationInterface {
    public function id(): string { return '20261211_000123_granular_role_permissions'; }

    public function up(PDO $pdo): void
    {
        $catalog = PermissionCatalog::all();
        $insert = $pdo->prepare('INSERT INTO permissions (permission_key, description) VALUES (?, ?) ON DUPLICATE KEY UPDATE description = VALUES(description)');
        foreach ($catalog as $key => $description) $insert->execute([$key, $description]);

        $groups = [
            'users.edit' => ['users.profile.', 'users.username.', 'users.email.', 'users.status.', 'users.password.', 'users.roles.', 'users.permissions.'],
            'users.ban' => ['users.bans.', 'users.ban', 'users.unban'],
            'system.manage' => ['roles.', 'permissions.catalog.', 'system.logs.', 'system.health.'],
            'store.catalog.manage' => ['store.categories.', 'store.products.', 'store.campaigns.'],
            'store.categories.manage' => ['store.categories.'],
            'store.products.manage' => ['store.products.'],
            'orders.manage' => ['orders.', 'store.coupons.'],
            'wallet.manage' => ['wallet.'],
            'wallet.gift_cards.manage' => ['gift_cards.'],
            'payments.manage' => ['payments.'],
            'delivery.manage' => ['delivery.'],
            'content.manage' => ['content.'],
            'minecraft.servers.manage' => ['minecraft.servers.', 'minecraft.groups.'],
            'minecraft.commands.manage' => ['minecraft.commands.', 'minecraft.queue.'],
            'settings.manage' => ['settings.', 'modules.toggle', 'homepage.manage'],
            'themes.manage' => ['themes.'],
            'updates.manage' => ['updates.'],
            'backups.manage' => ['backups.'],
            'integrations.manage' => ['integrations.', 'security.turnstile.'],
            'support.reply' => ['support.tickets.reply'],
            'support.manage' => ['support.'],
            'forum.moderate' => ['forum.'],
            'applications.manage' => ['applications.'],
            'vote.manage' => ['vote.'],
            'gamification.manage' => ['gamification.'],
        ];
        $legacyKeys = array_keys($groups);
        $legacyKeys = array_merge($legacyKeys, ['store.categories.manage']);
        $findOld = $pdo->prepare('SELECT id FROM permissions WHERE permission_key = ? LIMIT 1');
        $findNew = $pdo->prepare('SELECT id FROM permissions WHERE permission_key = ? LIMIT 1');
        $roleGrant = $pdo->prepare('INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES (?, ?)');
        $userGrant = $pdo->prepare("INSERT INTO user_permissions (user_id, permission_id, effect) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE effect = IF(effect = 'deny' OR VALUES(effect) = 'deny', 'deny', 'allow')");
        $deleteOld = $pdo->prepare('DELETE FROM permissions WHERE id = ?');

        foreach (array_unique($legacyKeys) as $legacyKey) {
            if (array_key_exists($legacyKey, $catalog)) continue;
            $findOld->execute([$legacyKey]);
            $oldId = $findOld->fetchColumn();
            if ($oldId === false) continue;
            $targets = [];
            foreach ($groups[$legacyKey] ?? [] as $target) {
                if (str_ends_with($target, '.') || $target === 'users.ban') {
                    foreach (array_keys($catalog) as $candidate) {
                        if (str_ends_with($target, '.') ? str_starts_with($candidate, $target) : $candidate === $target) $targets[] = $candidate;
                    }
                } elseif (array_key_exists($target, $catalog)) {
                    $targets[] = $target;
                }
            }
            $targets = array_values(array_unique($targets));
            foreach ($targets as $target) {
                $findNew->execute([$target]);
                $newId = $findNew->fetchColumn();
                if ($newId === false) continue;
                $roleRows = $pdo->prepare('SELECT role_id FROM role_permissions WHERE permission_id = ?');
                $roleRows->execute([(int) $oldId]);
                foreach ($roleRows->fetchAll(PDO::FETCH_COLUMN) as $roleId) $roleGrant->execute([(int) $roleId, (int) $newId]);

                $userRows = $pdo->prepare('SELECT user_id, effect FROM user_permissions WHERE permission_id = ?');
                $userRows->execute([(int) $oldId]);
                foreach ($userRows->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    $userGrant->execute([(int) $row['user_id'], (int) $newId, (string) $row['effect']]);
                }
            }
            $deleteOld->execute([(int) $oldId]);
        }

        $pdo->exec("INSERT IGNORE INTO role_permissions (role_id, permission_id)
            SELECT r.id, p.id FROM roles r CROSS JOIN permissions p WHERE r.role_key = 'administrator'");
    }
};

