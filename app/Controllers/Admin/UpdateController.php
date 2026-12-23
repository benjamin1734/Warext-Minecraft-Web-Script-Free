<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Controllers\Admin;

use Warext\MinecraftWeb\Auth\AuthService;
use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;
use Warext\MinecraftWeb\Repositories\UpdateRepository;
use Warext\MinecraftWeb\Security\Csrf;
use Warext\MinecraftWeb\Services\AuditService;
use Warext\MinecraftWeb\Services\Update\BackupManager;
use Warext\MinecraftWeb\Services\Update\UpdateManager;
use Warext\MinecraftWeb\View\ViewRenderer;

final class UpdateController
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly UpdateManager $updates,
        private readonly BackupManager $backups,
        private readonly UpdateRepository $history,
        private readonly AuditService $audit,
        private readonly ViewRenderer $views,
        private readonly Csrf $csrf,
        private readonly string $version
    ) {
    }

    /** @param array<string,string> $params */
    public function index(Request $request, array $params = []): Response
    {
        $result = trim((string) $request->query('result', ''));
        $message = match ($result) {
            'applied' => 'Güncelleme başarıyla uygulandı.',
            'rolled-back' => 'Güncelleme snapshot üzerinden geri alındı.',
            default => null,
        };

        return $this->render($message, null);
    }

    /** @param array<string,string> $params */
    public function createBackup(Request $request, array $params = []): Response
    {
        try {
            $backup = $this->backups->createManualBackup();
            $this->audit->record(
                $this->actorId(),
                'backup.create',
                'backup',
                $backup['name'],
                $request->ip(),
                $request->userAgent(),
                null,
                [
                    'sha256' => $backup['sha256'],
                    'size' => $backup['size'],
                    'kind' => 'manual',
                ]
            );

            return $this->render('Manuel backup oluşturuldu: ' . $backup['name'], null);
        } catch (\Throwable $exception) {
            return $this->render(null, $exception->getMessage(), 422);
        }
    }

    /** @param array<string,string> $params */
    public function stage(Request $request, array $params = []): Response
    {
        $upload = $request->file('update_zip');
        if (!is_array($upload)) {
            return $this->render(null, 'UPDATE ZIP seçilmedi.', 422);
        }

        try {
            $row = $this->updates->stageUpload($upload, $this->actorId());
            $this->audit->record(
                $this->actorId(),
                'update.stage',
                'update',
                (string) $row['id'],
                $request->ip(),
                $request->userAgent(),
                null,
                [
                    'from' => (string) $row['from_version'],
                    'to' => (string) $row['to_version'],
                    'package_sha256' => (string) $row['package_sha256'],
                ]
            );

            return $this->render(
                'Güncelleme staging alanına alındı: '
                . (string) $row['from_version'] . ' → ' . (string) $row['to_version'],
                null
            );
        } catch (\Throwable $exception) {
            return $this->render(null, $exception->getMessage(), 422);
        }
    }

    /** @param array<string,string> $params */
    public function apply(Request $request, array $params = []): Response
    {
        $id = $this->id($params);
        try {
            $row = $this->updates->apply($id);
            $this->audit->record(
                $this->actorId(),
                'update.apply',
                'update',
                (string) $id,
                $request->ip(),
                $request->userAgent(),
                null,
                [
                    'from' => (string) $row['from_version'],
                    'to' => (string) $row['to_version'],
                    'status' => (string) $row['status'],
                ]
            );

            return Response::redirect('/admin/updates?result=applied');
        } catch (\Throwable $exception) {
            $this->audit->record(
                $this->auth->currentUserId(),
                'update.apply_failed',
                'update',
                (string) $id,
                $request->ip(),
                $request->userAgent(),
                null,
                ['error' => mb_substr($exception->getMessage(), 0, 300)]
            );
            return $this->render(null, $exception->getMessage(), 422);
        }
    }

    /** @param array<string,string> $params */
    public function rollback(Request $request, array $params = []): Response
    {
        $id = $this->id($params);
        try {
            $this->updates->rollback($id);
            $this->audit->record(
                $this->actorId(),
                'update.rollback',
                'update',
                (string) $id,
                $request->ip(),
                $request->userAgent()
            );

            return Response::redirect('/admin/updates?result=rolled-back');
        } catch (\Throwable $exception) {
            return $this->render(null, $exception->getMessage(), 422);
        }
    }

    private function render(
        ?string $message,
        ?string $error,
        int $status = 200
    ): Response {
        $history = [];
        foreach ($this->history->recent(50) as $row) {
            $manifest = json_decode((string) ($row['manifest_json'] ?? ''), true);
            $history[] = [
                'id' => (int) $row['id'],
                'public_id' => (string) $row['public_id'],
                'from_version' => (string) $row['from_version'],
                'to_version' => (string) $row['to_version'],
                'status' => (string) $row['status'],
                'package_name' => (string) $row['package_name'],
                'package_sha256' => (string) $row['package_sha256'],
                'actor_username' => $row['actor_username'] ?? null,
                'staged_at' => (string) $row['staged_at'],
                'started_at' => $row['started_at'] ?? null,
                'completed_at' => $row['completed_at'] ?? null,
                'rolled_back_at' => $row['rolled_back_at'] ?? null,
                'error_message' => $row['error_message'] ?? null,
                'file_count' => is_array($manifest['files'] ?? null)
                    ? count($manifest['files'])
                    : 0,
                'migration_count' => is_array($manifest['migrations'] ?? null)
                    ? count($manifest['migrations'])
                    : 0,
            ];
        }

        return Response::html(
            $this->views->adminPage('admin.updates.index', [
                'pageTitle' => 'Backup ve Güncellemeler',
                'csrf' => $this->csrf->token(),
                'version' => $this->version,
                'history' => $history,
                'backups' => $this->backups->listBackups(30),
                'message' => $message,
                'error' => $error,
            ]),
            $status
        );
    }

    /** @param array<string,string> $params */
    private function id(array $params): int
    {
        $raw = $params['id'] ?? '';
        if (!ctype_digit($raw) || (int) $raw <= 0) {
            throw new \InvalidArgumentException('Update ID is invalid.');
        }

        return (int) $raw;
    }

    private function actorId(): int
    {
        $id = $this->auth->currentUserId();
        if ($id === null) {
            throw new \RuntimeException('Administrator session is required.');
        }

        return $id;
    }
}
