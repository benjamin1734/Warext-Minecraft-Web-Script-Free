<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Repositories;

final class StoreCampaignRepository
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    /** @return list<array<string,mixed>> */
    public function all(): array
    {
        $rows = $this->pdo->query(
            'SELECT c.*,
                    (SELECT COUNT(*) FROM store_campaign_products cp
                     WHERE cp.campaign_id = c.id) AS product_count
             FROM store_campaigns c
             ORDER BY c.priority DESC, c.id DESC'
        )->fetchAll();

        return array_values(array_filter($rows, 'is_array'));
    }

    /** @return array<string,mixed>|null */
    public function find(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM store_campaigns WHERE id = ? LIMIT 1'
        );
        $statement->execute([$id]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    /** @param array<string,mixed> $data */
    public function create(array $data): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO store_campaigns (
                campaign_key, name, discount_type, discount_value,
                starts_at, ends_at, enabled, priority
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $statement->execute([
            $data['campaign_key'],
            $data['name'],
            $data['discount_type'],
            $data['discount_value'],
            $data['starts_at'],
            $data['ends_at'],
            $data['enabled'] ? 1 : 0,
            $data['priority'],
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /** @param array<string,mixed> $data */
    public function update(int $id, array $data): void
    {
        $this->pdo->prepare(
            'UPDATE store_campaigns
             SET campaign_key = ?, name = ?, discount_type = ?,
                 discount_value = ?, starts_at = ?, ends_at = ?,
                 enabled = ?, priority = ?, updated_at = UTC_TIMESTAMP()
             WHERE id = ?'
        )->execute([
            $data['campaign_key'],
            $data['name'],
            $data['discount_type'],
            $data['discount_value'],
            $data['starts_at'],
            $data['ends_at'],
            $data['enabled'] ? 1 : 0,
            $data['priority'],
            $id,
        ]);
    }

    public function delete(int $id): void
    {
        $this->pdo->prepare('DELETE FROM store_campaigns WHERE id = ?')->execute([$id]);
    }

    /** @return list<int> */
    public function productIds(int $campaignId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT product_id FROM store_campaign_products
             WHERE campaign_id = ? ORDER BY product_id'
        );
        $statement->execute([$campaignId]);

        return array_map(
            'intval',
            $statement->fetchAll(\PDO::FETCH_COLUMN)
        );
    }

    /** @param list<int> $productIds */
    public function syncProducts(int $campaignId, array $productIds): void
    {
        $this->pdo->beginTransaction();

        try {
            $this->pdo->prepare(
                'DELETE FROM store_campaign_products WHERE campaign_id = ?'
            )->execute([$campaignId]);

            $insert = $this->pdo->prepare(
                'INSERT INTO store_campaign_products (campaign_id, product_id)
                 VALUES (?, ?)'
            );
            foreach (array_values(array_unique($productIds)) as $productId) {
                $insert->execute([$campaignId, $productId]);
            }

            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    /**
     * Fetch all currently active campaigns for a catalog in bounded SQL batches.
     * Keeps the same priority and tie-breaking order as activeForProduct().
     *
     * @param list<int> $productIds
     * @return array<int,list<array<string,mixed>>>
     */
    public function activeForProducts(array $productIds): array
    {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', $productIds),
            static fn(int $id): bool => $id > 0
        )));
        $result = [];

        foreach (array_chunk($ids, 500) as $batch) {
            $placeholders = implode(',', array_fill(0, count($batch), '?'));
            $statement = $this->pdo->prepare(
                "SELECT cp.product_id, c.*
                 FROM store_campaign_products cp
                 JOIN store_campaigns c ON c.id = cp.campaign_id
                 WHERE cp.product_id IN ($placeholders)
                   AND c.enabled = 1
                   AND (c.starts_at IS NULL OR c.starts_at <= UTC_TIMESTAMP())
                   AND (c.ends_at IS NULL OR c.ends_at >= UTC_TIMESTAMP())
                 ORDER BY c.priority DESC, c.id DESC"
            );
            $statement->execute($batch);
            foreach ($statement->fetchAll() as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $productId = (int) $row['product_id'];
                unset($row['product_id']);
                $result[$productId][] = $row;
            }
        }

        return $result;
    }

    /** @return list<array<string,mixed>> */
    public function activeForProduct(int $productId): array
    {
        $statement = $this->pdo->prepare(
            "SELECT c.*
             FROM store_campaigns c
             JOIN store_campaign_products cp ON cp.campaign_id = c.id
             WHERE cp.product_id = ?
               AND c.enabled = 1
               AND (c.starts_at IS NULL OR c.starts_at <= UTC_TIMESTAMP())
               AND (c.ends_at IS NULL OR c.ends_at >= UTC_TIMESTAMP())
             ORDER BY c.priority DESC, c.id DESC"
        );
        $statement->execute([$productId]);

        return array_values(array_filter($statement->fetchAll(), 'is_array'));
    }
}
