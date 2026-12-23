<?php
declare(strict_types=1);

$warextLogDirectory = dirname(__DIR__) . '/storage/logs';
$warextLogFile = $warextLogDirectory . '/php-error.log';

$warextWriteLog = static function (string $type, string $message, array $context = []) use ($warextLogDirectory, $warextLogFile): bool {
    $sensitive = ['password', 'secret', 'token', 'authorization', 'api_key', 'apikey', 'rcon'];
    foreach ($context as $key => $value) {
        if (array_any($sensitive, static fn(string $needle): bool => str_contains(strtolower((string) $key), $needle))) {
            $context[$key] = '[REDACTED]';
        }
    }

    $record = [
        'time' => gmdate('c'),
        'type' => $type,
        'message' => $message,
        'context' => $context,
    ];
    $json = json_encode($record, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if (!is_string($json)) {
        return false;
    }

    if (!is_dir($warextLogDirectory)
        && !@mkdir($warextLogDirectory, 0775, true)
        && !is_dir($warextLogDirectory)) {
        $line = $json . PHP_EOL;
    } else {
        $line = $json . PHP_EOL;
        foreach ([$warextLogFile, $warextLogDirectory . '/installer-diagnostics.log'] as $candidate) {
            if (is_dir($candidate)) {
                continue;
            }

            if (@file_put_contents($candidate, $line, FILE_APPEND | LOCK_EX) !== false) {
                return true;
            }
        }
    }

    // If local storage cannot accept the record, send it to the server's PHP log.
    $previousErrorLog = ini_get('error_log');
    $changedErrorLog = @ini_set('error_log', '');
    $writtenToServerLog = error_log('WAREXT_FALLBACK ' . $json);
    if ($changedErrorLog !== false && $previousErrorLog !== false) {
        @ini_set('error_log', $previousErrorLog);
    }

    return $writtenToServerLog;
};

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', $warextLogFile);

set_error_handler(static function (int $severity, string $message, string $file, int $line) use ($warextWriteLog): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }

    $warextWriteLog('PHP error', $message, ['severity' => $severity, 'file' => $file, 'line' => $line]);
    // The structured record above is the canonical entry. Returning true
    // prevents PHP from appending a second, unstructured line that the admin
    // log reader cannot parse.
    return true;
});

set_exception_handler(static function (Throwable $exception) use ($warextWriteLog): void {
    $warextWriteLog('Uncaught exception', $exception->getMessage(), [
        'exception' => $exception::class,
        'file' => $exception->getFile(),
        'line' => $exception->getLine(),
        'trace' => $exception->getTraceAsString(),
    ]);

    $reference = substr(hash('sha256', $exception::class . '|' . $exception->getFile() . '|' . $exception->getLine()), 0, 16);
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
    }
    echo '<!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Sunucu hatası · Warext</title><style> :root{color-scheme:light;font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif;color:#171a20;background:#f4f6f8}*{box-sizing:border-box}body{min-height:100vh;margin:0;display:grid;place-items:center;padding:24px;background:radial-gradient(circle at 10% 0%,#fff0eb,transparent 42%),#f4f6f8}.fallback{width:min(720px,100%);padding:clamp(30px,7vw,72px);text-align:center;border:1px solid #e3e7ec;border-radius:24px;background:#fff;box-shadow:0 18px 50px rgba(23,26,32,.09)}.icon{display:grid;place-items:center;width:64px;height:64px;margin:0 auto 22px;border:1px solid #f2d8d0;border-radius:19px;background:#fff0eb;color:#f05432;font-size:2rem;font-weight:900}.eyebrow{margin:0;color:#f05432;font-size:.76rem;font-weight:850;letter-spacing:.12em}.fallback h1{margin:12px 0 10px;font-size:clamp(2rem,5vw,3.7rem);line-height:1.02;letter-spacing:-.055em}.fallback p{max-width:48ch;margin:0 auto;color:#667085;line-height:1.6}.actions{display:flex;justify-content:center;gap:10px;flex-wrap:wrap;margin-top:28px}.actions a{display:inline-flex;align-items:center;justify-content:center;min-height:44px;padding:0 18px;border:1px solid #dfe4ea;border-radius:11px;color:#171a20;text-decoration:none;font-weight:800}.actions a:first-child{border-color:#ff5a36;background:#ff5a36;color:#fff;box-shadow:0 7px 16px rgba(255,90,54,.16)}.reference{display:block;margin-top:22px;color:#98a2b3;font-size:.78rem}</style></head><body><main class="fallback" role="alert" aria-labelledby="fallback-title"><div class="icon" aria-hidden="true">!</div><p class="eyebrow">500 · SUNUCU HATASI</p><h1 id="fallback-title">Bir şeyler planlandığı gibi gitmedi</h1><p>İstek işlenirken beklenmeyen bir hata oluştu. Lütfen biraz sonra tekrar deneyin.</p><div class="actions"><a href="/">Ana Sayfa</a><a href="/pro?feature=support">Warext Pro</a></div><small class="reference">Referans: ' . $reference . '</small></main></body></html>';
});

register_shutdown_function(static function () use ($warextWriteLog): void {
    $error = error_get_last();
    if ($error === null || !in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) {
        return;
    }

    $warextWriteLog('Fatal error', $error['message'], [
        'severity' => $error['type'],
        'file' => $error['file'],
        'line' => $error['line'],
    ]);
});
