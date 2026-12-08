<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Controllers\Web;

use Warext\MinecraftWeb\Auth\AuthService;
use Warext\MinecraftWeb\Http\HttpException;
use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;
use Warext\MinecraftWeb\Repositories\ApplicationRepository;
use Warext\MinecraftWeb\Security\Csrf;
use Warext\MinecraftWeb\Services\Applications\ApplicationAccessException;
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
        return Response::html($this->views->page('applications.index', [
            'pageTitle' => 'Başvurular',
            'forms' => $this->applications->forms(true),
        ]));
    }

    /** @param array<string,string> $params */
    public function form(Request $request, array $params = []): Response
    {
        $form = $this->applications->formBySlug((string) ($params['slug'] ?? ''), true);
        if ($form === null) {
            throw new HttpException(404, 'Application form not found.', 'application_form_not_found');
        }
        return $this->renderForm($form);
    }

    /** @param array<string,string> $params */
    public function submit(Request $request, array $params = []): Response
    {
        $form = $this->applications->formBySlug((string) ($params['slug'] ?? ''), true);
        if ($form === null) {
            throw new HttpException(404, 'Application form not found.', 'application_form_not_found');
        }
        $answers = $request->body('answers', []);
        if (!is_array($answers)) {
            $answers = [];
        }

        try {
            $userId = $this->userId();
            $submissionId = $this->service->submit($userId, (int) $form['id'], $answers);
            $this->audit->record(
                $userId,
                'application.submit',
                'application_submission',
                (string) $submissionId,
                $request->ip(),
                $request->userAgent()
            );
            return Response::redirect('/basvurularim/' . $submissionId);
        } catch (ApplicationAccessException $exception) {
            return $this->renderForm($form, $exception->getMessage(), 403, $answers);
        } catch (\Throwable $exception) {
            return $this->renderForm($form, $exception->getMessage(), 422, $answers);
        }
    }

    /** @param array<string,string> $params */
    public function mine(Request $request, array $params = []): Response
    {
        return Response::html($this->views->page('applications.submissions', [
            'pageTitle' => 'Başvurularım',
            'submissions' => $this->applications->submissionsForUser($this->userId()),
        ]));
    }

    /** @param array<string,string> $params */
    public function show(Request $request, array $params = []): Response
    {
        try {
            $submission = $this->service->ownerSubmission($this->userId(), $this->routeId($params));
        } catch (ApplicationAccessException $exception) {
            throw new HttpException(403, $exception->getMessage(), 'application_view_denied');
        } catch (\InvalidArgumentException) {
            throw new HttpException(404, 'Application submission not found.', 'application_submission_not_found');
        }

        return $this->renderSubmission($submission);
    }

    /** @param array<string,string> $params */
    public function reply(Request $request, array $params = []): Response
    {
        $submissionId = $this->routeId($params);
        $userId = $this->userId();

        try {
            $submission = $this->service->ownerSubmission($userId, $submissionId);
        } catch (ApplicationAccessException $exception) {
            throw new HttpException(403, $exception->getMessage(), 'application_reply_denied');
        } catch (\InvalidArgumentException) {
            throw new HttpException(404, 'Application submission not found.', 'application_submission_not_found');
        }

        try {
            $replyValue = (string) $request->body('body_html', '');
            $replyId = $this->service->userReply($userId, $submissionId, $replyValue);
            $this->audit->record(
                $userId,
                'application.reply',
                'application_reply',
                (string) $replyId,
                $request->ip(),
                $request->userAgent(),
                null,
                ['submission_id' => $submissionId]
            );
            return Response::redirect('/basvurularim/' . $submissionId . '#reply-' . $replyId);
        } catch (ApplicationAccessException $exception) {
            return $this->renderSubmission(
                $submission,
                $exception->getMessage(),
                403,
                (string) $request->body('body_html', '')
            );
        } catch (\Throwable $exception) {
            return $this->renderSubmission(
                $submission,
                $exception->getMessage(),
                422,
                (string) $request->body('body_html', '')
            );
        }
    }

    /** @param array<string,mixed> $submission */
    private function renderSubmission(
        array $submission,
        ?string $error = null,
        int $status = 200,
        string $replyValue = ''
    ): Response {
        return Response::html(
            $this->views->page('applications.show', [
                'pageTitle' => (string) $submission['form_name_snapshot'],
                'csrf' => $this->csrf->token(),
                'submission' => $submission,
                'answers' => $this->applications->answers((int) $submission['id']),
                'replies' => $this->applications->replies((int) $submission['id']),
                'error' => $error,
                'replyValue' => $replyValue,
            ]),
            $status
        );
    }

    /**
     * @param array<string,mixed> $form
     * @param array<string,mixed> $answers
     */
    private function renderForm(
        array $form,
        ?string $error = null,
        int $status = 200,
        array $answers = []
    ): Response {
        return Response::html(
            $this->views->page('applications.form', [
                'pageTitle' => (string) $form['name'],
                'csrf' => $this->csrf->token(),
                'form' => $form,
                'questions' => $this->applications->questions((int) $form['id'], true),
                'error' => $error,
                'answersValue' => $answers,
            ]),
            $status
        );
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
}
