<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20260927_000014_applications';
    }

    public function up(PDO $pdo): void
    {
        foreach ([
            "CREATE TABLE IF NOT EXISTS application_forms (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(160) NOT NULL,
                slug VARCHAR(160) NOT NULL UNIQUE,
                description VARCHAR(1000) NULL,
                status VARCHAR(24) NOT NULL DEFAULT 'draft',
                allow_multiple TINYINT(1) NOT NULL DEFAULT 0,
                created_by_user_id BIGINT UNSIGNED NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                CONSTRAINT fk_application_forms_creator
                    FOREIGN KEY (created_by_user_id) REFERENCES users(id) ON DELETE SET NULL,
                INDEX idx_application_forms_public (status, name, id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS application_questions (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                form_id BIGINT UNSIGNED NOT NULL,
                question_key VARCHAR(80) NOT NULL,
                label VARCHAR(190) NOT NULL,
                help_text VARCHAR(500) NULL,
                question_type VARCHAR(24) NOT NULL DEFAULT 'text',
                options JSON NULL,
                is_required TINYINT(1) NOT NULL DEFAULT 0,
                sort_order INT NOT NULL DEFAULT 0,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                CONSTRAINT fk_application_questions_form
                    FOREIGN KEY (form_id) REFERENCES application_forms(id) ON DELETE CASCADE,
                UNIQUE KEY uq_application_question_key (form_id, question_key),
                INDEX idx_application_questions_form (form_id, is_active, sort_order, id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS application_submissions (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                public_id CHAR(26) NOT NULL UNIQUE,
                form_id BIGINT UNSIGNED NOT NULL,
                user_id BIGINT UNSIGNED NOT NULL,
                form_name_snapshot VARCHAR(160) NOT NULL,
                status VARCHAR(24) NOT NULL DEFAULT 'submitted',
                reviewer_user_id BIGINT UNSIGNED NULL,
                submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                reviewed_at DATETIME NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                CONSTRAINT fk_application_submissions_form
                    FOREIGN KEY (form_id) REFERENCES application_forms(id) ON DELETE RESTRICT,
                CONSTRAINT fk_application_submissions_user
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
                CONSTRAINT fk_application_submissions_reviewer
                    FOREIGN KEY (reviewer_user_id) REFERENCES users(id) ON DELETE SET NULL,
                INDEX idx_application_submissions_user (user_id, created_at, id),
                INDEX idx_application_submissions_queue (status, created_at, id),
                INDEX idx_application_submissions_form_user (form_id, user_id, status, id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS application_answers (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                submission_id BIGINT UNSIGNED NOT NULL,
                question_id BIGINT UNSIGNED NULL,
                question_key_snapshot VARCHAR(80) NOT NULL,
                question_label_snapshot VARCHAR(190) NOT NULL,
                question_type_snapshot VARCHAR(24) NOT NULL,
                options_snapshot JSON NULL,
                answer_json JSON NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT fk_application_answers_submission
                    FOREIGN KEY (submission_id) REFERENCES application_submissions(id) ON DELETE CASCADE,
                CONSTRAINT fk_application_answers_question
                    FOREIGN KEY (question_id) REFERENCES application_questions(id) ON DELETE SET NULL,
                UNIQUE KEY uq_application_answer_snapshot (submission_id, question_key_snapshot),
                INDEX idx_application_answers_submission (submission_id, id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS application_replies (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                submission_id BIGINT UNSIGNED NOT NULL,
                author_user_id BIGINT UNSIGNED NOT NULL,
                body_html MEDIUMTEXT NOT NULL,
                is_staff TINYINT(1) NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT fk_application_replies_submission
                    FOREIGN KEY (submission_id) REFERENCES application_submissions(id) ON DELETE CASCADE,
                CONSTRAINT fk_application_replies_author
                    FOREIGN KEY (author_user_id) REFERENCES users(id) ON DELETE RESTRICT,
                INDEX idx_application_replies_submission (submission_id, id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        ] as $sql) {
            $pdo->exec($sql);
        }

        $permission = $pdo->prepare(
            'INSERT IGNORE INTO permissions (permission_key, description) VALUES (?, ?)'
        );
        $permission->execute([
            'applications.manage',
            'Manage application forms, questions and staff review workflow.',
        ]);

        $pdo->exec(
            "INSERT IGNORE INTO role_permissions (role_id, permission_id)
             SELECT r.id, p.id
             FROM roles r
             JOIN permissions p ON p.permission_key = 'applications.manage'
             WHERE r.role_key = 'administrator'"
        );
    }
};
