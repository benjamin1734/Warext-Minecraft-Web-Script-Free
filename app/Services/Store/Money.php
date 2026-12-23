<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Store;

final class Money
{
    public static function parseMinor(string $value): int
    {
        $value = trim(str_replace(',', '.', $value));
        if (preg_match('/^\d{1,7}(?:\.\d{1,2})?$/', $value) !== 1) {
            throw new \InvalidArgumentException('Price format is invalid.');
        }

        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '0');
        $fraction = str_pad(substr($fraction, 0, 2), 2, '0');

        return ((int) $whole * 100) + (int) $fraction;
    }

    public static function format(int $minor, string $currency): string
    {
        return number_format($minor / 100, 2, ',', '.') . ' ' . strtoupper($currency);
    }
}
