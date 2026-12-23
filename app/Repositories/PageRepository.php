<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Repositories;

final class PageRepository
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    /** @return array<string,mixed>|null */
    public function findPublishedBySlug(string $slug): ?array
    {
        $statement = $this->pdo->prepare(
            "SELECT id, slug, title, content, content_html, page_type, status,
                    meta_description, published_at, updated_at
             FROM pages
             WHERE slug = ? AND is_published = 1 AND status = 'published'
               AND (published_at IS NULL OR published_at <= UTC_TIMESTAMP())
             LIMIT 1"
        );
        $statement->execute([$slug]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    /** @return list<array<string,mixed>> */
    public function footerPages(): array
    {
        $rows = $this->pdo->query(
            "SELECT slug, title
             FROM pages
             WHERE is_published = 1 AND status = 'published' AND show_in_footer = 1
               AND (published_at IS NULL OR published_at <= UTC_TIMESTAMP())
             ORDER BY sort_order ASC, id ASC"
        )->fetchAll();

        return array_values(array_filter($rows, 'is_array'));
    }
}