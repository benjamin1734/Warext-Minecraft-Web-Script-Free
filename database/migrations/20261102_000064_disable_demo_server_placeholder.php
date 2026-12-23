<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20261102_000064_disable_demo_server_placeholder';
    }

    public function up(PDO $pdo): void
    {
        $server = $pdo->prepare(
            "UPDATE minecraft_servers
             SET enabled = 0,
                 is_public = 0,
                 health_status = 'unknown',
                 online_players = NULL,
                 max_players = NULL,
                 last_checked_at = NULL,
                 last_latency_ms = NULL,
                 last_error = NULL
             WHERE public_id = ? AND host = ?"
        );
        $server->execute(['dm-server-000000000000000', 'play.warext.test']);

        $pdo->exec(
            "UPDATE minecraft_server_groups g
             SET enabled = 0
             WHERE g.group_key = 'demo-network'
               AND NOT EXISTS (
                   SELECT 1 FROM minecraft_servers s
                   WHERE s.group_id = g.id AND s.enabled = 1 AND s.is_public = 1
               )"
        );
    }
};
