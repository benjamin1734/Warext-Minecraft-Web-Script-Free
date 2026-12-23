<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Wallet;

final class WalletAmount
{
    public static function parsePositiveMinor(string $value): int
    {
        $minor = self::parseSignedMinor($value);
        if ($minor <= 0) {
            throw new \InvalidArgumentException('Amount must be greater than zero.');
        }

        return $minor;
    }

    public static function parseSignedMinor(string $value): int
    {
        $value = trim(str_replace(',', '.', $value));
        if (preg_match('/^[+-]?\d{1,12}(?:\.\d{1,2})?$/', $value) !== 1) {
            throw new \InvalidArgumentException('Amount format is invalid.');
        }

        $negative = str_starts_with($value, '-');
        $unsigned = ltrim($value, '+-');
        [$whole, $fraction] = array_pad(explode('.', $unsigned, 2), 2, '0');
        $fraction = str_pad(substr($fraction, 0, 2), 2, '0');

        $minor = ((int) $whole * 100) + (int) $fraction;
        if ($minor === 0) {
            throw new \InvalidArgumentException('Amount cannot be zero.');
        }

        return $negative ? -$minor : $minor;
    }

    public static function format(int $minor, string $currency): string
    {
        $negative = $minor < 0;
        $absolute = $negative ? -$minor : $minor;
        $whole = intdiv($absolute, 100);
        $fraction = $absolute % 100;
        $wholeText = number_format($whole, 0, ',', '.');

        return ($negative ? '-' : '')
            . $wholeText
            . ','
            . str_pad((string) $fraction, 2, '0', STR_PAD_LEFT)
            . ' '
            . strtoupper($currency);
    }
}
