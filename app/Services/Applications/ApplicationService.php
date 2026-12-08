<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Applications;

use Warext\MinecraftWeb\Repositories\ApplicationRepository;
use Warext\MinecraftWeb\Services\BanService;
use Warext\MinecraftWeb\Services\Content\ContentSanitizer;

final class ApplicationService
{
    private const FORM_STATUSES = ['draft', 'open', 'closed'];
    private const QUESTION_TYPES = ['text', 'textarea', 'select', 'radio', 'checkbox'];
    private const REVIEW_STATUSES = ['submitted', 'in_review', 'accepted', 'rejected', 'completed', 'closed'];

    public function __construct(
        private readonly \PDO $pdo,
        private readonly ApplicationRepository $applications,
        private readonly ContentSanitizer $sanitizer,
        private readonly BanService $bans
    ) {
    }

    /** @param array<string,mixed> $data */
    public function saveForm(?int $id, int $actorUserId, array $data): int
    {
        $name = trim((string) ($data['name'] ?? ''));
        $slug = $this->slug((string) ($data['slug'] ?? ''));
        $status = strtolower(trim((string) ($data['status'] ?? 'draft')));
        if (mb_strlen($name) < 3 || mb_strlen($name) > 160 || $slug === '') {
            throw new \InvalidArgumentException('Valid application form name and slug are required.');
        }
        if (!in_array($status, self::FORM_STATUSES, true)) {
            throw new \InvalidArgumentException('Invalid application form status.');
        }

        return $this->applications->saveForm($id, $actorUserId, [
            'name' => $name,
            'slug' => $slug,
            'description' => $this->nullableText($data['description'] ?? null, 1000),
            'status' => $status,
            'allow_multiple' => (bool) ($data['allow_multiple'] ?? false),
        ]);
    }

    /** @param array<string,mixed> $data */
    public function saveQuestion(?int $id, array $data): int
    {
        $formId = (int) ($data['form_id'] ?? 0);
        if ($this->applications->formById($formId) === null) {
            throw new \InvalidArgumentException('Application form is required.');
        }
        $key = strtolower(trim((string) ($data['question_key'] ?? '')));
        $key = (string) preg_replace('/[^a-z0-9_]+/', '_', $key);
        $key = trim($key, '_');
        $label = trim((string) ($data['label'] ?? ''));
        $type = strtolower(trim((string) ($data['question_type'] ?? 'text')));
        if ($key === '' || strlen($key) > 80 || mb_strlen($label) < 2 || mb_strlen($label) > 190) {
            throw new \InvalidArgumentException('Question key and label are required.');
        }
        if (!in_array($type, self::QUESTION_TYPES, true)) {
            throw new \InvalidArgumentException('Invalid application question type.');
        }

        $options = null;
        if (in_array($type, ['select', 'radio'], true)) {
            $raw = is_scalar($data['options'] ?? null) ? (string) $data['options'] : '';
            $options = array_values(array_unique(array_filter(array_map(
                static fn(string $value): string => trim($value),
                preg_split('/[\r\n,]+/', $raw) ?: []
            ), static fn(string $value): bool => $value !== '')));
            if (count($options) < 2 || count($options) > 50) {
                throw new \InvalidArgumentException('Select/radio questions require 2-50 options.');
            }
        }

        return $this->applications->saveQuestion($id, [
            'form_id' => $formId,
            'question_key' => $key,
            'label' => $label,
            'help_text' => $this->nullableText($data['help_text'] ?? null, 500),
            'question_type' => $type,
            'options' => $options,
            'is_required' => (bool) ($data['is_required'] ?? false),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => (bool) ($data['is_active'] ?? false),
        ]);
    }

    /** @param array<string,mixed> $answers */
    public function submit(int $userId, int $formId, array $answers): int
    {
        if ($this->bans->activeBan($userId) !== null) {
            throw new ApplicationAccessException('Banned accounts cannot submit applications.');
        }

        $this->pdo->beginTransaction();
        try {
            $form = $this->applications->formById($formId, true);
            if ($form === null || (string) $form['status'] !== 'open') {
                throw new ApplicationAccessException('This application form is not accepting submissions.');
            }
            if ((int) $form['allow_multiple'] !== 1 && $this->applications->hasBlockingSubmission($formId, $userId)) {
                throw new ApplicationAccessException('You already have an active submission for this form.');
            }

            $questions = $this->applications->questions($formId, true);
            if ($questions === []) {
                throw new \RuntimeException('Application form has no active questions.');
            }

            $normalized = [];
            foreach ($questions as $question) {
                $key = (string) $question['question_key'];
                $type = (string) $question['question_type'];
                $value = $answers[$key] ?? null;
                $options = $this->decodeOptions($question['options'] ?? null);
                $answer = $this->normalizeAnswer($value, $type, $options);
                if ((int) $question['is_required'] === 1 && $this->emptyAnswer($answer)) {
                    throw new \InvalidArgumentException((string) $question['label'] . ' is required.');
                }
                $normalized[] = [$question, $options, $answer];
            }

            $submissionId = $this->applications->createSubmission($formId, $userId, (string) $form['name']);
            foreach ($normalized as [$question, $options, $answer]) {
                $this->applications->addAnswer(
                    $submissionId,
                    (int) $question['id'],
                    (string) $question['question_key'],
                    (string) $question['label'],
                    (string) $question['question_type'],
                    $options,
                    $answer
                );
            }
            $this->pdo->commit();
            return $submissionId;
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    /** @return array<string,mixed> */
    public function ownerSubmission(int $userId, int $submissionId): array
    {
        $submission = $this->requiredSubmission($submissionId);
        if ((int) $submission['user_id'] !== $userId) {
            throw new ApplicationAccessException('You cannot access this application submission.');
        }
        return $submission;
    }

    public function userReply(int $userId, int $submissionId, string $bodyHtml): int
    {
        $submission = $this->ownerSubmission($userId, $submissionId);
        if (in_array((string) $submission['status'], ['completed', 'closed'], true)) {
            throw new ApplicationAccessException('Completed applications cannot receive replies.');
        }
        return $this->applications->addReply(
            $submissionId,
            $userId,
            $this->cleanBody($bodyHtml),
            false
        );
    }

    public function staffReview(int $staffUserId, int $submissionId, string $status, ?string $replyHtml): void
    {
        if (!in_array($status, self::REVIEW_STATUSES, true)) {
            throw new \InvalidArgumentException('Invalid application review status.');
        }
        $this->pdo->beginTransaction();
        try {
            $submission = $this->applications->submissionById($submissionId, true);
            if ($submission === null) {
                throw new \InvalidArgumentException('Application submission not found.');
            }
            $this->applications->review($submissionId, $staffUserId, $status);
            $reply = trim((string) $replyHtml);
            if ($reply !== '') {
                $this->applications->addReply($submissionId, $staffUserId, $this->cleanBody($reply), true);
            }
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    /** @return list<string>|null */
    private function decodeOptions(mixed $value): ?array
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }
        $decoded = json_decode((string) $value, true, 16, JSON_THROW_ON_ERROR);
        if (!is_array($decoded)) {
            return null;
        }
        return array_values(array_filter($decoded, 'is_string'));
    }

    /**
     * @param list<string>|null $options
     */
    private function normalizeAnswer(mixed $value, string $type, ?array $options): string|bool
    {
        if ($type === 'checkbox') {
            return in_array($value, [1, '1', true, 'on', 'yes'], true);
        }

        if (is_array($value)) {
            $value = '';
        }
        $text = trim(is_scalar($value) ? (string) $value : '');
        if (mb_strlen($text) > 5000) {
            throw new \InvalidArgumentException('Application answer is too long.');
        }
        if (in_array($type, ['select', 'radio'], true) && $text !== '') {
            if ($options === null || !in_array($text, $options, true)) {
                throw new \InvalidArgumentException('Application answer is not one of the allowed options.');
            }
        }
        return $text;
    }

    /** @param list<string>|string|bool $answer */
    private function emptyAnswer(array|string|bool $answer): bool
    {
        if (is_bool($answer)) {
            return !$answer;
        }
        if (is_array($answer)) {
            return $answer === [];
        }
        return trim($answer) === '';
    }

    private function cleanBody(string $html): string
    {
        $clean = $this->sanitizer->sanitize($html);
        $plain = $this->sanitizer->plainText($clean);
        if (mb_strlen($plain) < 2 || mb_strlen($plain) > 10000) {
            throw new \InvalidArgumentException('Reply must be 2-10000 characters.');
        }
        return $clean;
    }

    /** @return array<string,mixed> */
    private function requiredSubmission(int $id): array
    {
        $submission = $this->applications->submissionById($id);
        if ($submission === null) {
            throw new \InvalidArgumentException('Application submission not found.');
        }
        return $submission;
    }

    private function slug(string $value): string
    {
        $value = mb_strtolower(trim($value));
        $value = strtr($value, ['ç'=>'c','ğ'=>'g','ı'=>'i','ö'=>'o','ş'=>'s','ü'=>'u']);
        $value = (string) preg_replace('/[^a-z0-9]+/', '-', $value);
        return trim($value, '-');
    }

    private function nullableText(mixed $value, int $max): ?string
    {
        if (!is_scalar($value)) {
            return null;
        }
        $text = trim((string) $value);
        return $text === '' ? null : mb_substr($text, 0, $max);
    }
}
