<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Controllers\Web;

use Warext\MinecraftWeb\Auth\AuthService;
use Warext\MinecraftWeb\Http\HttpException;
use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;
use Warext\MinecraftWeb\Repositories\ContentRepository;
use Warext\MinecraftWeb\Security\Csrf;
use Warext\MinecraftWeb\Services\Content\ContentService;
use Warext\MinecraftWeb\View\ViewRenderer;

final class ContentController
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly ContentRepository $content,
        private readonly ContentService $service,
        private readonly ViewRenderer $views,
        private readonly Csrf $csrf
    ) {
    }

    /** @param array<string,string> $params */
    public function index(Request $request, array $params = []): Response
    {
        return $this->renderIndex(null);
    }

    /** @param array<string,string> $params */
    public function category(Request $request, array $params = []): Response
    {
        $slug = $this->routeSlug($params, 'slug');
        $category = $this->content->categoryBySlug($slug);
        if ($category === null || (int) $category['is_active'] !== 1) {
            throw new HttpException(404, 'Category not found.', 'content_category_not_found');
        }
        return $this->renderIndex($category);
    }

    /** @param array<string,string> $params */
    public function show(Request $request, array $params = []): Response
    {
        $post = $this->content->publishedPostBySlug($this->routeSlug($params, 'slug'));
        if ($post === null) {
            throw new HttpException(404, 'Post not found.', 'content_post_not_found');
        }
        return $this->renderPost($post);
    }

    /** @param array<string,string> $params */
    public function comment(Request $request, array $params = []): Response
    {
        $post = $this->publishedPostById($this->routeId($params, 'id'));
        try {
            $this->service->addComment(
                (int) $post['id'],
                $this->userId(),
                (string) $request->body('body_html', '')
            );
            return Response::redirect('/haber/' . $post['slug'] . '#comments');
        } catch (\Throwable $exception) {
            return $this->renderPost($post, null, $exception->getMessage(), 422);
        }
    }

    /** @param array<string,string> $params */
    public function react(Request $request, array $params = []): Response
    {
        $post = $this->publishedPostById($this->routeId($params, 'id'));
        try {
            $this->service->react(
                (int) $post['id'],
                $this->userId(),
                trim((string) $request->body('reaction_type', ''))
            );
            return Response::redirect('/haber/' . $post['slug'] . '#reactions');
        } catch (\Throwable $exception) {
            return $this->renderPost($post, null, $exception->getMessage(), 422);
        }
    }

    /** @param array<string,string> $params */
    public function announcements(Request $request, array $params = []): Response
    {
        return Response::html(
            $this->views->page('content.announcements', [
                'pageTitle' => 'Duyurular',
                'csrf' => $this->csrf->token(),
                'announcements' => $this->content->announcements(true),
            ])
        );
    }

    /** @param array<string,string> $params */
    public function announcement(Request $request, array $params = []): Response
    {
        $announcement = $this->content->publishedAnnouncementBySlug($this->routeSlug($params, 'slug'));
        if ($announcement === null) {
            throw new HttpException(404, 'Announcement not found.', 'content_announcement_not_found');
        }
        $this->content->incrementAnnouncementViewCount((int) $announcement['id']);
        $announcement = $this->content->publishedAnnouncementBySlug($this->routeSlug($params, 'slug'));
        if ($announcement === null) {
            throw new HttpException(404, 'Announcement not found.', 'content_announcement_not_found');
        }
        return $this->renderAnnouncement($announcement);
    }

    /** @param array<string,string> $params */
    public function announcementComment(Request $request, array $params = []): Response
    {
        $slug = $this->routeSlug($params, 'slug');
        $announcement = $this->content->publishedAnnouncementBySlug($slug);
        if ($announcement === null) {
            throw new HttpException(404, 'Announcement not found.', 'content_announcement_not_found');
        }
        try {
            $this->service->addAnnouncementComment(
                (int) $announcement['id'],
                $this->userId(),
                (string) $request->body('body_html', '')
            );
            return Response::redirect('/duyuru/' . rawurlencode($slug) . '#comments');
        } catch (\Throwable $exception) {
            return $this->renderAnnouncement($announcement, $exception->getMessage(), 422);
        }
    }

    /** @param array<string,mixed> $announcement */
    private function renderAnnouncement(array $announcement, ?string $error = null, int $status = 200): Response
    {
        return Response::html(
            $this->views->page('content.announcement', [
                'pageTitle' => (string) $announcement['title'],
                'ogType' => 'article',
                'csrf' => $this->csrf->token(),
                'announcement' => $announcement,
                'comments' => $this->content->announcementComments((int) $announcement['id']),
                'error' => $error,
            ]),
            $status
        );
    }

    /** @param array<string,mixed>|null $category */
    private function renderIndex(?array $category): Response
    {
        $categorySlug = is_array($category) ? (string) $category['slug'] : null;
        return Response::html(
            $this->views->page('content.index', [
                'pageTitle' => $category !== null ? (string) $category['name'] : 'Haberler',
                'csrf' => $this->csrf->token(),
                'categories' => $this->content->categories(true),
                'currentCategory' => $category,
                'posts' => $this->content->publishedPosts($categorySlug),
            ])
        );
    }

    /** @param array<string,mixed> $post */
    private function renderPost(array $post, ?string $message = null, ?string $error = null, int $status = 200): Response
    {
        $userId = $this->auth->currentUserId();
        return Response::html(
            $this->views->page('content.show', [
                'pageTitle' => (string) $post['title'],
                'metaDescription' => (string) ($post['meta_description'] ?? $post['excerpt'] ?? ''),
                'ogType' => 'article',
                'csrf' => $this->csrf->token(),
                'post' => $post,
                'tags' => $this->content->tagsForPost((int) $post['id']),
                'comments' => $this->content->commentsForPost((int) $post['id']),
                'reactions' => $this->content->reactionSummary((int) $post['id']),
                'userReaction' => $userId !== null ? $this->content->userReaction((int) $post['id'], $userId) : null,
                'message' => $message,
                'error' => $error,
            ]),
            $status
        );
    }

    /** @return array<string,mixed> */
    private function publishedPostById(int $id): array
    {
        $post = $this->content->postById($id);
        $publishedAt = $post['published_at'] ?? null;
        if (
            $post === null
            || (string) $post['status'] !== 'published'
            || !is_string($publishedAt)
            || $publishedAt === ''
            || $publishedAt > gmdate('Y-m-d H:i:s')
        ) {
            throw new HttpException(404, 'Post not found.', 'content_post_not_found');
        }
        return $post;
    }

    private function userId(): int
    {
        $id = $this->auth->currentUserId();
        if ($id === null) {
            throw new HttpException(401, 'Authentication required.', 'auth_required');
        }
        return $id;
    }

    /** @param array<string,string> $params */
    private function routeId(array $params, string $key): int
    {
        $value = $params[$key] ?? '';
        if (!ctype_digit($value) || (int) $value <= 0) {
            throw new HttpException(404, 'Content not found.', 'content_not_found');
        }
        return (int) $value;
    }

    /** @param array<string,string> $params */
    private function routeSlug(array $params, string $key): string
    {
        $slug = $params[$key] ?? '';
        if (preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1) {
            throw new HttpException(404, 'Content not found.', 'content_not_found');
        }
        return $slug;
    }
}
