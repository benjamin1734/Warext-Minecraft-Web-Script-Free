<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Repositories;

final class ContentRepository
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    /** @return list<array<string,mixed>> */
    public function categories(bool $activeOnly = false): array
    {
        $sql = 'SELECT * FROM content_news_categories'
            . ($activeOnly ? ' WHERE is_active = 1' : '')
            . ' ORDER BY sort_order ASC, name ASC, id ASC';
        return $this->rows($sql);
    }

    /** @return array<string,mixed>|null */
    public function categoryById(int $id): ?array
    {
        $s = $this->pdo->prepare('SELECT * FROM content_news_categories WHERE id = ? LIMIT 1');
        $s->execute([$id]);
        return $this->row($s->fetch());
    }

    /** @return array<string,mixed>|null */
    public function categoryBySlug(string $slug): ?array
    {
        $s = $this->pdo->prepare('SELECT * FROM content_news_categories WHERE slug = ? LIMIT 1');
        $s->execute([$slug]);
        return $this->row($s->fetch());
    }

    /** @param array<string,mixed> $data */
    public function saveCategory(?int $id, array $data): int
    {
        if ($id === null) {
            $s = $this->pdo->prepare(
                'INSERT INTO content_news_categories (name, slug, description, sort_order, is_active)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $s->execute([$data['name'], $data['slug'], $data['description'], $data['sort_order'], $data['is_active'] ? 1 : 0]);
            return (int) $this->pdo->lastInsertId();
        }
        $s = $this->pdo->prepare(
            'UPDATE content_news_categories
             SET name = ?, slug = ?, description = ?, sort_order = ?, is_active = ?, updated_at = UTC_TIMESTAMP()
             WHERE id = ?'
        );
        $s->execute([$data['name'], $data['slug'], $data['description'], $data['sort_order'], $data['is_active'] ? 1 : 0, $id]);
        return $id;
    }

    /** @return list<array<string,mixed>> */
    public function publishedPosts(?string $categorySlug = null, int $limit = 30): array
    {
        $limit = max(1, min(100, $limit));
        $where = "p.status = 'published' AND p.published_at IS NOT NULL AND p.published_at <= UTC_TIMESTAMP()";
        $params = [];
        if ($categorySlug !== null) {
            $where .= ' AND c.slug = ? AND c.is_active = 1';
            $params[] = $categorySlug;
        }
        $s = $this->pdo->prepare(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug, u.username AS author_username,
                    (SELECT COUNT(*) FROM content_comments cc WHERE cc.post_id = p.id AND cc.status = \'visible\') AS comment_count,
                    (SELECT COUNT(*) FROM content_reactions cr WHERE cr.post_id = p.id) AS reaction_count
             FROM content_posts p
             LEFT JOIN content_news_categories c ON c.id = p.category_id
             LEFT JOIN users u ON u.id = p.author_user_id
             WHERE ' . $where . '
             ORDER BY p.published_at DESC, p.id DESC LIMIT ' . $limit
        );
        $s->execute($params);
        return array_values(array_filter($s->fetchAll(), 'is_array'));
    }

    /** @return array<string,mixed>|null */
    public function publishedPostBySlug(string $slug): ?array
    {
        $s = $this->pdo->prepare(
            "SELECT p.*, c.name AS category_name, c.slug AS category_slug, u.username AS author_username,
                    (SELECT COUNT(*) FROM content_comments cc WHERE cc.post_id = p.id AND cc.status = 'visible') AS comment_count,
                    (SELECT COUNT(*) FROM content_reactions cr WHERE cr.post_id = p.id) AS reaction_count
             FROM content_posts p
             LEFT JOIN content_news_categories c ON c.id = p.category_id
             LEFT JOIN users u ON u.id = p.author_user_id
             WHERE p.slug = ? AND p.status = 'published'
               AND p.published_at IS NOT NULL AND p.published_at <= UTC_TIMESTAMP()
             LIMIT 1"
        );
        $s->execute([$slug]);
        return $this->row($s->fetch());
    }

    /** @return array<string,mixed>|null */
    public function postById(int $id): ?array
    {
        $s = $this->pdo->prepare('SELECT * FROM content_posts WHERE id = ? LIMIT 1');
        $s->execute([$id]);
        return $this->row($s->fetch());
    }

    /** @return list<array<string,mixed>> */
    public function allPosts(): array
    {
        return $this->rows(
            'SELECT p.*, c.name AS category_name, u.username AS author_username
             FROM content_posts p
             LEFT JOIN content_news_categories c ON c.id = p.category_id
             LEFT JOIN users u ON u.id = p.author_user_id
             ORDER BY p.id DESC LIMIT 200'
        );
    }

    /** @param array<string,mixed> $data */
    public function savePost(?int $id, array $data): int
    {
        $params = [
            $data['category_id'], $data['author_user_id'], $data['slug'], $data['title'],
            $data['excerpt'], $data['cover_image_url'] ?? null, $data['body_html'], $data['status'],
            $data['allow_comments'] ? 1 : 0, $data['meta_description'],
            $data['published_at'], $data['scheduled_at'],
        ];
        if ($id === null) {
            $s = $this->pdo->prepare(
                'INSERT INTO content_posts
                    (category_id, author_user_id, slug, title, excerpt, cover_image_url, body_html, status,
                     allow_comments, meta_description, published_at, scheduled_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $s->execute($params);
            return (int) $this->pdo->lastInsertId();
        }
        $params[] = $id;
        $s = $this->pdo->prepare(
            'UPDATE content_posts SET category_id = ?, author_user_id = ?, slug = ?, title = ?,
             excerpt = ?, cover_image_url = ?, body_html = ?, status = ?, allow_comments = ?, meta_description = ?,
             published_at = ?, scheduled_at = ?, updated_at = UTC_TIMESTAMP() WHERE id = ?'
        );
        $s->execute($params);
        return $id;
    }

    /** @return list<array<string,mixed>> */
    public function tags(): array
    {
        return $this->rows('SELECT * FROM content_tags ORDER BY name ASC');
    }

    /** @return list<array<string,mixed>> */
    public function tagsForPost(int $postId): array
    {
        $s = $this->pdo->prepare(
            'SELECT t.* FROM content_tags t
             JOIN content_post_tags pt ON pt.tag_id = t.id
             WHERE pt.post_id = ? ORDER BY t.name ASC'
        );
        $s->execute([$postId]);
        return array_values(array_filter($s->fetchAll(), 'is_array'));
    }

    /** @param list<array{name:string,slug:string}> $tags */
    public function syncPostTags(int $postId, array $tags): void
    {
        $this->pdo->prepare('DELETE FROM content_post_tags WHERE post_id = ?')->execute([$postId]);
        $upsert = $this->pdo->prepare(
            'INSERT INTO content_tags (name, slug) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE name = VALUES(name), updated_at = UTC_TIMESTAMP()'
        );
        $find = $this->pdo->prepare('SELECT id FROM content_tags WHERE slug = ? LIMIT 1');
        $attach = $this->pdo->prepare('INSERT IGNORE INTO content_post_tags (post_id, tag_id) VALUES (?, ?)');
        foreach ($tags as $tag) {
            $upsert->execute([$tag['name'], $tag['slug']]);
            $find->execute([$tag['slug']]);
            $tagId = (int) $find->fetchColumn();
            if ($tagId > 0) {
                $attach->execute([$postId, $tagId]);
            }
        }
    }

    public function addComment(int $postId, int $userId, string $bodyHtml): int
    {
        $s = $this->pdo->prepare(
            "INSERT INTO content_comments (post_id, user_id, body_html, status) VALUES (?, ?, ?, 'visible')"
        );
        $s->execute([$postId, $userId, $bodyHtml]);
        return (int) $this->pdo->lastInsertId();
    }

    /** @return list<array<string,mixed>> */
    public function commentsForPost(int $postId): array
    {
        $s = $this->pdo->prepare(
            "SELECT c.*, u.username, up.display_name, up.avatar_url, up.minecraft_username FROM content_comments c
             JOIN users u ON u.id = c.user_id
             LEFT JOIN user_profiles up ON up.user_id = u.id
             WHERE c.post_id = ? AND c.status = 'visible' ORDER BY c.id ASC"
        );
        $s->execute([$postId]);
        return array_values(array_filter($s->fetchAll(), 'is_array'));
    }

    /** @return list<array<string,mixed>> */
    public function recentComments(): array
    {
        return $this->rows(
            'SELECT c.*, u.username, p.title AS post_title FROM content_comments c
             JOIN users u ON u.id = c.user_id JOIN content_posts p ON p.id = c.post_id
             ORDER BY c.id DESC LIMIT 100'
        );
    }

    public function setCommentStatus(int $id, string $status): void
    {
        $s = $this->pdo->prepare('UPDATE content_comments SET status = ?, updated_at = UTC_TIMESTAMP() WHERE id = ?');
        $s->execute([$status, $id]);
    }

    /** @return list<array<string,mixed>> */
    public function recentAnnouncementComments(): array
    {
        return $this->rows(
            'SELECT c.*, u.username, a.title AS post_title
             FROM content_announcement_comments c
             JOIN users u ON u.id = c.user_id
             JOIN content_announcements a ON a.id = c.announcement_id
             ORDER BY c.id DESC LIMIT 100'
        );
    }

    public function setAnnouncementCommentStatus(int $id, string $status): void
    {
        $s = $this->pdo->prepare(
            'UPDATE content_announcement_comments SET status = ?, updated_at = UTC_TIMESTAMP() WHERE id = ?'
        );
        $s->execute([$status, $id]);
    }

    public function setReaction(int $postId, int $userId, string $type): void
    {
        $s = $this->pdo->prepare(
            'INSERT INTO content_reactions (post_id, user_id, reaction_type) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE reaction_type = VALUES(reaction_type), updated_at = UTC_TIMESTAMP()'
        );
        $s->execute([$postId, $userId, $type]);
    }

    /** @return array<string,int> */
    public function reactionSummary(int $postId): array
    {
        $s = $this->pdo->prepare(
            'SELECT reaction_type, COUNT(*) AS total FROM content_reactions WHERE post_id = ? GROUP BY reaction_type'
        );
        $s->execute([$postId]);
        $result = [];
        foreach ($s->fetchAll() as $row) {
            if (is_array($row)) {
                $result[(string) $row['reaction_type']] = (int) $row['total'];
            }
        }
        return $result;
    }

    public function userReaction(int $postId, int $userId): ?string
    {
        $s = $this->pdo->prepare('SELECT reaction_type FROM content_reactions WHERE post_id = ? AND user_id = ? LIMIT 1');
        $s->execute([$postId, $userId]);
        $value = $s->fetchColumn();
        return is_string($value) ? $value : null;
    }

    /** @return list<array<string,mixed>> */
    public function pages(): array
    {
        return $this->rows('SELECT * FROM pages ORDER BY sort_order ASC, id ASC');
    }

    /** @return array<string,mixed>|null */
    public function pageById(int $id): ?array
    {
        $s = $this->pdo->prepare('SELECT * FROM pages WHERE id = ? LIMIT 1');
        $s->execute([$id]);
        return $this->row($s->fetch());
    }

    /** @param array<string,mixed> $data */
    public function savePage(?int $id, array $data): int
    {
        $params = [
            $data['slug'], $data['title'], $data['plain_content'], $data['body_html'], $data['page_type'],
            $data['status'], $data['author_user_id'], $data['meta_description'], $data['is_published'] ? 1 : 0,
            $data['published_at'], $data['scheduled_at'], $data['show_in_footer'] ? 1 : 0, $data['sort_order'],
        ];
        if ($id === null) {
            $s = $this->pdo->prepare(
                'INSERT INTO pages
                    (slug, title, content, content_html, page_type, status, author_user_id, meta_description,
                     is_published, published_at, scheduled_at, show_in_footer, sort_order)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $s->execute($params);
            return (int) $this->pdo->lastInsertId();
        }
        $params[] = $id;
        $s = $this->pdo->prepare(
            'UPDATE pages SET slug = ?, title = ?, content = ?, content_html = ?, page_type = ?, status = ?,
             author_user_id = ?, meta_description = ?, is_published = ?, published_at = ?, scheduled_at = ?,
             show_in_footer = ?, sort_order = ?, updated_at = UTC_TIMESTAMP() WHERE id = ?'
        );
        $s->execute($params);
        return $id;
    }

    /** @return list<array<string,mixed>> */
    public function announcements(bool $activeOnly = false): array
    {
        if (!$activeOnly) {
            return $this->rows('SELECT a.*, u.username AS author_username FROM content_announcements a LEFT JOIN users u ON u.id = a.author_user_id ORDER BY a.id DESC');
        }
        return $this->rows(
            "SELECT a.*, u.username AS author_username,
                    (SELECT COUNT(*) FROM content_announcement_comments cc
                     WHERE cc.announcement_id = a.id AND cc.status = 'visible') AS comment_count
             FROM content_announcements a
             LEFT JOIN users u ON u.id = a.author_user_id
             WHERE a.status = 'published' AND a.published_at IS NOT NULL AND a.published_at <= UTC_TIMESTAMP()
               AND (a.starts_at IS NULL OR a.starts_at <= UTC_TIMESTAMP())
               AND (a.ends_at IS NULL OR a.ends_at > UTC_TIMESTAMP())
             ORDER BY COALESCE(a.starts_at, a.published_at) DESC, a.id DESC"
        );
    }

    /** @return array<string,mixed>|null */
    public function announcementById(int $id): ?array
    {
        $s = $this->pdo->prepare('SELECT * FROM content_announcements WHERE id = ? LIMIT 1');
        $s->execute([$id]);
        return $this->row($s->fetch());
    }

    /** @return array<string,mixed>|null */
    public function publishedAnnouncementBySlug(string $slug): ?array
    {
        $s = $this->pdo->prepare(
            "SELECT a.*, u.username AS author_username,
                    (SELECT COUNT(*) FROM content_announcement_comments cc
                     WHERE cc.announcement_id = a.id AND cc.status = 'visible') AS comment_count
             FROM content_announcements a
             LEFT JOIN users u ON u.id = a.author_user_id
             WHERE a.slug = ? AND a.status = 'published'
               AND a.published_at IS NOT NULL AND a.published_at <= UTC_TIMESTAMP()
               AND (a.starts_at IS NULL OR a.starts_at <= UTC_TIMESTAMP())
               AND (a.ends_at IS NULL OR a.ends_at > UTC_TIMESTAMP())
             LIMIT 1"
        );
        $s->execute([$slug]);
        return $this->row($s->fetch());
    }

    public function incrementAnnouncementViewCount(int $announcementId): void
    {
        $s = $this->pdo->prepare(
            "UPDATE content_announcements SET view_count = view_count + 1
             WHERE id = ? AND status = 'published'
               AND published_at IS NOT NULL AND published_at <= UTC_TIMESTAMP()
               AND (starts_at IS NULL OR starts_at <= UTC_TIMESTAMP())
               AND (ends_at IS NULL OR ends_at > UTC_TIMESTAMP())"
        );
        $s->execute([$announcementId]);
    }

    public function addAnnouncementComment(int $announcementId, int $userId, string $bodyHtml): int
    {
        $s = $this->pdo->prepare(
            "INSERT INTO content_announcement_comments (announcement_id, user_id, body_html, status)
             VALUES (?, ?, ?, 'visible')"
        );
        $s->execute([$announcementId, $userId, $bodyHtml]);
        return (int) $this->pdo->lastInsertId();
    }

    /** @return list<array<string,mixed>> */
    public function announcementComments(int $announcementId): array
    {
        $s = $this->pdo->prepare(
            "SELECT c.*, u.username, up.display_name, up.avatar_url, up.minecraft_username
             FROM content_announcement_comments c
             JOIN users u ON u.id = c.user_id
             LEFT JOIN user_profiles up ON up.user_id = u.id
             WHERE c.announcement_id = ? AND c.status = 'visible'
             ORDER BY c.id ASC"
        );
        $s->execute([$announcementId]);
        return array_values(array_filter($s->fetchAll(), 'is_array'));
    }

    /** @param array<string,mixed> $data */
    public function saveAnnouncement(?int $id, array $data): int
    {
        $params = [
            $data['author_user_id'], $data['slug'], $data['title'], $data['body_html'], $data['category'], $data['level'],
            $data['status'], $data['starts_at'], $data['ends_at'], $data['published_at'], $data['scheduled_at'],
        ];
        if ($id === null) {
            $s = $this->pdo->prepare(
                'INSERT INTO content_announcements
                    (author_user_id, slug, title, body_html, category, level, status, starts_at, ends_at, published_at, scheduled_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $s->execute($params);
            return (int) $this->pdo->lastInsertId();
        }
        $params[] = $id;
        $s = $this->pdo->prepare(
            'UPDATE content_announcements SET author_user_id = ?, slug = ?, title = ?, body_html = ?, category = ?, level = ?,
             status = ?, starts_at = ?, ends_at = ?, published_at = ?, scheduled_at = ?, updated_at = UTC_TIMESTAMP()
             WHERE id = ?'
        );
        $s->execute($params);
        return $id;
    }

    /** @return array{posts:int,pages:int,announcements:int} */
    public function publishDue(): array
    {
        $post = $this->pdo->exec(
            "UPDATE content_posts SET status = 'published', published_at = COALESCE(published_at, UTC_TIMESTAMP()),
             scheduled_at = NULL, updated_at = UTC_TIMESTAMP()
             WHERE status = 'scheduled' AND scheduled_at IS NOT NULL AND scheduled_at <= UTC_TIMESTAMP()"
        );
        $page = $this->pdo->exec(
            "UPDATE pages SET status = 'published', is_published = 1, published_at = COALESCE(published_at, UTC_TIMESTAMP()),
             scheduled_at = NULL, updated_at = UTC_TIMESTAMP()
             WHERE status = 'scheduled' AND scheduled_at IS NOT NULL AND scheduled_at <= UTC_TIMESTAMP()"
        );
        $announcement = $this->pdo->exec(
            "UPDATE content_announcements SET status = 'published', published_at = COALESCE(published_at, UTC_TIMESTAMP()),
             scheduled_at = NULL, updated_at = UTC_TIMESTAMP()
             WHERE status = 'scheduled' AND scheduled_at IS NOT NULL AND scheduled_at <= UTC_TIMESTAMP()"
        );
        return [
            'posts' => $post === false ? 0 : $post,
            'pages' => $page === false ? 0 : $page,
            'announcements' => $announcement === false ? 0 : $announcement,
        ];
    }

    /** @return list<array<string,mixed>> */
    private function rows(string $sql): array
    {
        return array_values(array_filter($this->pdo->query($sql)->fetchAll(), 'is_array'));
    }

    public function deleteCategory(int $id): bool
    {
        $s = $this->pdo->prepare('DELETE FROM content_news_categories WHERE id = ?');
        $s->execute([$id]);
        return $s->rowCount() > 0;
    }

    public function deletePost(int $id): bool
    {
        $s = $this->pdo->prepare('DELETE FROM content_posts WHERE id = ?');
        $s->execute([$id]);
        return $s->rowCount() > 0;
    }

    public function deletePage(int $id): bool
    {
        $s = $this->pdo->prepare('DELETE FROM pages WHERE id = ?');
        $s->execute([$id]);
        return $s->rowCount() > 0;
    }

    public function deleteAnnouncement(int $id): bool
    {
        $this->pdo->prepare('DELETE FROM content_announcement_comments WHERE announcement_id = ?')->execute([$id]);
        $s = $this->pdo->prepare('DELETE FROM content_announcements WHERE id = ?');
        $s->execute([$id]);
        return $s->rowCount() > 0;
    }

    /** @return array<string,mixed>|null */
    private function row(mixed $value): ?array
    {
        return is_array($value) ? $value : null;
    }
}
