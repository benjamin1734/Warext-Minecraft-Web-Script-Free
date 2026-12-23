<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20261101_000059_seeded_content_category_encoding_repair';
    }

    public function up(PDO $pdo): void
    {
        $expected = 'Doğrulanmış oyun mekanikleri ve keşif ipuçları; resmî kaynak bağlantılarıyla.';
        $variants = $this->encodingVariants($expected);
        $select = $pdo->prepare(
            'SELECT id, description FROM content_news_categories WHERE slug = ? LIMIT 1'
        );
        $select->execute(['minecraft-rehberi']);
        $category = $select->fetch(PDO::FETCH_ASSOC);
        if (!is_array($category)) {
            return;
        }

        $current = (string) $category['description'];
        if ($current !== $expected && in_array($current, $variants, true)) {
        $update = $pdo->prepare(
                'UPDATE content_news_categories SET description = ? WHERE id = ? AND description = ?'
            );
            $update->execute([$expected, (int) $category['id'], $current]);
        }
    }

    /** @return list<string> */
    private function encodingVariants(string $value): array
    {
        $variants = [$value];
        for ($pass = 0; $pass < 2; $pass++) {
            $last = $variants[array_key_last($variants)];
            $next = mb_convert_encoding($last, 'UTF-8', 'Windows-1252');
            if (!is_string($next) || !mb_check_encoding($next, 'UTF-8') || $next === $last) {
                break;
            }
            $variants[] = $next;
        }
        return $variants;
    }
};
