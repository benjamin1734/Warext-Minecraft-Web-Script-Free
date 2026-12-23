<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Repositories;

final class SettingsRepository
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    public function get(
        string $group,
        string $key,
        ?string $default = null
    ): ?string {
        $statement = $this->pdo->prepare(
            'SELECT setting_value
             FROM settings
             WHERE setting_group = ? AND setting_key = ?
             LIMIT 1'
        );
        $statement->execute([$group, $key]);
        $value = $statement->fetchColumn();

        return is_string($value) ? $value : $default;
    }

    public function bool(
        string $group,
        string $key,
        bool $default = false
    ): bool {
        $value = $this->get($group, $key);

        if ($value === null) {
            return $default;
        }

        return filter_var(
            $value,
            FILTER_VALIDATE_BOOL,
            FILTER_NULL_ON_FAILURE
        ) ?? $default;
    }

    public function int(
        string $group,
        string $key,
        int $default
    ): int {
        $value = $this->get($group, $key);

        if ($value === null || !is_numeric($value)) {
            return $default;
        }

        return (int) $value;
    }
    public function set(string $group, string $key, ?string $value): void
    {
        if (
            preg_match('/^[a-z0-9_.-]{1,80}$/', $group) !== 1
            || preg_match('/^[a-z0-9_.-]{1,120}$/', $key) !== 1
        ) {
            throw new \InvalidArgumentException('Setting key is invalid.');
        }

        $statement = $this->pdo->prepare(
            'INSERT INTO settings (setting_group, setting_key, setting_value)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE
                setting_value = VALUES(setting_value),
                updated_at = UTC_TIMESTAMP()'
        );
        $statement->execute([$group, $key, $value]);
    }

    /** @return array<string,string> */
    public function group(string $group): array
    {
        $statement = $this->pdo->prepare(
            'SELECT setting_key, setting_value
             FROM settings
             WHERE setting_group = ?
             ORDER BY setting_key'
        );
        $statement->execute([$group]);
        $result = [];
        foreach ($statement->fetchAll() as $row) {
            if (is_array($row)) {
                $result[(string) $row['setting_key']] = (string) ($row['setting_value'] ?? '');
            }
        }

        return $result;
    }
}
