<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Database;

final class SchemaInspector
{
    public static function hasTable(\PDO $pdo, string $table): bool
    {
        self::assertIdentifier($table);
        $statement = $pdo->prepare(
            'SELECT 1 FROM information_schema.tables
             WHERE table_schema = DATABASE() AND table_name = ? LIMIT 1'
        );
        $statement->execute([$table]);
        return (bool) $statement->fetchColumn();
    }

    public static function hasColumn(\PDO $pdo, string $table, string $column): bool
    {
        self::assertIdentifier($table);
        self::assertIdentifier($column);
        $statement = $pdo->prepare(
            'SELECT 1 FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ? LIMIT 1'
        );
        $statement->execute([$table, $column]);
        return (bool) $statement->fetchColumn();
    }

    public static function hasIndex(\PDO $pdo, string $table, string $index): bool
    {
        self::assertIdentifier($table);
        self::assertIdentifier($index);
        $statement = $pdo->prepare(
            'SELECT 1 FROM information_schema.statistics
             WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ? LIMIT 1'
        );
        $statement->execute([$table, $index]);
        return (bool) $statement->fetchColumn();
    }

    public static function hasConstraint(\PDO $pdo, string $table, string $constraint): bool
    {
        self::assertIdentifier($table);
        self::assertIdentifier($constraint);
        $statement = $pdo->prepare(
            'SELECT 1 FROM information_schema.table_constraints
             WHERE constraint_schema = DATABASE() AND table_name = ? AND constraint_name = ? LIMIT 1'
        );
        $statement->execute([$table, $constraint]);
        return (bool) $statement->fetchColumn();
    }

    public static function ensureColumn(
        \PDO $pdo,
        string $table,
        string $column,
        string $definition
    ): void {
        self::assertIdentifier($table);
        self::assertIdentifier($column);
        self::validateColumnDefinition($definition);
        if (!self::hasTable($pdo, $table)) {
            return;
        }
        if (self::hasColumn($pdo, $table, $column)) {
            return;
        }

        $pdo->exec('ALTER TABLE ' . self::quote($table) . ' ADD COLUMN ' . self::quote($column) . ' ' . $definition);
    }

    /** @param list<string> $columns */
    public static function ensureIndex(
        \PDO $pdo,
        string $table,
        string $index,
        array $columns,
        bool $unique = false
    ): void {
        self::assertIdentifier($table);
        self::assertIdentifier($index);
        if ($columns === []) {
            throw new \InvalidArgumentException('An index requires at least one column.');
        }
        foreach ($columns as $column) {
            self::assertIdentifier($column);
        }
        if (!self::hasTable($pdo, $table)) {
            return;
        }
        foreach ($columns as $column) {
            if (!self::hasColumn($pdo, $table, $column)) {
                return;
            }
        }
        $sameDefinition = $pdo->prepare(
            'SELECT index_name FROM information_schema.statistics
             WHERE table_schema = DATABASE() AND table_name = ?
             GROUP BY index_name
             HAVING GROUP_CONCAT(column_name ORDER BY seq_in_index SEPARATOR \',\') = ?
             LIMIT 1'
        );
        $sameDefinition->execute([$table, implode(',', $columns)]);
        if ($sameDefinition->fetchColumn()) {
            return;
        }
        if (self::hasIndex($pdo, $table, $index)) {
            return;
        }

        $kind = $unique ? 'ADD UNIQUE INDEX ' : 'ADD INDEX ';
        $pdo->exec(
            'ALTER TABLE ' . self::quote($table) . ' ' . $kind . self::quote($index)
            . ' (' . implode(', ', array_map(self::quote(...), $columns)) . ')'
        );
    }

    /** @param list<string> $columns
     *  @param list<string> $referencedColumns
     */
    public static function ensureForeignKey(
        \PDO $pdo,
        string $table,
        string $constraint,
        array $columns,
        string $referencedTable,
        array $referencedColumns,
        string $onDelete = 'RESTRICT'
    ): void {
        self::assertIdentifier($table);
        self::assertIdentifier($constraint);
        self::assertIdentifier($referencedTable);
        if ($columns === [] || count($columns) !== count($referencedColumns)) {
            throw new \InvalidArgumentException('Foreign key columns must be non-empty and have matching counts.');
        }
        foreach ([...$columns, ...$referencedColumns] as $column) {
            self::assertIdentifier($column);
        }
        $onDelete = strtoupper($onDelete);
        if (!in_array($onDelete, ['CASCADE', 'SET NULL', 'RESTRICT', 'NO ACTION'], true)) {
            throw new \InvalidArgumentException('Unsupported foreign key delete action.');
        }
        if (!self::hasTable($pdo, $table) || !self::hasTable($pdo, $referencedTable)
            || self::hasConstraint($pdo, $table, $constraint)) {
            return;
        }
        foreach ($columns as $column) {
            if (!self::hasColumn($pdo, $table, $column)) {
                return;
            }
        }
        foreach ($referencedColumns as $column) {
            if (!self::hasColumn($pdo, $referencedTable, $column)) {
                return;
            }
        }

        $local = implode(', ', array_map(self::quote(...), $columns));
        $remote = implode(', ', array_map(self::quote(...), $referencedColumns));
        $pdo->exec(
            'ALTER TABLE ' . self::quote($table) . ' ADD CONSTRAINT ' . self::quote($constraint)
            . ' FOREIGN KEY (' . $local . ') REFERENCES ' . self::quote($referencedTable)
            . ' (' . $remote . ') ON DELETE ' . $onDelete
        );
    }

    public static function ensureColumnType(
        \PDO $pdo,
        string $table,
        string $column,
        string $columnType,
        bool $nullable,
        string $definition
    ): void {
        self::assertIdentifier($table);
        self::assertIdentifier($column);
        self::validateColumnDefinition($definition);
        if (!self::hasTable($pdo, $table) || !self::hasColumn($pdo, $table, $column)) {
            return;
        }
        $statement = $pdo->prepare(
            'SELECT column_type AS column_type, is_nullable AS is_nullable FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ? LIMIT 1'
        );
        $statement->execute([$table, $column]);
        $current = $statement->fetch(\PDO::FETCH_ASSOC);
        if (!is_array($current)) {
            return;
        }
        if (strtolower((string) $current['column_type']) === strtolower($columnType)
            && strtoupper((string) $current['is_nullable']) === ($nullable ? 'YES' : 'NO')) {
            return;
        }

        $pdo->exec(
            'ALTER TABLE ' . self::quote($table) . ' MODIFY COLUMN ' . self::quote($column) . ' ' . $definition
        );
    }

    private static function quote(string $identifier): string
    {
        self::assertIdentifier($identifier);
        return '`' . $identifier . '`';
    }

    private static function validateColumnDefinition(string $definition): void
    {
        if ($definition === '' || preg_match('/[;#]|--|\/\*|\*\//', $definition) === 1) {
            throw new \InvalidArgumentException('Unsafe SQL column definition.');
        }
    }

    private static function assertIdentifier(string $identifier): void
    {
        if (preg_match('/^[A-Za-z0-9_]+$/', $identifier) !== 1) {
            throw new \InvalidArgumentException('Unsafe SQL identifier.');
        }
    }
}
