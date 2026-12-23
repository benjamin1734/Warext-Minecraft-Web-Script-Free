<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Controllers\Web;

use Warext\MinecraftWeb\Auth\AuthService;
use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;

final class EditorMediaController
{
    private const MAX_BYTES = 8 * 1024 * 1024;

    /** @var array<string,string> */
    private const MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];

    public function __construct(
        private readonly AuthService $auth,
        private readonly string $basePath
    ) {
    }

    /** @param array<string,string> $params */
    public function upload(Request $request, array $params = []): Response
    {
        if ($this->auth->currentUserId() === null) {
            return Response::json(['success' => false, 'error' => 'Oturum açman gerekiyor.'], 401);
        }
        if ($this->auth->currentUserBanned()) {
            return Response::json(['success' => false, 'error' => 'Hesabın kısıtlı olduğu için görsel yükleyemezsin.'], 403);
        }

        $now = time();
        $window = array_values(array_filter(
            is_array($_SESSION['_editor_upload_ts'] ?? null) ? $_SESSION['_editor_upload_ts'] : [],
            static fn(mixed $ts): bool => is_int($ts) && ($now - $ts) < 60
        ));
        if (count($window) >= 15) {
            return Response::json(['success' => false, 'error' => 'Çok sık görsel yükledin. Lütfen bir dakika sonra tekrar dene.'], 429);
        }
        $window[] = $now;
        $_SESSION['_editor_upload_ts'] = $window;

        $file = $request->file('image');
        if (!is_array($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return Response::json(['success' => false, 'error' => 'Görsel yüklenemedi. Dosyayı yeniden seç.'], 422);
        }

        $temporaryPath = (string) ($file['tmp_name'] ?? '');
        $size = $temporaryPath !== '' && is_file($temporaryPath) ? filesize($temporaryPath) : false;
        if (
            $temporaryPath === ''
            || !is_file($temporaryPath)
            || is_link($temporaryPath)
            || (PHP_SAPI !== 'cli' && !is_uploaded_file($temporaryPath))
            || $size === false
            || $size <= 0
            || $size > self::MAX_BYTES
        ) {
            return Response::json(['success' => false, 'error' => 'Görsel boş, geçersiz veya 8 MB sınırını aşıyor.'], 422);
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);
        if (!is_string($mime) || !isset(self::MIME_EXTENSIONS[$mime])) {
            return Response::json(['success' => false, 'error' => 'JPG, PNG, GIF veya WebP görseli seç.'], 422);
        }
        $imageInfo = @getimagesize($temporaryPath);
        if (!is_array($imageInfo) || ($imageInfo['mime'] ?? null) !== $mime) {
            return Response::json(['success' => false, 'error' => 'Dosyanın görsel içeriği doğrulanamadı.'], 422);
        }
        $width = (int) ($imageInfo[0] ?? 0);
        $height = (int) ($imageInfo[1] ?? 0);
        if ($width < 1 || $height < 1 || $width > 12000 || $height > 12000 || $width * $height > 40000000) {
            return Response::json(['success' => false, 'error' => 'Görsel boyutları izin verilen sınırın dışında.'], 422);
        }

        $extension = self::MIME_EXTENSIONS[$mime];
        $filename = bin2hex(random_bytes(20)) . '.' . $extension;
        $directory = rtrim($this->basePath, DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR . 'public'
            . DIRECTORY_SEPARATOR . 'uploads'
            . DIRECTORY_SEPARATOR . 'editor-media';
        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
            return Response::json(['success' => false, 'error' => 'Görsel alanı şu anda kullanılamıyor.'], 500);
        }

        $target = $directory . DIRECTORY_SEPARATOR . $filename;
        $moved = is_uploaded_file($temporaryPath)
            ? move_uploaded_file($temporaryPath, $target)
            : (PHP_SAPI === 'cli' ? rename($temporaryPath, $target) : false);
        if (!$moved) {
            return Response::json(['success' => false, 'error' => 'Görsel kaydedilemedi. Tekrar dene.'], 500);
        }
        @chmod($target, 0644);

        return Response::json([
            'success' => true,
            'url' => '/uploads/editor-media/' . $filename,
            'name' => mb_substr(basename((string) ($file['name'] ?? 'İçerik görseli')), 0, 180),
            'size' => (int) $size,
        ])->withHeader('Cache-Control', 'no-store');
    }
}
