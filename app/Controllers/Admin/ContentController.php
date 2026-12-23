<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Controllers\Admin;

use Warext\MinecraftWeb\Auth\AuthService;
use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;
use Warext\MinecraftWeb\Repositories\ContentRepository;
use Warext\MinecraftWeb\Security\Csrf;
use Warext\MinecraftWeb\Services\AuditService;
use Warext\MinecraftWeb\Services\Content\ContentService;
use Warext\MinecraftWeb\View\ViewRenderer;

final class ContentController
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly ContentRepository $content,
        private readonly ContentService $service,
        private readonly AuditService $audit,
        private readonly ViewRenderer $views,
        private readonly Csrf $csrf
    ) {
    }

    /** @param array<string,string> $params */
    public function index(Request $request, array $params = []): Response
    {
        $editType = trim((string) $request->query('edit_type', ''));
        $editIdRaw = trim((string) $request->query('edit_id', ''));
        $editId = ctype_digit($editIdRaw) && (int) $editIdRaw > 0 ? (int) $editIdRaw : null;
        $editRecord = null;
        if ($editId !== null) {
            $editRecord = match ($editType) {
                'category' => $this->content->categoryById($editId),
                'post' => $this->content->postById($editId),
                'page' => $this->content->pageById($editId),
                'announcement' => $this->content->announcementById($editId),
                default => null,
            };
        }
        if ($editRecord === null) $editType = '';
        return $this->render(null, null, 200, $editType, $editRecord);
    }

    /** @param array<string,string> $params */
    public function saveCategory(Request $request, array $params = []): Response
    {
        return $this->write($request, 'content.category.save', 'content_category', function () use ($request): int {
            return $this->service->saveCategory($this->optionalId($request->body('id')), [
                'name' => $request->body('name'),
                'slug' => $request->body('slug'),
                'description' => $request->body('description'),
                'sort_order' => (int) $request->body('sort_order', 0),
                'is_active' => $this->bool($request->body('is_active')),
            ]);
        }, 'Kategori kaydedildi.');
    }

    /** @param array<string,string> $params */
    public function savePost(Request $request, array $params = []): Response
    {
        return $this->write($request, 'content.post.save', 'content_post', function () use ($request): int {
            return $this->service->savePost($this->optionalId($request->body('id')), $this->actorId(), [
                'category_id' => $request->body('category_id'),
                'slug' => $request->body('slug'),
                'title' => $request->body('title'),
                'excerpt' => $request->body('excerpt'),
                'cover_image_url' => $request->body('cover_image_url'),
                'body_html' => $request->body('body_html'),
                'status' => $request->body('status', 'draft'),
                'allow_comments' => $this->bool($request->body('allow_comments')),
                'meta_description' => $request->body('meta_description'),
                'scheduled_at' => $request->body('scheduled_at'),
                'tags' => $request->body('tags'),
            ]);
        }, 'Haber kaydedildi.');
    }

    /** @param array<string,string> $params */
    public function savePage(Request $request, array $params = []): Response
    {
        return $this->write($request, 'content.page.save', 'page', function () use ($request): int {
            return $this->service->savePage($this->optionalId($request->body('id')), $this->actorId(), [
                'slug' => $request->body('slug'),
                'title' => $request->body('title'),
                'body_html' => $request->body('body_html'),
                'page_type' => $request->body('page_type', 'static'),
                'status' => $request->body('status', 'draft'),
                'meta_description' => $request->body('meta_description'),
                'scheduled_at' => $request->body('scheduled_at'),
                'show_in_footer' => $this->bool($request->body('show_in_footer')),
                'sort_order' => (int) $request->body('sort_order', 0),
            ]);
        }, 'Sayfa kaydedildi.');
    }

    /** @param array<string,string> $params */
    public function saveAnnouncement(Request $request, array $params = []): Response
    {
        return $this->write($request, 'content.announcement.save', 'content_announcement', function () use ($request): int {
            return $this->service->saveAnnouncement($this->optionalId($request->body('id')), $this->actorId(), [
                'slug' => $request->body('slug'),
                'title' => $request->body('title'),
                'body_html' => $request->body('body_html'),
                'level' => $request->body('level', 'info'),
                'status' => $request->body('status', 'draft'),
                'starts_at' => $request->body('starts_at'),
                'ends_at' => $request->body('ends_at'),
                'scheduled_at' => $request->body('scheduled_at'),
            ]);
        }, 'Duyuru kaydedildi.');
    }

    /** @param array<string,string> $params */
    public function moderateComment(Request $request, array $params = []): Response
    {
        try {
            $id = $this->routeId($params, 'id');
            $status = trim((string) $request->body('status', ''));
            $this->service->moderateComment($id, $status);
            $this->audit($request, 'content.comment.moderate', 'content_comment', $id, ['status' => $status]);
            return $this->render('Yorum durumu güncellendi.');
        } catch (\Throwable $exception) {
            return $this->render(null, $exception->getMessage(), 422);
        }
    }

    /** @param array<string,string> $params */
    public function moderateAnnouncementComment(Request $request, array $params = []): Response
    {
        try {
            $id = $this->routeId($params, 'id');
            $status = trim((string) $request->body('status', ''));
            $this->service->moderateAnnouncementComment($id, $status);
            $this->audit($request, 'content.announcement_comment.moderate', 'content_announcement_comment', $id, ['status' => $status]);
            return $this->render('Duyuru yorumu durumu güncellendi.');
        } catch (\Throwable $exception) {
            return $this->render(null, $exception->getMessage(), 422);
        }
    }

    /** @param callable():int $callback */
    private function write(
        Request $request,
        string $action,
        string $targetType,
        callable $callback,
        string $message
    ): Response {
        try {
            $id = $callback();
            $this->audit($request, $action, $targetType, $id);
            return $this->render($message);
        } catch (\Throwable $exception) {
            return $this->render(null, $exception->getMessage(), 422);
        }
    }

    /** @param array<string,mixed>|null $editRecord */
    private function render(?string $message = null, ?string $error = null, int $status = 200, string $editType = '', ?array $editRecord = null): Response
    {
        $editPostTags = $editType === 'post' && $editRecord !== null
            ? $this->content->tagsForPost((int) $editRecord['id']) : [];
        return Response::html(
            $this->views->adminPage('admin.content.index', [
                'pageTitle' => 'İçerik Yönetimi',
                'csrf' => $this->csrf->token(),
                'message' => $message,
                'error' => $error,
                'categories' => $this->content->categories(false),
                'posts' => $this->content->allPosts(),
                'tags' => $this->content->tags(),
                'pages' => $this->content->pages(),
                'announcements' => $this->content->announcements(false),
                'comments' => $this->content->recentComments(),
                'announcementComments' => $this->content->recentAnnouncementComments(),
                'editType' => $editType,
                'editRecord' => $editRecord,
                'editPostTags' => $editPostTags,
            ]),
            $status
        );
    }

    /** @param array<string,mixed>|null $after */
    private function audit(Request $request, string $action, string $type, int $id, ?array $after = null): void
    {
        $this->audit->record(
            $this->actorId(),
            $action,
            $type,
            (string) $id,
            $request->ip(),
            $request->userAgent(),
            null,
            $after
        );
    }

    private function actorId(): int
    {
        $id = $this->auth->currentUserId();
        if ($id === null) {
            throw new \RuntimeException('Administrator session is required.');
        }
        return $id;
    }

    private function optionalId(mixed $value): ?int
    {
        $text = trim((string) $value);
        if ($text === '' || $text === '0') {
            return null;
        }
        if (!ctype_digit($text) || (int) $text <= 0) {
            throw new \InvalidArgumentException('ID is invalid.');
        }
        return (int) $text;
    }

    /** @param array<string,string> $params */
    private function routeId(array $params, string $key): int
    {
        $value = $params[$key] ?? '';
        if (!ctype_digit($value) || (int) $value <= 0) {
            throw new \InvalidArgumentException('ID is invalid.');
        }
        return (int) $value;
    }

    /** @param array<string,string> $params */
    public function bulkModerateComments(Request $request, array $params = []): Response
    {
        $raw = $request->body('comment_ids', []);
        $ids = [];
        if (is_array($raw)) {
            foreach ($raw as $value) {
                if (is_scalar($value) && ctype_digit((string) $value)) {
                    $ids[] = (int) $value;
                }
            }
        }
        $ids = array_values(array_unique(array_filter(
            $ids,
            static fn(int $id): bool => $id > 0
        )));
        $status = trim((string) $request->body('status', ''));

        if ($ids === [] || count($ids) > 100 || !in_array($status, ['visible', 'hidden'], true)) {
            return $this->render(null, 'Toplu işlem için 1-100 yorum ve görünür/gizli durumu seçin.', 422);
        }

        foreach ($ids as $id) {
            $this->content->setCommentStatus($id, $status);
        }

        $this->audit->record(
            $this->auth->currentUserId(),
            'content.comments.bulk_moderate',
            'content_comment',
            implode(',', $ids),
            $request->ip(),
            $request->userAgent(),
            null,
            ['status' => $status, 'count' => count($ids)]
        );

        return $this->render(count($ids) . ' yorum toplu olarak güncellendi.', null);
    }


    private function bool(mixed $value): bool
    {
        return in_array((string) $value, ['1', 'on', 'true', 'yes'], true);
    }
}
