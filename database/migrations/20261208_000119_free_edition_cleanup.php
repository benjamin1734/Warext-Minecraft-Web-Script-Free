<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;
use Warext\MinecraftWeb\Database\SchemaInspector;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20261208_000119_free_edition_cleanup';
    }

    public function up(PDO $pdo): void
    {
        $this->migrateProductCommands($pdo);
        $this->migrateSnapshots($pdo, 'order_items');
        $this->migrateSnapshots($pdo, 'user_inventory_items');
        $this->migrateQueueCommands($pdo);
        $this->migrateHandoffCommands($pdo, 'order_delivery_handoffs', 'fk_order_delivery_handoff_template');
        $this->migrateHandoffCommands($pdo, 'inventory_claim_handoffs', 'fk_inventory_claim_handoff_template');

        SchemaInspector::ensureColumn(
            $pdo,
            'order_delivery_handoffs',
            'delivery_unit',
            'INT UNSIGNED NOT NULL DEFAULT 1 AFTER order_item_id'
        );

        $this->dropColumn($pdo, 'orders', 'fk_orders_coupon', 'coupon_id');
        $this->dropColumn($pdo, 'orders', null, 'coupon_code_snapshot');
        $this->dropColumn($pdo, 'orders', null, 'coupon_snapshot');
        $this->dropColumn($pdo, 'shopping_carts', null, 'coupon_code');

        if (SchemaInspector::hasTable($pdo, 'user_inventory_items')
            && SchemaInspector::hasColumn($pdo, 'user_inventory_items', 'source_type')) {
            if (SchemaInspector::hasTable($pdo, 'inventory_claims')) {
                $pdo->exec(
                    "DELETE c FROM inventory_claims c
                     INNER JOIN user_inventory_items i ON i.id = c.inventory_item_id
                     WHERE i.source_type IN ('gamification', 'reward', 'vote')"
                );
            }
            $pdo->exec(
                "DELETE FROM user_inventory_items
                 WHERE source_type IN ('gamification', 'reward', 'vote')"
            );
        }

        $this->removeFreeEditionMetadata($pdo);
        $this->dropPaidTables($pdo);
    }

    private function migrateProductCommands(PDO $pdo): void
    {
        if (!SchemaInspector::hasTable($pdo, 'store_product_commands')) {
            return;
        }

        SchemaInspector::ensureColumn(
            $pdo,
            'store_product_commands',
            'command_text',
            "VARCHAR(1000) NOT NULL DEFAULT '' AFTER product_id"
        );

        if (SchemaInspector::hasColumn($pdo, 'store_product_commands', 'command_template_id')
            && SchemaInspector::hasTable($pdo, 'minecraft_command_templates')) {
            $pdo->exec(
                'UPDATE store_product_commands pc
                 JOIN minecraft_command_templates t ON t.id = pc.command_template_id
                 SET pc.command_text = t.template_text,
                     pc.enabled = CASE WHEN pc.enabled = 1 AND t.enabled = 1 THEN 1 ELSE 0 END'
            );
            if (SchemaInspector::hasIndex($pdo, 'store_product_commands', 'uq_store_product_command')) {
                $pdo->exec('ALTER TABLE store_product_commands DROP INDEX uq_store_product_command');
            }
            $this->dropColumn($pdo, 'store_product_commands', 'fk_store_product_commands_template', 'command_template_id');
        }

        SchemaInspector::ensureIndex(
            $pdo,
            'store_product_commands',
            'idx_store_product_command_order',
            ['product_id', 'sort_order', 'id']
        );
    }

    private function migrateSnapshots(PDO $pdo, string $table): void
    {
        if (!SchemaInspector::hasTable($pdo, $table)
            || !SchemaInspector::hasColumn($pdo, $table, 'commands_snapshot')
            || !SchemaInspector::hasTable($pdo, 'minecraft_command_templates')) {
            return;
        }

        $rows = $pdo->query('SELECT id, commands_snapshot FROM ' . $table)->fetchAll(PDO::FETCH_ASSOC);
        $update = $pdo->prepare('UPDATE ' . $table . ' SET commands_snapshot = ? WHERE id = ?');
        foreach ($rows as $row) {
            try {
                $commands = json_decode((string) ($row['commands_snapshot'] ?? ''), true, 64, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                continue;
            }
            if (!is_array($commands)) {
                continue;
            }

            $converted = [];
            foreach ($commands as $command) {
                if (!is_array($command)) {
                    continue;
                }
                $text = is_string($command['command_text'] ?? null)
                    ? trim($command['command_text'])
                    : (is_string($command['template_text'] ?? null) ? trim($command['template_text']) : '');
                if ($text === '') {
                    continue;
                }
                $allowed = $command['allowed_placeholders'] ?? [];
                if (is_string($allowed)) {
                    try {
                        $allowed = json_decode($allowed, true, 16, JSON_THROW_ON_ERROR);
                    } catch (JsonException) {
                        $allowed = [];
                    }
                }
                if (!is_array($allowed)) {
                    $allowed = [];
                }
                preg_match_all('/\{([A-Za-z_][A-Za-z0-9_]*)\}/', $text, $matches);
                $used = array_values(array_unique($matches[1] ?? []));
                if (array_diff($used, ['username']) !== [] || array_diff($used, $allowed) !== []) {
                    continue;
                }
                $converted[] = [
                    'command_text' => $text,
                    'sort_order' => max(0, (int) ($command['sort_order'] ?? count($converted))),
                    'enabled' => (int) ($command['enabled'] ?? 1) === 1
                        && (int) ($command['template_enabled'] ?? 1) === 1,
                ];
            }

            $update->execute([
                json_encode($converted, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
                (int) $row['id'],
            ]);
        }
    }

    private function migrateQueueCommands(PDO $pdo): void
    {
        if (!SchemaInspector::hasTable($pdo, 'minecraft_delivery_jobs')) {
            return;
        }

        SchemaInspector::ensureColumn(
            $pdo,
            'minecraft_delivery_jobs',
            'command_text',
            "VARCHAR(1000) NOT NULL DEFAULT '' AFTER server_id"
        );

        if (!SchemaInspector::hasColumn($pdo, 'minecraft_delivery_jobs', 'template_id')
            || !SchemaInspector::hasTable($pdo, 'minecraft_command_templates')) {
            return;
        }

        $rows = $pdo->query(
            'SELECT j.id, j.status, j.payload, t.template_text, t.allowed_placeholders
             FROM minecraft_delivery_jobs j
             LEFT JOIN minecraft_command_templates t ON t.id = j.template_id'
        )->fetchAll(PDO::FETCH_ASSOC);
        $update = $pdo->prepare(
            'UPDATE minecraft_delivery_jobs SET command_text = ?, status = ?, last_error = ? WHERE id = ?'
        );
        foreach ($rows as $row) {
            $text = is_string($row['template_text'] ?? null) ? (string) $row['template_text'] : '';
            try {
                $payload = json_decode((string) ($row['payload'] ?? ''), true, 32, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                $payload = [];
            }
            $allowed = [];
            try {
                $allowed = json_decode((string) ($row['allowed_placeholders'] ?? ''), true, 16, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                $allowed = [];
            }
            if (!is_array($payload) || !is_array($allowed)) {
                $payload = [];
                $allowed = [];
            }

            preg_match_all('/\{([A-Za-z_][A-Za-z0-9_]*)\}/', $text, $matches);
            $used = array_values(array_unique($matches[1] ?? []));
            $username = $payload['username'] ?? null;
            $renderable = $text !== ''
                && strlen($text) <= 1000
                && preg_match('/[\x00-\x1F\x7F;]/', $text) !== 1
                && array_diff($used, ['username']) === []
                && array_diff($used, $allowed) === []
                && ($used === [] || (is_string($username) && preg_match('/^[A-Za-z0-9_]{3,16}$/', $username) === 1));
            if ($renderable && is_string($username)) {
                $text = str_replace('{username}', $username, $text);
            }

            $status = (string) ($row['status'] ?? 'failed');
            $error = null;
            if (!$renderable) {
                $text = '';
                if (in_array($status, ['queued', 'retrying', 'processing'], true)) {
                    $status = 'failed';
                    $error = 'Legacy command could not be safely migrated to the free delivery format.';
                }
            }
            $update->execute([$text, $status, $error, (int) $row['id']]);
        }

        $this->dropColumn($pdo, 'minecraft_delivery_jobs', 'fk_mc_jobs_template', 'template_id');
    }

    private function migrateHandoffCommands(PDO $pdo, string $table, string $foreignKey): void
    {
        if (!SchemaInspector::hasTable($pdo, $table)) {
            return;
        }
        SchemaInspector::ensureColumn($pdo, $table, 'command_text', "VARCHAR(1000) NOT NULL DEFAULT '' AFTER server_id");
        if (SchemaInspector::hasColumn($pdo, $table, 'template_id')
            && SchemaInspector::hasTable($pdo, 'minecraft_command_templates')) {
            $usernameJoin = $table === 'order_delivery_handoffs'
                ? 'INNER JOIN orders o ON o.id = h.order_id'
                : 'INNER JOIN inventory_claims c ON c.id = h.claim_id';
            $usernameColumn = $table === 'order_delivery_handoffs'
                ? 'o.minecraft_username_snapshot'
                : 'c.minecraft_username_snapshot';
            $rows = $pdo->query(
                'SELECT h.id, t.template_text, t.allowed_placeholders, ' . $usernameColumn . ' AS username
                 FROM ' . $table . ' h
                 ' . $usernameJoin . '
                 LEFT JOIN minecraft_command_templates t ON t.id = h.template_id'
            )->fetchAll(PDO::FETCH_ASSOC);
            $update = $pdo->prepare('UPDATE ' . $table . ' SET command_text = ? WHERE id = ?');
            foreach ($rows as $row) {
                $text = is_string($row['template_text'] ?? null) ? trim($row['template_text']) : '';
                $allowed = [];
                try {
                    $allowed = json_decode((string) ($row['allowed_placeholders'] ?? ''), true, 16, JSON_THROW_ON_ERROR);
                } catch (JsonException) {
                    $allowed = [];
                }
                if (!is_array($allowed)) {
                    $allowed = [];
                }
                preg_match_all('/\\{([A-Za-z_][A-Za-z0-9_]*)\\}/', $text, $matches);
                $used = array_values(array_unique($matches[1] ?? []));
                $username = $row['username'] ?? null;
                $safe = $text !== ''
                    && strlen($text) <= 1000
                    && preg_match('/[\\x00-\\x1F\\x7F;]/', $text) !== 1
                    && array_diff($used, ['username']) === []
                    && array_diff($used, $allowed) === []
                    && ($used === [] || (is_string($username) && preg_match('/^[A-Za-z0-9_]{3,16}$/', $username) === 1));
                if ($safe && is_string($username)) {
                    $text = str_replace('{username}', $username, $text);
                }
                $update->execute([$safe ? $text : '', (int) $row['id']]);
            }
            $this->dropColumn($pdo, $table, $foreignKey, 'template_id');
        }
    }

    private function dropColumn(PDO $pdo, string $table, ?string $foreignKey, string $column): void
    {
        if (!SchemaInspector::hasTable($pdo, $table)) {
            return;
        }
        if ($foreignKey !== null && SchemaInspector::hasConstraint($pdo, $table, $foreignKey)) {
            $pdo->exec('ALTER TABLE ' . $table . ' DROP FOREIGN KEY ' . $foreignKey);
        }
        if (SchemaInspector::hasColumn($pdo, $table, $column)) {
            $pdo->exec('ALTER TABLE ' . $table . ' DROP COLUMN ' . $column);
        }
    }

    private function removeFreeEditionMetadata(PDO $pdo): void
    {
        if (SchemaInspector::hasTable($pdo, 'settings')) {
            $pdo->exec(
                "DELETE FROM settings
                 WHERE setting_group IN ('forum', 'support', 'gamification', 'voting', 'vote', 'coupons', 'authme', 'luckperms')
                    OR setting_key LIKE 'forum.%' OR setting_key LIKE 'support.%'
                    OR setting_key LIKE 'gamification.%' OR setting_key LIKE 'vote.%'
                    OR setting_key LIKE 'authme.%' OR setting_key LIKE 'luckperms.%'"
            );
        }

        foreach (['theme_settings', 'theme_studio_settings'] as $table) {
            if (!SchemaInspector::hasTable($pdo, $table) || !SchemaInspector::hasColumn($pdo, $table, 'setting_key')) {
                continue;
            }
            $pdo->exec(
                "DELETE FROM {$table}
                 WHERE setting_key LIKE 'forum.%' OR setting_key LIKE 'support.%'
                    OR setting_key LIKE 'gamification.%' OR setting_key LIKE 'vote.%'
                    OR setting_key LIKE 'images.help_%' OR setting_key LIKE 'images.reward_%'
                    OR setting_key LIKE 'images.forum_%'
                    OR setting_key IN ('global_hero.slide_2_subtitle', 'global_hero.slide_2_cta_label', 'global_hero.slide_2_cta_url')"
            );
        }

        if (SchemaInspector::hasTable($pdo, 'modules')) {
            $pdo->exec(
                "DELETE FROM modules WHERE module_key IN
                 ('forum', 'support', 'gamification', 'applications_vote', 'vote', 'coupons',
                  'rewards', 'player_activity', 'minecraft_command_templates', 'authme', 'luckperms',
                  'wallet_transfers', 'gift_cards')"
            );
        }

        if (!SchemaInspector::hasTable($pdo, 'permissions')) {
            return;
        }
        $ids = $pdo->query(
            "SELECT id FROM permissions WHERE permission_key LIKE 'forum.%'
                OR permission_key LIKE 'support.%' OR permission_key LIKE 'gamification.%'
                OR permission_key LIKE 'vote.%' OR permission_key LIKE 'coupons.%'
                OR permission_key LIKE 'wallet.transfer%' OR permission_key LIKE 'wallet.gift%'
                OR permission_key LIKE 'minecraft.templates.%' OR permission_key LIKE 'minecraft.activity.%'
                OR permission_key LIKE 'authme.%' OR permission_key LIKE 'luckperms.%'"
        )->fetchAll(PDO::FETCH_COLUMN);
        if ($ids === []) {
            return;
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        foreach (['role_permissions', 'user_permissions'] as $table) {
            if (SchemaInspector::hasTable($pdo, $table)) {
                $statement = $pdo->prepare('DELETE FROM ' . $table . ' WHERE permission_id IN (' . $placeholders . ')');
                $statement->execute($ids);
            }
        }
        $statement = $pdo->prepare('DELETE FROM permissions WHERE id IN (' . $placeholders . ')');
        $statement->execute($ids);
    }

    private function dropPaidTables(PDO $pdo): void
    {
        $tables = [
            'community_suggestion_votes', 'community_suggestions',
            'forum_post_reactions', 'forum_reports', 'forum_topic_reads', 'forum_subscriptions',
            'forum_moderation_logs', 'forum_posts', 'forum_topics', 'forum_role_permissions',
            'forum_forums', 'forum_categories',
            'support_attachments', 'support_notifications', 'support_replies', 'support_tickets',
            'support_saved_replies', 'support_help_articles', 'support_categories',
            'gamification_daily_claims', 'gamification_reward_deliveries', 'chest_openings',
            'card_game_rounds', 'lottery_winners', 'lottery_entries', 'lottery_draws',
            'gamification_rewards', 'gamification_user_locks', 'chests', 'card_games', 'lotteries',
            'vote_events', 'vote_sites', 'minecraft_player_presence', 'minecraft_player_stats',
            'luckperms_role_mappings', 'store_coupons', 'coupon_redemptions',
            'wallet_transfers', 'wallet_gift_cards', 'wallet_gift_card_redemptions',
        ];

        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        try {
            foreach ($tables as $table) {
                if (SchemaInspector::hasTable($pdo, $table)) {
                    $pdo->exec('DROP TABLE ' . $table);
                }
            }
            if (SchemaInspector::hasTable($pdo, 'minecraft_command_templates')) {
                $pdo->exec('DROP TABLE minecraft_command_templates');
            }
        } finally {
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        }
    }
};
