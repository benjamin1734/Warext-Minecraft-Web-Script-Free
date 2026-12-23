<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Controllers\Admin;

use Warext\MinecraftWeb\Auth\AuthService;
use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;
use Warext\MinecraftWeb\Security\Csrf;
use Warext\MinecraftWeb\Services\Admin\AdminOperationsService;
use Warext\MinecraftWeb\View\ViewRenderer;

final class SystemController
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly AdminOperationsService $operations,
        private readonly ViewRenderer $views,
        private readonly Csrf $csrf
    ) {
    }

    /** @param array<string,string> $params */
    public function audit(Request $request, array $params = []): Response
    {
        $q = trim((string) $request->query('q', ''));
        $action = trim((string) $request->query('action', ''));
        $actor = trim((string) $request->query('actor', ''));

        return Response::html($this->views->adminPage('admin.system.audit', [
            'pageTitle' => 'Audit Kayıtları',
            'rows' => $this->operations->audit($q, $action, $actor),
            'q' => $q,
            'action' => $action,
            'actor' => $actor,
        ]));
    }

    /** @param array<string,string> $params */
    public function logs(Request $request, array $params = []): Response
    {
        $q = trim((string) $request->query('q', ''));
        $level = strtoupper(trim((string) $request->query('level', '')));

        return Response::html($this->views->adminPage('admin.system.logs', [
            'pageTitle' => 'Uygulama Logları',
            'rows' => $this->operations->logs($q, $level),
            'q' => $q,
            'level' => $level,
        ]));
    }

    /** @param array<string,string> $params */
    public function health(Request $request, array $params = []): Response
    {
        return Response::html($this->views->adminPage('admin.system.health', [
            'pageTitle' => 'Sistem Sağlığı',
            'health' => $this->operations->health(),
            'crudQa' => $this->operations->crudQa(),
        ]));
    }

    /** @param array<string,string> $params */
    public function settings(Request $request, array $params = []): Response
    {
        return $this->renderSettings(null, null);
    }

    /** @param array<string,string> $params */
    public function saveSettings(Request $request, array $params = []): Response
    {
        try {
            $this->operations->saveSettings(
                $request->allBody(),
                $this->actorId(),
                $request->ip(),
                $request->userAgent()
            );
            return $this->renderSettings('Ayarlar kaydedildi.', null);
        } catch (\InvalidArgumentException $exception) {
            return $this->renderSettings(null, $exception->getMessage(), 422);
        }
    }

    /** @param array<string,string> $params */
    public function setModule(Request $request, array $params = []): Response
    {
        try {
            $this->operations->setModule(
                (string) $request->body('module_key', ''),
                (string) $request->body('enabled', '0') === '1',
                $this->actorId(),
                $request->ip(),
                $request->userAgent()
            );
            return $this->renderSettings('Modül ayarı güncellendi.', null);
        } catch (\InvalidArgumentException $exception) {
            return $this->renderSettings(null, $exception->getMessage(), 422);
        }
    }

    /** @param array<string,string> $params */
    public function themes(Request $request, array $params = []): Response
    {
        $selected = trim((string) $request->query('theme', ''));
        return $this->renderThemes(null, null, 200, $selected !== '' ? $selected : null);
    }

    /** @param array<string,string> $params */
    public function saveTheme(Request $request, array $params = []): Response
    {
        $raw = $request->body('tokens', []);
        $tokens = is_array($raw) ? $raw : [];

        try {
            $this->operations->saveTheme(
                trim((string) $request->body('theme_key', '')),
                $tokens,
                (string) $request->body('make_current', '0') === '1',
                $this->actorId(),
                $request->ip(),
                $request->userAgent()
            );
            return $this->renderThemes('Tema ayarları kaydedildi.', null);
        } catch (\InvalidArgumentException $exception) {
            return $this->renderThemes(null, $exception->getMessage(), 422);
        }
    }

    /** @param array<string,string> $params */
    public function saveThemeDraft(Request $request, array $params = []): Response
    {
        $key = $this->themeKey($params['key'] ?? '');
        $raw = $request->body('settings', []);
        $settings = is_array($raw) ? $raw : [];
        try {
            $values = $this->operations->saveThemeDraft(
                $key,
                $settings,
                $this->actorId(),
                $request->ip(),
                $request->userAgent()
            );
            return $this->renderThemes(
                count($values) . ' taslak tema ayarı kaydedildi.',
                null,
                200,
                $key
            );
        } catch (\Throwable $exception) {
            return $this->renderThemes(null, $exception->getMessage(), 422, $key);
        }
    }

    /** @param array<string,string> $params */
    public function previewThemeDraft(Request $request, array $params = []): Response
    {
        $key = $this->themeKey($params['key'] ?? '');
        $raw = $request->body('settings', []);
        $settings = is_array($raw) ? $raw : [];
        try {
            $this->operations->previewThemeDraft(
                $key,
                $settings,
                $this->actorId(),
                $request->ip(),
                $request->userAgent()
            );
            return $this->renderThemes(
                'Taslak kaydedildi ve yalnız bu yönetici oturumunda public önizleme etkinleştirildi.',
                null,
                200,
                $key
            );
        } catch (\Throwable $exception) {
            return $this->renderThemes(null, $exception->getMessage(), 422, $key);
        }
    }

    /** @param array<string,string> $params */
    public function publishThemeDraft(Request $request, array $params = []): Response
    {
        $key = $this->themeKey($params['key'] ?? '');
        try {
            $count = $this->operations->publishThemeDraft(
                $key,
                $this->actorId(),
                $request->ip(),
                $request->userAgent()
            );
            return $this->renderThemes(
                $count > 0 ? $count . ' tema ayarı yayınlandı.' : 'Yayınlanacak taslak değişiklik yok.',
                null,
                200,
                $key
            );
        } catch (\Throwable $exception) {
            return $this->renderThemes(null, $exception->getMessage(), 422, $key);
        }
    }

    /** @param array<string,string> $params */
    public function revertThemeDraft(Request $request, array $params = []): Response
    {
        $key = $this->themeKey($params['key'] ?? '');
        try {
            $count = $this->operations->revertThemeDraft(
                $key,
                $this->actorId(),
                $request->ip(),
                $request->userAgent()
            );
            return $this->renderThemes(
                $count > 0 ? 'Taslak değişiklikler geri alındı.' : 'Geri alınacak taslak değişiklik yok.',
                null,
                200,
                $key
            );
        } catch (\Throwable $exception) {
            return $this->renderThemes(null, $exception->getMessage(), 422, $key);
        }
    }

    /** @param array<string,string> $params */
    public function resetThemeStudioSettings(Request $request, array $params = []): Response
    {
        $key = $this->themeKey($params['key'] ?? '');
        try {
            $this->operations->resetThemeStudioSettings(
                $key,
                $this->actorId(),
                $request->ip(),
                $request->userAgent()
            );
            return $this->renderThemes(
                'Tema ayarları paket varsayılanlarına döndürüldü.',
                null,
                200,
                $key
            );
        } catch (\Throwable $exception) {
            return $this->renderThemes(null, $exception->getMessage(), 422, $key);
        }
    }

    /** @param array<string,string> $params */
    public function activateTheme(Request $request, array $params = []): Response
    {
        $key = $this->themeKey($params['key'] ?? '');
        try {
            $this->operations->activateTheme(
                $key,
                $this->actorId(),
                $request->ip(),
                $request->userAgent()
            );
            return $this->renderThemes('Aktif tema değiştirildi: ' . $key . '.', null, 200, $key);
        } catch (\Throwable $exception) {
            return $this->renderThemes(null, $exception->getMessage(), 422, $key);
        }
    }

    /** @param array<string,string> $params */
    public function themePreviewImage(Request $request, array $params = []): Response
    {
        $key = $this->themeKey($params['key'] ?? '');
        $asset = $this->operations->themePreviewAsset($key);
        if ($asset === null || !is_file($asset['path'])) {
            throw new \Warext\MinecraftWeb\Http\HttpException(
                404,
                'Theme preview image not found.',
                'theme_preview_not_found'
            );
        }
        $payload = file_get_contents($asset['path']);
        if (!is_string($payload)) {
            throw new \RuntimeException('Theme preview image could not be read.');
        }

        return new Response($payload, 200, [
            'Content-Type' => $asset['mime'],
            'Content-Length' => (string) strlen($payload),
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self' data:; style-src 'unsafe-inline'; sandbox",
        ]);
    }

    /** @param array<string,string> $params */
    public function previewTheme(Request $request, array $params = []): Response
    {
        try {
            $this->operations->previewTheme(
                trim((string) $request->body('theme_key', '')),
                $this->actorId(),
                $request->ip(),
                $request->userAgent()
            );
            return $this->renderThemes('Tema önizlemesi etkinleştirildi. Public sayfalar yalnız bu yönetici oturumunda önizleme temasını kullanır.', null);
        } catch (\InvalidArgumentException|\RuntimeException $exception) {
            return $this->renderThemes(null, $exception->getMessage(), 422);
        }
    }

    /** @param array<string,string> $params */
    public function clearThemePreview(Request $request, array $params = []): Response
    {
        try {
            $this->operations->clearThemePreview(
                $this->actorId(),
                $request->ip(),
                $request->userAgent()
            );
            return $this->renderThemes('Tema önizlemesi kapatıldı.', null);
        } catch (\RuntimeException $exception) {
            return $this->renderThemes(null, $exception->getMessage(), 422);
        }
    }

    /** @param array<string,string> $params */
    public function installThemePackage(Request $request, array $params = []): Response
    {
        $upload = $request->file('theme_zip');
        if (!is_array($upload)) {
            return $this->renderThemes(null, 'Tema ZIP paketi seçilmedi.', 422);
        }

        try {
            $result = $this->operations->installThemePackage(
                $upload,
                $this->actorId(),
                $request->ip(),
                $request->userAgent()
            );
            $warning = !empty($result['trusted_php'])
                ? ' Paket PHP view içeriyor; yalnız güvendiğiniz tema kaynaklarını kurun.'
                : '';
            return $this->renderThemes(
                'Tema kuruldu: ' . (string) $result['name']
                . ' v' . (string) $result['version'] . '.' . $warning,
                null
            );
        } catch (\Throwable $exception) {
            return $this->renderThemes(null, $exception->getMessage(), 422);
        }
    }

    /** @param array<string,string> $params */
    public function updateThemePackage(Request $request, array $params = []): Response
    {
        $upload = $request->file('theme_zip');
        if (!is_array($upload)) {
            return $this->renderThemes(null, 'Tema güncelleme ZIP paketi seçilmedi.', 422);
        }

        try {
            $result = $this->operations->updateThemePackage(
                (string) ($params['key'] ?? ''),
                $upload,
                $this->actorId(),
                $request->ip(),
                $request->userAgent()
            );
            return $this->renderThemes(
                'Tema güncellendi: ' . (string) $result['key']
                . ' ' . (string) ($result['from_version'] ?? '')
                . ' → ' . (string) $result['version'] . '.',
                null
            );
        } catch (\Throwable $exception) {
            return $this->renderThemes(null, $exception->getMessage(), 422);
        }
    }

    /** @param array<string,string> $params */
    public function rollbackThemePackage(Request $request, array $params = []): Response
    {
        try {
            $historyId = $this->positiveId($params['id'] ?? '');
            $result = $this->operations->rollbackThemePackage(
                $historyId,
                $this->actorId(),
                $request->ip(),
                $request->userAgent()
            );
            return $this->renderThemes(
                'Tema rollback tamamlandı: ' . (string) $result['key']
                . ' → v' . (string) $result['version'] . '.',
                null
            );
        } catch (\Throwable $exception) {
            return $this->renderThemes(null, $exception->getMessage(), 422);
        }
    }

    /** @param array<string,string> $params */
    public function deleteThemePackage(Request $request, array $params = []): Response
    {
        try {
            $key = (string) ($params['key'] ?? '');
            $this->operations->deleteThemePackage(
                $key,
                $this->actorId(),
                $request->ip(),
                $request->userAgent()
            );
            return $this->renderThemes('Tema kaldırıldı: ' . $key . '.', null);
        } catch (\Throwable $exception) {
            return $this->renderThemes(null, $exception->getMessage(), 422);
        }
    }

    /** @param array<string,string> $params */
    public function permissions(Request $request, array $params = []): Response
    {
        return Response::html($this->views->adminPage('admin.system.permissions', [
            'pageTitle' => 'Permission QA',
            'qa' => $this->operations->permissionQa(),
        ]));
    }

    private function renderSettings(
        ?string $message,
        ?string $error,
        int $status = 200
    ): Response {
        return Response::html($this->views->adminPage('admin.system.settings', [
            'pageTitle' => 'Sistem Ayarları',
            'csrf' => $this->csrf->token(),
            'settings' => $this->operations->editableSettings(),
            'modules' => $this->operations->modules(),
            'message' => $message,
            'error' => $error,
        ]), $status);
    }

    private function renderThemes(
        ?string $message,
        ?string $error,
        int $status = 200,
        ?string $selectedKey = null
    ): Response {
        $themes = $this->operations->themes();
        if ($selectedKey !== null && preg_match('/^[a-z][a-z0-9-]{1,63}$/', $selectedKey) !== 1) {
            $selectedKey = null;
        }

        $selectedTheme = null;
        foreach ($themes as $theme) {
            if (
                ($selectedKey !== null && (string) $theme['key'] === $selectedKey)
                || ($selectedKey === null && !empty($theme['current']))
            ) {
                $selectedTheme = $theme;
                $selectedKey = (string) $theme['key'];
                break;
            }
        }
        if ($selectedTheme === null && $themes !== []) {
            $selectedTheme = $themes[0];
            $selectedKey = (string) $selectedTheme['key'];
        }

        $studio = null;
        if ($selectedKey !== null && !empty($selectedTheme['compatible'])) {
            try {
                $studio = $this->operations->themeStudioState($selectedKey);
            } catch (\Throwable $exception) {
                $error ??= $exception->getMessage();
            }
        }

        return Response::html($this->views->adminPage('admin.system.themes', [
            'pageTitle' => 'Tema Stüdyosu',
            'csrf' => $this->csrf->token(),
            'themes' => $themes,
            'selectedTheme' => $selectedTheme,
            'studio' => $studio,
            'themeHistory' => $this->operations->themeHistory(),
            'message' => $message,
            'error' => $error,
        ]), $status);
    }

    private function themeKey(string $value): string
    {
        $value = trim($value);
        if (preg_match('/^[a-z][a-z0-9-]{1,63}$/', $value) !== 1) {
            throw new \InvalidArgumentException('Theme key is invalid.');
        }
        return $value;
    }

    private function positiveId(string $value): int
    {
        if (!ctype_digit($value) || (int) $value <= 0) {
            throw new \InvalidArgumentException('Theme history ID is invalid.');
        }
        return (int) $value;
    }

    private function actorId(): int
    {
        $id = $this->auth->currentUserId();
        if ($id === null) {
            throw new \RuntimeException('Authenticated administrator is required.');
        }
        return $id;
    }
}
