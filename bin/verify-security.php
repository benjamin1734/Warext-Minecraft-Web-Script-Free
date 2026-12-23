<?php
declare(strict_types=1);

$basePath = dirname(__DIR__);
require_once $basePath . '/bootstrap/autoload.php';

use Warext\MinecraftWeb\Security\AppKeyCipher;
use Warext\MinecraftWeb\Security\Csrf;
use Warext\MinecraftWeb\Services\Content\ContentSanitizer;
use Warext\MinecraftWeb\Services\Notifications\OutboundUrlPolicy;
use Warext\MinecraftWeb\Support\RuntimeRequirements;

$passed = 0;
$failed = 0;

$assert = static function (bool $condition, string $label) use (&$passed, &$failed): void {
    if ($condition) {
        $passed++;
    } else {
        $failed++;
        fwrite(STDERR, "FAIL: {$label}\n");
    }
};

// 1. ContentSanitizer
$sanitizer = new ContentSanitizer();
$assert(!str_contains($sanitizer->sanitize('<p>ok</p><script>alert(1)</script>'), '<script'), 'ContentSanitizer strips <script>');
$assert(!str_contains($sanitizer->sanitize('<p><a href="javascript:alert(1)">x</a></p>'), 'javascript:'), 'ContentSanitizer strips javascript: href');
$assert(!str_contains($sanitizer->sanitize('<p><a href="//evil.com">x</a></p>'), '//evil.com'), 'ContentSanitizer blocks protocol-relative // href');
$assert(str_contains($sanitizer->sanitize('[B]bold[/B]'), '<strong>bold</strong>'), 'ContentSanitizer converts BBCode [B]');
$assert(str_contains($sanitizer->sanitize('[B]use <b> tag[/B]'), '<strong>'), 'ContentSanitizer converts BBCode even with inline <b>');

// 2. OutboundUrlPolicy
$policy = new OutboundUrlPolicy();
foreach (['http://localhost/hook', 'http://127.0.0.1/hook', 'http://10.0.0.1/hook', 'http://[::1]/hook'] as $badUrl) {
    $blocked = false;
    try {
        $policy->resolve($badUrl);
    } catch (\InvalidArgumentException) {
        $blocked = true;
    }
    $assert($blocked, "OutboundUrlPolicy blocks {$badUrl}");
}

// 3. AppKeyCipher
if (extension_loaded('sodium')) {
    $cipher = new AppKeyCipher('base64:' . base64_encode(random_bytes(32)));
    $enc = $cipher->encrypt('secret-rcon-pass', 'test.context');
    $assert($cipher->decrypt($enc, 'test.context') === 'secret-rcon-pass', 'AppKeyCipher roundtrip');
    $tamperFailed = false;
    try {
        $cipher->decrypt($enc, 'wrong.context');
    } catch (\RuntimeException) {
        $tamperFailed = true;
    }
    $assert($tamperFailed, 'AppKeyCipher rejects wrong context');
}

// 4. Csrf
$_SESSION = [];
$csrf = new Csrf();
$token = $csrf->token();
$assert(strlen($token) === 64 && $csrf->verify($token), 'Csrf token verifies');
$csrf->rotate();
$assert(!$csrf->verify($token), 'Csrf rotate invalidates old token');

// 5. RuntimeRequirements
$assert(RuntimeRequirements::phpSupported(80426) === true, 'RuntimeRequirements allows 8.4.26');
$assert(RuntimeRequirements::phpSupported(80500) === false, 'RuntimeRequirements rejects 8.5.0');
$assert(RuntimeRequirements::phpSupported(80512) === true, 'RuntimeRequirements allows 8.5.12');

echo "Tests finished: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
