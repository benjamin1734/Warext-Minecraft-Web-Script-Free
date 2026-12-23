<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Api;

final class ApiRateLimiter
{
    public function __construct(
        private readonly \PDO $pdo,
        private readonly int $limit = 120,
        private readonly int $windowSeconds = 60
    ) {
        if ($this->limit < 1 || $this->windowSeconds < 1) {
            throw new \InvalidArgumentException('API rate limit configuration is invalid.');
        }
    }

    /** @return array{allowed:bool,limit:int,remaining:int,reset:int} */
    public function consume(int $tokenId): array
    {
        $now = time();

        $this->pdo->beginTransaction();
        try {
            $statement = $this->pdo->prepare(
                'SELECT window_started_at, request_count
                 FROM api_rate_limits
                 WHERE token_id = ?
                 LIMIT 1 FOR UPDATE'
            );
            $statement->execute([$tokenId]);
            $row = $statement->fetch();

            if (!is_array($row)) {
                $started = gmdate('Y-m-d H:i:s', $now);
                $this->pdo->prepare(
                    'INSERT INTO api_rate_limits
                        (token_id, window_started_at, request_count)
                     VALUES (?, ?, 1)'
                )->execute([$tokenId, $started]);

                $this->pdo->commit();

                return [
                    'allowed' => true,
                    'limit' => $this->limit,
                    'remaining' => max(0, $this->limit - 1),
                    'reset' => $now + $this->windowSeconds,
                ];
            }

            $startedAt = strtotime((string) $row['window_started_at'] . ' UTC');
            if ($startedAt === false) {
                $startedAt = $now;
            }

            if (($now - $startedAt) >= $this->windowSeconds) {
                $this->pdo->prepare(
                    'UPDATE api_rate_limits
                     SET window_started_at = UTC_TIMESTAMP(),
                         request_count = 1,
                         updated_at = UTC_TIMESTAMP()
                     WHERE token_id = ?'
                )->execute([$tokenId]);
                $this->pdo->commit();

                return [
                    'allowed' => true,
                    'limit' => $this->limit,
                    'remaining' => max(0, $this->limit - 1),
                    'reset' => $now + $this->windowSeconds,
                ];
            }

            $count = (int) $row['request_count'];
            $reset = $startedAt + $this->windowSeconds;

            if ($count >= $this->limit) {
                $this->pdo->commit();
                return [
                    'allowed' => false,
                    'limit' => $this->limit,
                    'remaining' => 0,
                    'reset' => $reset,
                ];
            }

            $count++;
            $this->pdo->prepare(
                'UPDATE api_rate_limits
                 SET request_count = ?, updated_at = UTC_TIMESTAMP()
                 WHERE token_id = ?'
            )->execute([$count, $tokenId]);
            $this->pdo->commit();

            return [
                'allowed' => true,
                'limit' => $this->limit,
                'remaining' => max(0, $this->limit - $count),
                'reset' => $reset,
            ];
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }
}
