<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Support;

final class RuntimeRequirements
{
    public const REQUIRED_EXTENSIONS = [
        'pdo', 'pdo_mysql', 'mbstring', 'openssl', 'curl', 'fileinfo', 'filter',
        'session', 'tokenizer', 'xml', 'dom', 'intl', 'sodium', 'zip',
    ];

    public const PHP_84_MIN_VERSION = '8.4.26';
    public const PHP_85_MIN_VERSION = '8.5.11';
    public const VERSION_REQUIREMENT = 'PHP 8.4.26+ (8.4) or PHP 8.5.11+';

    public static function phpSupported(?int $versionId = null): bool
    {
        $versionId ??= PHP_VERSION_ID;

        return $versionId >= 80511 || ($versionId >= 80426 && $versionId < 80500);
    }

    /** @return list<string> */
    public static function missingExtensions(): array
    {
        return array_values(array_filter(
            self::REQUIRED_EXTENSIONS,
            static fn (string $extension): bool => !extension_loaded($extension)
        ));
    }
}
