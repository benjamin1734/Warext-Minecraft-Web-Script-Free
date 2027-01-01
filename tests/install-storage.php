<?php
declare(strict_types=1);
require dirname(__DIR__) . '/install/storage-directories.php';
$root = sys_get_temp_dir() . '/warext-install-test-' . bin2hex(random_bytes(8));
if (!mkdir($root, 0700)) throw new RuntimeException('Temporary directory failed');
try {
    warextPrepareInstallStorage($root);
    foreach (['logs', 'cache', 'sessions', 'updates', 'uploads'] as $name) {
        if (!is_dir("$root/storage/$name")) throw new RuntimeException("Missing $name");
    }
    file_put_contents("$root/storage/logs/example.txt", 'preserve');
    warextPrepareInstallStorage($root);
    if (file_get_contents("$root/storage/logs/example.txt") !== 'preserve') throw new RuntimeException('Existing content changed');
    echo "Installer storage preparation OK\n";
} finally {
    if (is_file("$root/storage/logs/example.txt")) unlink("$root/storage/logs/example.txt");
    foreach (['logs', 'cache', 'sessions', 'updates', 'uploads'] as $name) {
        if (is_dir("$root/storage/$name")) rmdir("$root/storage/$name");
    }
    if (is_dir("$root/storage")) rmdir("$root/storage");
    rmdir($root);
}
