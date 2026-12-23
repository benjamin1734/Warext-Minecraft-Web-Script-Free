<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20261113_000069_seed_member_application_form';
    }

    public function up(PDO $pdo): void
    {
        $pdo->prepare(
            'INSERT IGNORE INTO application_forms
                (name, slug, description, status, allow_multiple, created_by_user_id)
             VALUES (?, ?, ?, ?, 0, NULL)'
        )->execute([
            'Yetkili başvurusu',
            'yetkili-basvurusu',
            'Topluluğa katkı sağlamak isteyen oyuncular için başvuru.',
            'open',
        ]);

        $form = $pdo->prepare(
            'SELECT id, status FROM application_forms WHERE slug = ? LIMIT 1'
        );
        $form->execute(['yetkili-basvurusu']);
        $row = $form->fetch(PDO::FETCH_ASSOC);
        if (!is_array($row)) {
            return;
        }

        $formId = (int) $row['id'];
        if ((string) $row['status'] === 'published') {
            $pdo->prepare(
                "UPDATE application_forms SET status = 'open' WHERE id = ? AND status = 'published'"
            )->execute([$formId]);
        }

        $question = $pdo->prepare(
            'INSERT IGNORE INTO application_questions
                (form_id, question_key, label, help_text, question_type, is_required, sort_order)
             VALUES (?, ?, ?, ?, ?, 1, ?)'
        );
        foreach ([
            [
                'experience',
                'Kendinden ve deneyiminden bahset',
                'Topluluk veya oyun sunucusu deneyimini kısaca anlat.',
                1,
            ],
            [
                'motivation',
                'Neden başvuruyorsun?',
                'Ekibe nasıl katkı sağlayabileceğini anlat.',
                2,
            ],
        ] as [$key, $label, $helpText, $sortOrder]) {
            $question->execute([
                $formId,
                $key,
                $label,
                $helpText,
                'textarea',
                $sortOrder,
            ]);
        }
    }
};
