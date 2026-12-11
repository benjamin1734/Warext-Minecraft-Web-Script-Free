<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Support;

/** A conservative CSS minifier that preserves strings and calc() whitespace. */
final class CssMinifier
{
    public static function minify(string $css): string
    {
        $output = '';
        $pendingSpace = false;
        $quote = null;
        $escaped = false;
        $length = strlen($css);

        for ($index = 0; $index < $length; $index++) {
            $char = $css[$index];

            if ($quote !== null) {
                $output .= $char;
                if ($escaped) {
                    $escaped = false;
                } elseif ($char === '\\') {
                    $escaped = true;
                } elseif ($char === $quote) {
                    $quote = null;
                }
                continue;
            }

            if ($char === '"' || $char === "'") {
                self::flushSpace($output, $pendingSpace, $char);
                $quote = $char;
                $output .= $char;
                continue;
            }

            if ($char === '/' && ($css[$index + 1] ?? '') === '*') {
                $end = strpos($css, '*/', $index + 2);
                if ($end === false) {
                    throw new \InvalidArgumentException('CSS contains an unclosed comment.');
                }
                $comment = substr($css, $index, $end + 2 - $index);
                if (str_starts_with($comment, '/*!')) {
                    self::flushSpace($output, $pendingSpace, '/');
                    $output .= $comment;
                    $pendingSpace = true;
                } else {
                    $pendingSpace = true;
                }
                $index = $end + 1;
                continue;
            }

            if (ctype_space($char)) {
                $pendingSpace = true;
                continue;
            }

            self::flushSpace($output, $pendingSpace, $char);
            $output .= $char;
        }

        return trim($output);
    }

    private static function flushSpace(string &$output, bool &$pendingSpace, string $next): void
    {
        if (!$pendingSpace || $output === '') {
            $pendingSpace = false;
            return;
        }

        $previous = $output[strlen($output) - 1];
        $tight = '{}:;>,';
        if (!str_contains($tight, $previous) && !str_contains($tight, $next)) {
            $output .= ' ';
        }
        $pendingSpace = false;
    }
}
