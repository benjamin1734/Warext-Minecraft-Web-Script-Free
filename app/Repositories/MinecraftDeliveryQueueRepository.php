<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Repositories;

final class MinecraftDeliveryQueueRepository
{
    private const STALE_PROCESSING_MINUTES = 2;
    private const STALE_PROCESSING_ERROR = 'Çalışan, teslimatı doğrulamadan durdu; işlem sonucu belirsiz. Yeniden denemeden önce Minecraft sunucusunu kontrol edin.';

    public function __construct(private readonly \PDO $pdo)
    {
    }

    /** @param array<string,mixed> $payload */
    public function enqueue(
        int $serverId,
        string $commandText,
        string $idempotencyKey,
        array $payload,
        int $maxAttempts = 3
    ): int {
        $statement = $this->pdo->prepare(
            'INSERT INTO minecraft_delivery_jobs
                (public_id, server_id, command_text, idempotency_key, payload, max_attempts)
             VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)'
        );
        $statement->execute([
            strtoupper(substr(bin2hex(random_bytes(16)), 0, 26)),
            $serverId,
            $commandText,
            $idempotencyKey,
            json_encode($payload, JSON_THROW_ON_ERROR),
            max(1, min(10, $maxAttempts)),
        ]);

        $jobId = (int) $this->pdo->lastInsertId();
        $existing = $this->find($jobId);
        if ($existing === null) {
            throw new \RuntimeException('Minecraft delivery job could not be loaded after enqueue.');
        }

        try {
            $existingPayload = json_decode(
                (string) $existing['payload'],
                true,
                32,
                JSON_THROW_ON_ERROR
            );
        } catch (\JsonException $exception) {
            throw new \RuntimeException('Stored Minecraft delivery payload is invalid.', 0, $exception);
        }

        if (
            (int) $existing['server_id'] !== $serverId
            || !hash_equals((string) $existing['command_text'], $commandText)
            || !hash_equals($this->payloadFingerprint($existingPayload), $this->payloadFingerprint($payload))
        ) {
            throw new \InvalidArgumentException(
                'Minecraft delivery idempotency key was already used with a different request.'
            );
        }

        return $jobId;
    }

    /** @return array<string,mixed>|null */
    public function claimNext(): ?array
    {
        $this->pdo->beginTransaction();

        try {
            $staleJobs = $this->pdo->query(
                "SELECT id, attempts
                 FROM minecraft_delivery_jobs
                 WHERE status = 'processing'
                   AND locked_at IS NOT NULL
                   AND locked_at < UTC_TIMESTAMP() - INTERVAL " . self::STALE_PROCESSING_MINUTES . " MINUTE
                 ORDER BY locked_at ASC, id ASC
                 LIMIT 100
                 FOR UPDATE SKIP LOCKED"
            )->fetchAll(\PDO::FETCH_ASSOC);

            foreach ($staleJobs as $staleJob) {
                $staleJobId = (int) $staleJob['id'];
                $attemptNo = (int) $staleJob['attempts'] + 1;
                $this->insertAttempt(
                    $staleJobId,
                    $attemptNo,
                    hash('sha256', ''),
                    null,
                    false,
                    0,
                    self::STALE_PROCESSING_ERROR
                );

                $this->pdo->prepare(
                    "UPDATE minecraft_delivery_jobs
                     SET status = 'failed', attempts = ?, locked_at = NULL,
                         last_error = ?, updated_at = UTC_TIMESTAMP()
                     WHERE id = ? AND status = 'processing' AND locked_at IS NOT NULL
                       AND locked_at < UTC_TIMESTAMP() - INTERVAL " . self::STALE_PROCESSING_MINUTES . " MINUTE"
                )->execute([
                    $attemptNo,
                    self::STALE_PROCESSING_ERROR,
                    $staleJobId,
                ]);
            }

            $statement = $this->pdo->query(
                "SELECT *
                 FROM minecraft_delivery_jobs
                 WHERE status = 'queued'
                   AND available_at <= UTC_TIMESTAMP()
                   AND locked_at IS NULL
                 ORDER BY id ASC
                 LIMIT 1
                 FOR UPDATE SKIP LOCKED"
            );
            $job = $statement->fetch();

            if (!is_array($job)) {
                $this->pdo->commit();
                return null;
            }

            $this->pdo->prepare(
                "UPDATE minecraft_delivery_jobs
                 SET status = 'processing', locked_at = UTC_TIMESTAMP(), updated_at = UTC_TIMESTAMP()
                 WHERE id = ?"
            )->execute([(int) $job['id']]);

            $this->pdo->commit();
            $job['status'] = 'processing';

            return $job;
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function complete(
        int $jobId,
        int $attemptNo,
        string $commandHash,
        string $response,
        int $durationMs
    ): void {
        $this->pdo->beginTransaction();

        try {
            $this->insertAttempt(
                $jobId,
                $attemptNo,
                $commandHash,
                mb_substr($response, 0, 500),
                true,
                $durationMs,
                null
            );

            $this->pdo->prepare(
                "UPDATE minecraft_delivery_jobs
                 SET status = 'completed', attempts = ?, locked_at = NULL,
                     completed_at = UTC_TIMESTAMP(), last_error = NULL,
                     updated_at = UTC_TIMESTAMP()
                 WHERE id = ?"
            )->execute([$attemptNo, $jobId]);

            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function fail(
        int $jobId,
        int $attemptNo,
        int $maxAttempts,
        string $commandHash,
        ?string $response,
        int $durationMs,
        string $error
    ): void {
        $terminal = $attemptNo >= $maxAttempts;
        $delay = min(3600, 30 * (2 ** max(0, $attemptNo - 1)));

        $this->pdo->beginTransaction();

        try {
            $this->insertAttempt(
                $jobId,
                $attemptNo,
                $commandHash,
                $response !== null ? mb_substr($response, 0, 500) : null,
                false,
                $durationMs,
                mb_substr($error, 0, 500)
            );

            $statement = $this->pdo->prepare(
                "UPDATE minecraft_delivery_jobs
                 SET status = ?, attempts = ?, locked_at = NULL,
                     available_at = ?, last_error = ?, updated_at = UTC_TIMESTAMP()
                 WHERE id = ?"
            );
            $statement->execute([
                $terminal ? 'failed' : 'queued',
                $attemptNo,
                gmdate('Y-m-d H:i:s', time() + $delay),
                mb_substr($error, 0, 500),
                $jobId,
            ]);

            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    /** @return array<string,mixed>|null */
    public function find(int $jobId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM minecraft_delivery_jobs WHERE id = ? LIMIT 1'
        );
        $statement->execute([$jobId]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    public function retry(int $jobId): void
    {
        $statement = $this->pdo->prepare(
            "UPDATE minecraft_delivery_jobs
             SET status = 'queued',
                 available_at = UTC_TIMESTAMP(),
                 locked_at = NULL,
                 last_error = NULL,
                 max_attempts = GREATEST(max_attempts, attempts + 3),
                 updated_at = UTC_TIMESTAMP()
             WHERE id = ? AND status = 'failed'"
        );
        $statement->execute([$jobId]);

        if ($statement->rowCount() !== 1) {
            throw new \InvalidArgumentException(
                'Only failed Minecraft delivery jobs can be retried.'
            );
        }
    }

    public function cancel(int $jobId): void
    {
        $statement = $this->pdo->prepare(
            "UPDATE minecraft_delivery_jobs
             SET status = 'cancelled',
                 locked_at = NULL,
                 last_error = COALESCE(last_error, 'Cancelled by administrator.'),
                 updated_at = UTC_TIMESTAMP()
             WHERE id = ? AND status IN ('queued', 'failed')"
        );
        $statement->execute([$jobId]);

        if ($statement->rowCount() !== 1) {
            throw new \InvalidArgumentException(
                'Only queued or failed Minecraft delivery jobs can be cancelled.'
            );
        }
    }

    /** @return list<array<string,mixed>> */
    public function recent(int $limit = 50): array
    {
        $limit = max(1, min(100, $limit));
        $rows = $this->pdo->query(
            'SELECT j.*, s.name AS server_name
             FROM minecraft_delivery_jobs j
             JOIN minecraft_servers s ON s.id = j.server_id
             ORDER BY j.id DESC
             LIMIT ' . $limit
        )->fetchAll();

        return array_values(array_filter($rows, 'is_array'));
    }

    private function insertAttempt(
        int $jobId,
        int $attemptNo,
        string $commandHash,
        ?string $response,
        bool $success,
        int $durationMs,
        ?string $error
    ): void {
        $this->pdo->prepare(
            'INSERT INTO minecraft_delivery_attempts
                (job_id, attempt_no, command_hash, response_excerpt, success, duration_ms, error)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $jobId,
            $attemptNo,
            $commandHash,
            $response,
            $success ? 1 : 0,
            $durationMs,
            $error,
        ]);
    }

    private function payloadFingerprint(mixed $payload): string
    {
        if (!is_array($payload)) {
            throw new \InvalidArgumentException('Minecraft delivery payload must be an array.');
        }

        return hash('sha256', json_encode(
            $this->canonicalize($payload),
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION
        ));
    }

    private function canonicalize(array $value): array
    {
        if (!array_is_list($value)) {
            ksort($value, SORT_STRING);
        }

        foreach ($value as $key => $item) {
            if (is_array($item)) {
                $value[$key] = $this->canonicalize($item);
            }
        }

        return $value;
    }
}
