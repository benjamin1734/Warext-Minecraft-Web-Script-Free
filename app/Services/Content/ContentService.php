<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Content;

use Warext\MinecraftWeb\Repositories\ContentRepository;

final class ContentService
{
    private const STATUSES = ['draft', 'scheduled', 'published'];
    private const REACTIONS = ['like', 'love', 'fire'];
    private const COMMENT_STATUSES = ['visible', 'hidden', 'deleted'];
    private const ANNOUNCEMENT_LEVELS = ['info', 'success', 'warning', 'danger'];
    private const ANNOUNCEMENT_CATEGORIES = ['server', 'platform', 'event', 'maintenance'];

    public function __construct(
        private readonly \PDO $pdo,
        private readonly ContentRepository $content,
        private readonly ContentSanitizer $sanitizer
    ) {
    }

    /** @param array<string,mixed> $data */
    public function saveCategory(?int $id, array $data): int
    {
        $name = $this->text($data['name'] ?? null, 'Category name', 120);
        $slug = $this->resolveContentSlug($data['slug'] ?? null, $name, $this->content->categories(false), $id, 180);
        $description = $this->nullablePlain($data['description'] ?? null, 500);
        $sortOrder = max(-100000, min(100000, (int) ($data['sort_order'] ?? 0)));
        return $this->content->saveCategory($id, [
            'name' => $name,
            'slug' => $slug,
            'description' => $description,
            'sort_order' => $sortOrder,
            'is_active' => (bool) ($data['is_active'] ?? false),
        ]);
    }

    /** @param array<string,mixed> $data */
    public function savePost(?int $id, int $actorUserId, array $data): int
    {
        $status = $this->status($data['status'] ?? null);
        [$publishedAt, $scheduledAt] = $this->publicationDates(
            $status,
            $data['published_at'] ?? null,
            $data['scheduled_at'] ?? null,
            $id !== null ? $this->content->postById($id) : null
        );
        $body = $this->requiredHtml($data['body_html'] ?? null, 'Post body');
        $categoryId = $this->nullablePositiveInt($data['category_id'] ?? null);
        $tags = $this->normalizeTags((string) ($data['tags'] ?? ''));

        $title = $this->text($data['title'] ?? null, 'Post title', 190);
        $resolvedSlug = $this->resolveContentSlug($data['slug'] ?? null, $title, $this->content->allPosts(), $id, 180);

        $this->pdo->beginTransaction();
        try {
            $postId = $this->content->savePost($id, [
                'category_id' => $categoryId,
                'author_user_id' => $actorUserId,
                'slug' => $resolvedSlug,
                'title' => $title,
                'excerpt' => $this->nullablePlain($data['excerpt'] ?? null, 500),
                'cover_image_url' => $this->nullableWebUrl($data['cover_image_url'] ?? null, 500),
                'body_html' => $body,
                'status' => $status,
                'allow_comments' => (bool) ($data['allow_comments'] ?? false),
                'meta_description' => $this->nullablePlain($data['meta_description'] ?? null, 255),
                'published_at' => $publishedAt,
                'scheduled_at' => $scheduledAt,
            ]);
            $this->content->syncPostTags($postId, $tags);
            $this->pdo->commit();
            return $postId;
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    /** @param array<string,mixed> $data */
    public function savePage(?int $id, int $actorUserId, array $data): int
    {
        $status = $this->status($data['status'] ?? null);
        [$publishedAt, $scheduledAt] = $this->publicationDates($status, null, $data['scheduled_at'] ?? null, null);
        $body = $this->requiredHtml($data['body_html'] ?? null, 'Page body');
        $title = $this->text($data['title'] ?? null, 'Page title', 190);
        $resolvedSlug = $this->resolveContentSlug($data['slug'] ?? null, $title, $this->content->pages(), $id, 180);
        return $this->content->savePage($id, [
            'slug' => $resolvedSlug,
            'title' => $title,
            'plain_content' => $this->sanitizer->plainText($body),
            'body_html' => $body,
            'page_type' => $this->simpleKey($data['page_type'] ?? 'static', 'Page type', 32),
            'status' => $status,
            'author_user_id' => $actorUserId,
            'meta_description' => $this->nullablePlain($data['meta_description'] ?? null, 255),
            'is_published' => $status === 'published',
            'published_at' => $publishedAt,
            'scheduled_at' => $scheduledAt,
            'show_in_footer' => (bool) ($data['show_in_footer'] ?? false),
            'sort_order' => max(-100000, min(100000, (int) ($data['sort_order'] ?? 0))),
        ]);
    }

    /** @param array<string,mixed> $data */
    public function saveAnnouncement(?int $id, int $actorUserId, array $data): int
    {
        $status = $this->status($data['status'] ?? null);
        [$publishedAt, $scheduledAt] = $this->publicationDates($status, null, $data['scheduled_at'] ?? null, null);
        $level = (string) ($data['level'] ?? 'info');
        if (!in_array($level, self::ANNOUNCEMENT_LEVELS, true)) {
            throw new \InvalidArgumentException('Announcement level is invalid.');
        }
        $category = (string) ($data['category'] ?? 'server');
        if (!in_array($category, self::ANNOUNCEMENT_CATEGORIES, true)) {
            throw new \InvalidArgumentException('Announcement category is invalid.');
        }
        $startsAt = $this->nullableDateTime($data['starts_at'] ?? null);
        $endsAt = $this->nullableDateTime($data['ends_at'] ?? null);
        if ($startsAt !== null && $endsAt !== null && $endsAt <= $startsAt) {
            throw new \InvalidArgumentException('Announcement end must be after its start.');
        }
        $title = $this->text($data['title'] ?? null, 'Announcement title', 190);
        $resolvedSlug = $this->resolveContentSlug($data['slug'] ?? null, $title, $this->content->announcements(false), $id, 180);
        return $this->content->saveAnnouncement($id, [
            'author_user_id' => $actorUserId,
            'slug' => $resolvedSlug,
            'title' => $title,
            'body_html' => $this->requiredHtml($data['body_html'] ?? null, 'Announcement body'),
            'category' => $category,
            'level' => $level,
            'status' => $status,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'published_at' => $publishedAt,
            'scheduled_at' => $scheduledAt,
        ]);
    }

    public function addComment(int $postId, int $userId, string $body): int
    {
        $post = $this->content->postById($postId);
        if (!$this->isPublicPost($post) || (int) $post['allow_comments'] !== 1) {
            throw new \InvalidArgumentException('Comments are not available for this post.');
        }
        $html = $this->requiredHtml($body, 'Comment');
        if (mb_strlen($this->sanitizer->plainText($html)) > 2000) {
            throw new \InvalidArgumentException('Comment is too long.');
        }
        return $this->content->addComment($postId, $userId, $html);
    }

    public function addAnnouncementComment(int $announcementId, int $userId, string $body): int
    {
        $announcement = $this->content->announcementById($announcementId);
        if (!$this->isPublicAnnouncement($announcement)) {
            throw new \InvalidArgumentException('Announcement was not found.');
        }
        $html = $this->requiredHtml($body, 'Comment');
        if (mb_strlen($this->sanitizer->plainText($html)) > 2000) {
            throw new \InvalidArgumentException('Comment is too long.');
        }
        return $this->content->addAnnouncementComment($announcementId, $userId, $html);
    }

    public function moderateComment(int $commentId, string $status): void
    {
        if (!in_array($status, self::COMMENT_STATUSES, true)) {
            throw new \InvalidArgumentException('Comment status is invalid.');
        }
        $this->content->setCommentStatus($commentId, $status);
    }

    public function moderateAnnouncementComment(int $commentId, string $status): void
    {
        if (!in_array($status, ['visible', 'hidden'], true)) {
            throw new \InvalidArgumentException('Comment status is invalid.');
        }
        $this->content->setAnnouncementCommentStatus($commentId, $status);
    }

    public function react(int $postId, int $userId, string $type): void
    {
        if (!in_array($type, self::REACTIONS, true)) {
            throw new \InvalidArgumentException('Reaction is invalid.');
        }
        $post = $this->content->postById($postId);
        if (!$this->isPublicPost($post)) {
            throw new \InvalidArgumentException('Post was not found.');
        }
        $this->content->setReaction($postId, $userId, $type);
    }

    /** @return array{posts:int,pages:int,announcements:int} */
    public function publishDue(): array
    {
        return $this->content->publishDue();
    }

    /** @param array<string,mixed>|null $post */
    private function isPublicPost(?array $post): bool
    {
        if ($post === null || (string) $post['status'] !== 'published') {
            return false;
        }
        $publishedAt = $post['published_at'] ?? null;
        return is_string($publishedAt)
            && $publishedAt !== ''
            && $publishedAt <= gmdate('Y-m-d H:i:s');
    }

    /** @param array<string,mixed>|null $announcement */
    private function isPublicAnnouncement(?array $announcement): bool
    {
        if ($announcement === null || (string) ($announcement['status'] ?? '') !== 'published') {
            return false;
        }
        $publishedAt = $announcement['published_at'] ?? null;
        $startsAt = $announcement['starts_at'] ?? null;
        $endsAt = $announcement['ends_at'] ?? null;
        $now = gmdate('Y-m-d H:i:s');
        return is_string($publishedAt)
            && $publishedAt !== ''
            && $publishedAt <= $now
            && (!is_string($startsAt) || $startsAt === '' || $startsAt <= $now)
            && (!is_string($endsAt) || $endsAt === '' || $endsAt > $now);
    }


    /** @return list<array{name:string,slug:string}> */
    private function normalizeTags(string $input): array
    {
        $result = [];
        foreach (preg_split('/[,\n]+/u', $input) ?: [] as $raw) {
            $name = trim($raw);
            if ($name === '') {
                continue;
            }
            if (mb_strlen($name) > 80) {
                throw new \InvalidArgumentException('Tag name is too long.');
            }
            $slug = $this->slug($this->slugify($name), 120);
            $result[$slug] = ['name' => $name, 'slug' => $slug];
            if (count($result) > 20) {
                throw new \InvalidArgumentException('A post can have at most 20 tags.');
            }
        }
        return array_values($result);
    }

    /**
     * @param array<string,mixed>|null $existing
     * @return array{0:?string,1:?string}
     */
    private function publicationDates(string $status, mixed $published, mixed $scheduled, ?array $existing): array
    {
        if ($status === 'scheduled') {
            $scheduledAt = $this->nullableDateTime($scheduled);
            if ($scheduledAt === null) {
                throw new \InvalidArgumentException('Scheduled content requires a date/time.');
            }
            return [null, $scheduledAt];
        }
        if ($status === 'published') {
            $publishedAt = $this->nullableDateTime($published)
                ?? (is_array($existing) && is_string($existing['published_at'] ?? null) ? (string) $existing['published_at'] : gmdate('Y-m-d H:i:s'));
            return [$publishedAt, null];
        }
        return [null, null];
    }

    private function requiredHtml(mixed $value, string $label): string
    {
        $html = $this->sanitizer->sanitize((string) $value);
        if ($this->sanitizer->plainText($html) === '') {
            throw new \InvalidArgumentException($label . ' is required.');
        }
        return $html;
    }

    private function text(mixed $value, string $label, int $max): string
    {
        $text = trim((string) $value);
        if ($text === '' || mb_strlen($text) > $max) {
            throw new \InvalidArgumentException($label . ' is required and must be at most ' . $max . ' characters.');
        }
        return $text;
    }

    private function nullableWebUrl(mixed $value, int $max): ?string
    {
        $url = trim((string) $value);
        if ($url === '') {
            return null;
        }
        if (mb_strlen($url) > $max) {
            throw new \InvalidArgumentException('URL is too long.');
        }
        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            return $url;
        }
        if (
            filter_var($url, FILTER_VALIDATE_URL) !== false
            && strtolower((string) parse_url($url, PHP_URL_SCHEME)) === 'https'
        ) {
            return $url;
        }
        throw new \InvalidArgumentException('Image URL must be relative or HTTPS.');
    }

    private function nullablePlain(mixed $value, int $max): ?string
    {
        $text = trim(strip_tags((string) $value));
        if ($text === '') {
            return null;
        }
        if (mb_strlen($text) > $max) {
            throw new \InvalidArgumentException('Text is too long.');
        }
        return $text;
    }

    private function slug(mixed $value, int $max = 180): string
    {
        $slug = strtolower(trim((string) $value));
        if (preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1 || strlen($slug) > $max) {
            throw new \InvalidArgumentException('Slug must contain lowercase ASCII letters, numbers and hyphens only.');
        }
        return $slug;
    }

    private function slugify(string $value): string
    {
        $converted = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
        $ascii = strtolower(is_string($converted) ? $converted : $value);
        $ascii = (string) preg_replace('/[^a-z0-9]+/', '-', $ascii);
        return trim($ascii, '-') ?: substr(hash('sha256', $value), 0, 12);
    }

    private function simpleKey(mixed $value, string $label, int $max): string
    {
        $key = trim((string) $value);
        if (preg_match('/^[a-z][a-z0-9_-]*$/', $key) !== 1 || strlen($key) > $max) {
            throw new \InvalidArgumentException($label . ' is invalid.');
        }
        return $key;
    }

    private function status(mixed $value): string
    {
        $status = trim((string) $value);
        if (!in_array($status, self::STATUSES, true)) {
            throw new \InvalidArgumentException('Content status is invalid.');
        }
        return $status;
    }

    private function nullablePositiveInt(mixed $value): ?int
    {
        $text = trim((string) $value);
        if ($text === '') {
            return null;
        }
        if (!ctype_digit($text) || (int) $text <= 0) {
            throw new \InvalidArgumentException('Expected a positive integer.');
        }
        return (int) $text;
    }

    private function nullableDateTime(mixed $value): ?string
    {
        $text = trim((string) $value);
        if ($text === '') {
            return null;
        }
        $text = str_replace('T', ' ', $text);
        if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $text) === 1) {
            $text .= ':00';
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $text, new \DateTimeZone('UTC'));
        if (!$date instanceof \DateTimeImmutable || $date->format('Y-m-d H:i:s') !== $text) {
            throw new \InvalidArgumentException('Date/time is invalid.');
        }
        return $date->format('Y-m-d H:i:s');
    }

    public function deleteCategory(int $id): void
    {
        if (!$this->content->deleteCategory($id)) {
            throw new \InvalidArgumentException('Kategori bulunamadı.');
        }
    }

    public function deletePost(int $id): void
    {
        if (!$this->content->deletePost($id)) {
            throw new \InvalidArgumentException('Haber bulunamadı.');
        }
    }

    public function deletePage(int $id): void
    {
        if (!$this->content->deletePage($id)) {
            throw new \InvalidArgumentException('Sayfa bulunamadı.');
        }
    }

    public function deleteAnnouncement(int $id): void
    {
        if (!$this->content->deleteAnnouncement($id)) {
            throw new \InvalidArgumentException('Duyuru bulunamadı.');
        }
    }

    /** @param list<array<string,mixed>> $existingRows */
    private function resolveContentSlug(mixed $rawSlug, string $fallbackSource, array $existingRows, ?int $ignoreId = null, int $max = 180): string
    {
        $trimmed = trim((string) $rawSlug);
        if ($trimmed !== '') {
            return $this->slug($trimmed, $max);
        }
        $replaced = strtr($fallbackSource, ['ç' => 'c', 'Ç' => 'c', 'ğ' => 'g', 'Ğ' => 'g', 'ı' => 'i', 'İ' => 'i', 'ö' => 'o', 'Ö' => 'o', 'ş' => 's', 'Ş' => 's', 'ü' => 'u', 'Ü' => 'u']);
        $converted = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $replaced);
        $ascii = strtolower(is_string($converted) ? $converted : $replaced);
        $base = trim((string) preg_replace('/[^a-z0-9]+/', '-', $ascii), '-');
        if ($base === '') {
            $base = 'icerik';
        }
        $base = rtrim(substr($base, 0, $max), '-') ?: 'icerik';
        $used = [];
        foreach ($existingRows as $row) {
            if (!is_array($row)) {
                continue;
            }
            if ($ignoreId !== null && (int) ($row['id'] ?? 0) === $ignoreId) {
                continue;
            }
            $s = strtolower(trim((string) ($row['slug'] ?? '')));
            if ($s !== '') {
                $used[$s] = true;
            }
        }
        if (!isset($used[$base])) {
            return $base;
        }
        $counter = 2;
        do {
            $suffix = '-' . $counter;
            $candidate = rtrim(substr($base, 0, $max - strlen($suffix)), '-') . $suffix;
            $counter++;
        } while (isset($used[$candidate]));

        return $candidate;
    }
}
