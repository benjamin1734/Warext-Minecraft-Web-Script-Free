<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Repositories;

final class ApplicationRepository
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    /** @return list<array<string,mixed>> */
    public function forms(bool $publicOnly = false): array
    {
        return $this->rows(
            'SELECT f.*,
                    (SELECT COUNT(*) FROM application_questions q WHERE q.form_id = f.id AND q.is_active = 1) AS question_count,
                    (SELECT COUNT(*) FROM application_submissions s WHERE s.form_id = f.id) AS submission_count
             FROM application_forms f'
            . ($publicOnly ? " WHERE f.status = 'open'" : '')
            . ' ORDER BY f.name ASC, f.id ASC'
        );
    }

    /** @return array<string,mixed>|null */
    public function formBySlug(string $slug, bool $publicOnly = false): ?array
    {
        return $this->one(
            'SELECT * FROM application_forms WHERE slug = ?'
            . ($publicOnly ? " AND status = 'open'" : '')
            . ' LIMIT 1',
            [$slug]
        );
    }

    /** @return array<string,mixed>|null */
    public function formById(int $id, bool $lock = false): ?array
    {
        return $this->one(
            'SELECT * FROM application_forms WHERE id = ? LIMIT 1' . ($lock ? ' FOR UPDATE' : ''),
            [$id]
        );
    }

    /** @param array<string,mixed> $data */
    public function saveForm(?int $id, int $actorUserId, array $data): int
    {
        if ($id === null) {
            $s = $this->pdo->prepare(
                'INSERT INTO application_forms
                    (name, slug, description, status, allow_multiple, created_by_user_id)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $s->execute([
                $data['name'], $data['slug'], $data['description'], $data['status'],
                $data['allow_multiple'] ? 1 : 0, $actorUserId,
            ]);
            return (int) $this->pdo->lastInsertId();
        }

        $s = $this->pdo->prepare(
            'UPDATE application_forms
             SET name = ?, slug = ?, description = ?, status = ?, allow_multiple = ?,
                 updated_at = UTC_TIMESTAMP()
             WHERE id = ?'
        );
        $s->execute([
            $data['name'], $data['slug'], $data['description'], $data['status'],
            $data['allow_multiple'] ? 1 : 0, $id,
        ]);
        return $id;
    }

    /** @return list<array<string,mixed>> */
    public function questions(int $formId, bool $activeOnly = false): array
    {
        $s = $this->pdo->prepare(
            'SELECT * FROM application_questions WHERE form_id = ?'
            . ($activeOnly ? ' AND is_active = 1' : '')
            . ' ORDER BY sort_order ASC, id ASC'
        );
        $s->execute([$formId]);
        return $this->fetchedRows($s);
    }

    /** @return array<string,mixed>|null */
    public function questionById(int $id): ?array
    {
        return $this->one('SELECT * FROM application_questions WHERE id = ? LIMIT 1', [$id]);
    }

    /** @param array<string,mixed> $data */
    public function saveQuestion(?int $id, array $data): int
    {
        $options = $data['options'] !== null
            ? json_encode($data['options'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)
            : null;
        if ($id === null) {
            $s = $this->pdo->prepare(
                'INSERT INTO application_questions
                    (form_id, question_key, label, help_text, question_type, options,
                     is_required, sort_order, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $s->execute([
                $data['form_id'], $data['question_key'], $data['label'], $data['help_text'],
                $data['question_type'], $options, $data['is_required'] ? 1 : 0,
                $data['sort_order'], $data['is_active'] ? 1 : 0,
            ]);
            return (int) $this->pdo->lastInsertId();
        }

        $s = $this->pdo->prepare(
            'UPDATE application_questions
             SET form_id = ?, question_key = ?, label = ?, help_text = ?, question_type = ?,
                 options = ?, is_required = ?, sort_order = ?, is_active = ?,
                 updated_at = UTC_TIMESTAMP()
             WHERE id = ?'
        );
        $s->execute([
            $data['form_id'], $data['question_key'], $data['label'], $data['help_text'],
            $data['question_type'], $options, $data['is_required'] ? 1 : 0,
            $data['sort_order'], $data['is_active'] ? 1 : 0, $id,
        ]);
        return $id;
    }

    public function hasBlockingSubmission(int $formId, int $userId): bool
    {
        $s = $this->pdo->prepare(
            "SELECT 1 FROM application_submissions
             WHERE form_id = ? AND user_id = ?
               AND status IN ('submitted', 'in_review', 'accepted')
             LIMIT 1"
        );
        $s->execute([$formId, $userId]);
        return $s->fetchColumn() !== false;
    }

    public function createSubmission(int $formId, int $userId, string $formName): int
    {
        $publicId = strtoupper(substr(bin2hex(random_bytes(16)), 0, 26));
        $s = $this->pdo->prepare(
            "INSERT INTO application_submissions
                (public_id, form_id, user_id, form_name_snapshot, status)
             VALUES (?, ?, ?, ?, 'submitted')"
        );
        $s->execute([$publicId, $formId, $userId, $formName]);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @param list<string>|null $options
     * @param list<string>|string|bool $answer
     */
    public function addAnswer(
        int $submissionId,
        int $questionId,
        string $key,
        string $label,
        string $type,
        ?array $options,
        array|string|bool $answer
    ): void {
        $s = $this->pdo->prepare(
            'INSERT INTO application_answers
                (submission_id, question_id, question_key_snapshot, question_label_snapshot,
                 question_type_snapshot, options_snapshot, answer_json)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $s->execute([
            $submissionId,
            $questionId,
            $key,
            $label,
            $type,
            $options !== null
                ? json_encode($options, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)
                : null,
            json_encode($answer, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
        ]);
    }

    /** @return list<array<string,mixed>> */
    public function submissionsForUser(int $userId): array
    {
        $s = $this->pdo->prepare(
            'SELECT s.*, f.slug AS form_slug, f.description AS form_description
             FROM application_submissions s
             JOIN application_forms f ON f.id = s.form_id
             WHERE s.user_id = ?
             ORDER BY s.id DESC LIMIT 200'
        );
        $s->execute([$userId]);
        return $this->fetchedRows($s);
    }

    /** @return list<array<string,mixed>> */
    public function allSubmissions(): array
    {
        return $this->rows(
            'SELECT s.*, u.username, f.name AS current_form_name
             FROM application_submissions s
             JOIN users u ON u.id = s.user_id
             JOIN application_forms f ON f.id = s.form_id
             ORDER BY
                CASE s.status
                    WHEN "submitted" THEN 1
                    WHEN "in_review" THEN 2
                    ELSE 3
                END,
                s.id DESC
             LIMIT 300'
        );
    }

    /** @return array<string,mixed>|null */
    public function submissionById(int $id, bool $lock = false): ?array
    {
        return $this->one(
            'SELECT s.*, u.username, f.slug AS form_slug
             FROM application_submissions s
             JOIN users u ON u.id = s.user_id
             JOIN application_forms f ON f.id = s.form_id
             WHERE s.id = ? LIMIT 1' . ($lock ? ' FOR UPDATE' : ''),
            [$id]
        );
    }

    /** @return list<array<string,mixed>> */
    public function answers(int $submissionId): array
    {
        $s = $this->pdo->prepare(
            'SELECT * FROM application_answers WHERE submission_id = ? ORDER BY id ASC'
        );
        $s->execute([$submissionId]);
        return $this->fetchedRows($s);
    }

    /** @return list<array<string,mixed>> */
    public function replies(int $submissionId): array
    {
        $s = $this->pdo->prepare(
            'SELECT r.*, u.username
             FROM application_replies r
             JOIN users u ON u.id = r.author_user_id
             WHERE r.submission_id = ?
             ORDER BY r.id ASC'
        );
        $s->execute([$submissionId]);
        return $this->fetchedRows($s);
    }

    public function addReply(int $submissionId, int $authorUserId, string $bodyHtml, bool $staff): int
    {
        $s = $this->pdo->prepare(
            'INSERT INTO application_replies (submission_id, author_user_id, body_html, is_staff)
             VALUES (?, ?, ?, ?)'
        );
        $s->execute([$submissionId, $authorUserId, $bodyHtml, $staff ? 1 : 0]);
        return (int) $this->pdo->lastInsertId();
    }

    public function review(int $submissionId, int $reviewerUserId, string $status): void
    {
        $s = $this->pdo->prepare(
            'UPDATE application_submissions
             SET status = ?, reviewer_user_id = ?, reviewed_at = UTC_TIMESTAMP(),
                 updated_at = UTC_TIMESTAMP()
             WHERE id = ?'
        );
        $s->execute([$status, $reviewerUserId, $submissionId]);
    }

    /**
     * @param list<mixed> $params
     * @return array<string,mixed>|null
     */
    private function one(string $sql, array $params = []): ?array
    {
        $s = $this->pdo->prepare($sql);
        $s->execute($params);
        $row = $s->fetch();
        return is_array($row) ? $row : null;
    }

    /** @return list<array<string,mixed>> */
    private function rows(string $sql): array
    {
        return array_values(array_filter($this->pdo->query($sql)->fetchAll(), 'is_array'));
    }

    /** @return list<array<string,mixed>> */
    private function fetchedRows(\PDOStatement $statement): array
    {
        return array_values(array_filter($statement->fetchAll(), 'is_array'));
    }
}
