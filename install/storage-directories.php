<?php
declare(strict_types=1);

/** Prepare only the fixed runtime directories needed by a fresh installation. */
function warextPrepareInstallStorage(string $basePath): void
{
    $storage = rtrim($basePath, '/\\') . '/storage';
    if (!is_dir($storage)) {
        @mkdir($storage, 0755);
    }
    if (!is_dir($storage) || !is_writable($storage)) {
        return;
    }
    foreach (['logs', 'cache', 'sessions', 'updates', 'uploads'] as $name) {
        $directory = $storage . '/' . $name;
        if (!file_exists($directory) && !is_link($directory)) {
            @mkdir($directory, 0755);
        }
    }
}
