<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20261207_000114_moderna_theme_metadata';
    }

    public function up(PDO $pdo): void
    {
        $root = dirname(__DIR__, 2);
        $manifestPath = $root . '/themes/nameless-revamp/theme.json';
        if (!is_file($manifestPath)) { $manifestPath = $root . '/themes/default/theme.json'; }
        $manifestHash = is_file($manifestPath) ? hash_file('sha256', $manifestPath) : false;
        if (!is_string($manifestHash)) {
            throw new RuntimeException('Moderna theme manifest is missing or unreadable.');
        }

        $pdo->prepare(
            'UPDATE themes
             SET name = ?, description = ?, package_version = ?, package_path = ?, manifest_hash = ?
             WHERE theme_key = ? AND is_system = 1'
        )->execute([
            'Moderna',
            'Warext tema sistemi için hazırlanmış açık ve koyu mod destekli modern topluluk teması.',
            '1.0.39',
            'themes/nameless-revamp',
            $manifestHash,
            'nameless-revamp',
        ]);
    }
};
