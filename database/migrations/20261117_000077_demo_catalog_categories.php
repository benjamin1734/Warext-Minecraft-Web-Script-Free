<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20261117_000077_demo_catalog_categories';
    }

    public function up(PDO $pdo): void
    {
        $demoSkus = [
            'WAREXT-DEMO-001',
            'WAREXT-DEMO-002',
            'WAREXT-DEMO-003',
            'WAREXT-DEMO-004',
            'WAREXT-DEMO-005',
            'WAREXT-DEMO-006',
        ];
        $placeholders = implode(',', array_fill(0, count($demoSkus), '?'));
        $demoCount = $pdo->prepare(
            'SELECT COUNT(*) FROM store_products WHERE sku IN (' . $placeholders . ')'
        );
        $demoCount->execute($demoSkus);
        if ((int) $demoCount->fetchColumn() !== count($demoSkus)) {
            return;
        }

        $defaults = [
            'rutbeler' => ['Rütbeler', 1],
            'kasalar' => ['Kasalar', 2],
            'anahtarlar' => ['Anahtarlar', 3],
            'coinler' => ['Coinler', 4],
        ];
        $find = $pdo->prepare(
            'SELECT name, sort_order FROM store_categories WHERE slug = ? LIMIT 1'
        );
        $isDefaultOrder = true;
        foreach ($defaults as $slug => [$name, $sortOrder]) {
            $find->execute([$slug]);
            $category = $find->fetch(PDO::FETCH_ASSOC);
            if (!is_array($category)
                || (string) $category['name'] !== $name
                || (int) $category['sort_order'] !== $sortOrder) {
                $isDefaultOrder = false;
                break;
            }
        }
        if ($isDefaultOrder) {
            $existingNewCategories = (int) $pdo->query(
                "SELECT COUNT(*) FROM store_categories WHERE slug IN ('kozmetik', 'diger')"
            )->fetchColumn();
            $isDefaultOrder = $existingNewCategories === 0;
        }

        $cosmeticOrder = 2;
        $otherOrder = 6;
        if (!$isDefaultOrder) {
            $maxOrder = (int) $pdo->query(
                'SELECT COALESCE(MAX(sort_order), 0) FROM store_categories'
            )->fetchColumn();
            $cosmeticOrder = $maxOrder + 1;
            $otherOrder = $maxOrder + 2;
        }

        $insert = $pdo->prepare(
            'INSERT INTO store_categories (name, slug, description, is_active, sort_order)
             VALUES (?, ?, ?, 1, ?)
             ON DUPLICATE KEY UPDATE slug = VALUES(slug)'
        );
        $insert->execute([
            'Kozmetik',
            'kozmetik',
            'Görünüm ve karakter kişiselleştirme ürünleri.',
            $cosmeticOrder,
        ]);
        $insert->execute([
            'Diğer',
            'diger',
            'Diğer sunucu içi ürün ve paketleri.',
            $otherOrder,
        ]);

        if ($isDefaultOrder) {
            $pdo->exec(
                "UPDATE store_categories
                 SET sort_order = CASE slug
                     WHEN 'rutbeler' THEN 1
                     WHEN 'kozmetik' THEN 2
                     WHEN 'kasalar' THEN 3
                     WHEN 'anahtarlar' THEN 4
                     WHEN 'coinler' THEN 5
                     WHEN 'diger' THEN 6
                 END
                 WHERE slug IN ('rutbeler', 'kozmetik', 'kasalar', 'anahtarlar', 'coinler', 'diger')"
            );
        }
    }
};
