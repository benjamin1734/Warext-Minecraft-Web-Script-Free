<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Controllers\Admin;

use Warext\MinecraftWeb\Auth\AuthService;
use Warext\MinecraftWeb\Http\HttpException;
use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;
use Warext\MinecraftWeb\Repositories\ApplicationRepository;
use Warext\MinecraftWeb\Security\Csrf;
use Warext\MinecraftWeb\Services\Applications\ApplicationService;
use Warext\MinecraftWeb\Services\AuditService;
use Warext\MinecraftWeb\View\ViewRenderer;

final class ApplicationController
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly ApplicationRepository $applications,
        private readonly ApplicationService $service,
        private readonly AuditService $audit,
        private readonly ViewRenderer $views,
        private readonly Csrf $csrf
    ) {
    }

    /** @param array<string,string> $params */
    public function index(Request $request, array $params = []): Response
    {
        $selectedId = max(0, (int) $request->query('submission', 0));
        $selected = $selectedId > 0 ? $this->applications->submissionById($selectedId) : null;
        return Response::html($this->views->adminPage('admin.applications.index', [
            'pageTitle' => 'Başvuru Yönetimi',
            'csrf' => $this->csrf->token(),
            'forms' => $this->applications->forms(),
            'submissions' => $this->applications->allSubmissions(),
            'selected' => $selected,
            'selectedAnswers' => $selected !== null
                ? $this->applications->answers((int) $selected['id'])
                : [],
            'selectedReplies' => $selected !== null
                ? $this->applications->replies((int) $selected['id'])
                : [],
        ]));
    }

    /** @param array<string,string> $params */
    public function saveForm(Request $request, array $params = []): Response
    {
        $id = $this->nullableId($request->body('id'));
        $saved = $this->service->saveForm($id, $this->userId(), [
            'name' => $request->body('name'),
            'slug' => $request->body('slug'),
            'description' => $request->body('description'),
            'status' => $request->body('status'),
            'allow_multiple' => $this->bool($request->body('allow_multiple')),
        ]);
        $this->record($request, 'application.form.save', 'application_form', $saved);
        return Response::redirect('/admin/applications');
    }

    /** @param array<string,string> $params */
    public function saveQuestion(Request $request, array $params = []): Response
    {
        $saved = $this->service->saveQuestion($this->nullableId($request->body('id')), [
            'form_id' => $request->body('form_id'),
            'question_key' => $request->body('question_key'),
            'label' => $request->body('label'),
            'help_text' => $request->body('help_text'),
            'question_type' => $request->body('question_type'),
            'options' => $request->body('options'),
            'is_required' => $this->bool($request->body('is_required')),
            'sort_order' => $request->body('sort_order'),
            'is_active' => $this->bool($request->body('is_active')),
        ]);
        $this->record($request, 'application.question.save', 'application_question', $saved);
        return Response::redirect('/admin/applications');
    }

    /** @param array<string,string> $params */
    public function review(Request $request, array $params = []): Response
    {
        $submissionId = $this->routeId($params);
        $status = (string) $request->body('status', '');
        $reply = $request->body('reply_html');
        $this->service->staffReview(
            $this->userId(),
            $submissionId,
            $status,
            is_scalar($reply) ? (string) $reply : null
        );
        $this->record(
            $request,
            'application.review',
            'application_submission',
            $submissionId,
            ['status' => $status]
        );
        return Response::redirect('/admin/applications?submission=' . $submissionId);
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
    private function routeId(array $params): int
    {
        $value = (string) ($params['id'] ?? '');
        if (!ctype_digit($value) || (int) $value <= 0) {
            throw new HttpException(404, 'Application submission not found.', 'application_submission_not_found');
        }
        return (int) $value;
    }

    private function nullableId(mixed $value): ?int
    {
        if (is_int($value) && $value > 0) {
            return $value;
        }
        if (is_string($value) && ctype_digit($value) && (int) $value > 0) {
            return (int) $value;
        }
        return null;
    }

    private function bool(mixed $value): bool
    {
        return in_array($value, [1, '1', true, 'on', 'yes'], true);
    }

    /** @param array<string,mixed> $after */
    private function record(
        Request $request,
        string $action,
        string $targetType,
        int $targetId,
        array $after = []
    ): void {
        $this->audit->record(
            $this->userId(),
            $action,
            $targetType,
            (string) $targetId,
            $request->ip(),
            $request->userAgent(),
            null,
            $after
        );
    }
}
