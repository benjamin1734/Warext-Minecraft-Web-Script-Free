<?php

function warext_minecraft_php_supported($versionId)
{
    return $versionId >= 80511 || ($versionId >= 80426 && $versionId < 80500);
}

function warext_minecraft_require_supported_php()
{
    if (warext_minecraft_php_supported(PHP_VERSION_ID)) {
        return;
    }

    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
    }

    $runtimeVersion = htmlspecialchars(PHP_VERSION, ENT_QUOTES, 'UTF-8');
    echo '<!doctype html><html lang="tr"><head><meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>Desteklenen PHP sürümü gerekli</title><style>';
    echo '*,*::before,*::after{box-sizing:border-box}body{margin:0;background:#fff;color:#111;font-family:Arial,Helvetica,sans-serif}main{max-width:882px;margin:42px auto;padding:0 0 32px}h1{font-size:40px;line-height:1.2;margin:0 0 34px;font-weight:700}p{font-size:20px;line-height:1.45;margin:0 0 22px}strong{font-weight:700}@media(max-width:940px){main{margin:32px auto;padding:0 24px}h1{font-size:clamp(30px,6vw,40px)}p{font-size:18px}}';
    echo '</style></head><body><main><h1>Desteklenen PHP sürümü gerekli</h1>';
    echo '<p>Bu Minecraft Web Script sürümü PHP 8.4.26+ (8.4) veya PHP 8.5.11+ gerektirir. Sunucuda çalışan PHP sürümü: <strong>' . $runtimeVersion . '</strong>.</p>';
    echo '<p>cPanel kullanıyorsanız MultiPHP Manager üzerinden bu alan adını desteklenen PHP 8.4.26+ veya PHP 8.5.11+ sürümüne alın.</p>';
    echo '</main></body></html>';
    exit;
}

warext_minecraft_require_supported_php();
