<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Localization;

final class Translator
{
    /** @var array<string,true>|null */
    private static ?array $clientSourceKeys = null;

    /** @var array<string,string> */
    private array $messages;

    /** @var array<string,string> */
    private array $clientMessages;

    /** @var array<string,string> */
    private array $patternMessages;

    private readonly string $locale;

    public function __construct(string $locale, ?LocalePackManager $locales = null)
    {
        $root = dirname(__DIR__, 3);
        $locales ??= new LocalePackManager($root);
        $this->locale = $locales->supports($locale) ? $locale : 'tr';

        $turkish = $this->loadCatalogue($root . '/resources/lang/tr.php');
        $english = $this->loadCatalogue($root . '/resources/lang/en.php');
        $english = array_replace(
            $english,
            $this->loadCatalogue($root . '/resources/lang/en-completion.php'),
            $this->loadCatalogue($root . '/resources/lang/en-client.php')
        );

        if ($this->locale === 'tr') {
            $catalogue = $turkish;
            $clientCatalogue = [];
        } elseif ($this->locale === 'en') {
            $catalogue = $english;
            $clientCatalogue = $this->loadCatalogue($root . '/resources/lang/en-client.php');
        } else {
            $pack = $locales->customPack($this->locale) ?? [];
            $catalogue = array_replace(
                $english,
                $this->loadCatalogue($root . '/resources/lang/' . $this->locale . '.php'),
                $this->nonEmptyMessages($pack['messages'] ?? [])
            );
            $clientCatalogue = array_replace(
                $this->loadCatalogue($root . '/resources/lang/en-client.php'),
                $this->nonEmptyMessages($pack['client_messages'] ?? [])
            );
        }

        $this->clientMessages = $clientCatalogue;
        $this->messages = array_replace($catalogue, $this->clientMessages);
        $this->patternMessages = array_filter(
            $this->messages,
            static fn(string $source): bool => preg_match('/\{[a-zA-Z0-9_]+\}/', $source) === 1,
            ARRAY_FILTER_USE_KEY
        );
    }

    public function locale(): string { return $this->locale; }

    /** @return array<string,string> */
    public function clientMessages(): array
    {
        if ($this->locale === 'tr') {
            return [];
        }

        self::$clientSourceKeys ??= self::loadClientSourceKeys();
        return array_intersect_key($this->messages, self::$clientSourceKeys);
    }

    /** @return array<string,true> */
    private static function loadClientSourceKeys(): array
    {
        $root = dirname(__DIR__, 3);
        $keys = [];
        $pattern = <<<'REGEX'
~'((?:\\.|[^'\\])*)'|"((?:\\.|[^"\\])*)"~u
REGEX;

        foreach (['public/assets/app.js', 'public/assets/cookie-consent.js'] as $path) {
            $source = file_get_contents($root . '/' . $path);
            if (!is_string($source) || preg_match_all($pattern, $source, $matches, PREG_SET_ORDER) === false) {
                continue;
            }
            foreach ($matches as $match) {
                $value = stripcslashes((string) ($match[1] !== '' ? $match[1] : ($match[2] ?? '')));
                if ($value !== '') {
                    $keys[$value] = true;
                }
            }
        }

        return $keys;
    }

    public function translate(string $source): string
    {
        if (isset($this->messages[$source])) {
            return $this->messages[$source];
        }

        foreach ($this->patternMessages as $template => $translated) {
            $parts = preg_split('/(\{[a-zA-Z0-9_]+\})/', $template, -1, PREG_SPLIT_DELIM_CAPTURE);
            if (!is_array($parts)) {
                continue;
            }
            $pattern = '';
            $names = [];
            foreach ($parts as $part) {
                if (preg_match('/^\{([a-zA-Z0-9_]+)\}$/', $part, $placeholder) === 1) {
                    $names[] = $placeholder[1];
                    $pattern .= '(.+?)';
                } else {
                    $pattern .= preg_quote($part, '~');
                }
            }
            if (preg_match('~^' . $pattern . '$~u', $source, $matches) !== 1) {
                continue;
            }
            foreach ($names as $index => $name) {
                $translated = str_replace('{' . $name . '}', $matches[$index + 1] ?? '', $translated);
            }
            return $translated;
        }

        return $source;
    }

    public function translateHtml(string $html): string
    {
        if ($this->locale === 'tr' || $this->messages === []) {
            return $html;
        }

        $html = preg_replace_callback('/>([^<>]+)</u', function (array $match): string {
            $text = (string) $match[1];
            $decoded = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $trimmed = trim($decoded);
            if ($trimmed === '') {
                return $match[0];
            }
            $translated = $this->translate($trimmed);
            if ($translated === $trimmed) {
                return $match[0];
            }
            $leading = substr($decoded, 0, strlen($decoded) - strlen(ltrim($decoded)));
            $trailing = substr($decoded, strlen(rtrim($decoded)));
            return '>' . htmlspecialchars($leading . $translated . $trailing, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8') . '<';
        }, $html) ?? $html;

        return preg_replace_callback(
            '/\b(placeholder|title|aria-label|alt|data-confirm|data-copy-label)\s*=\s*(["\'])(.*?)\2/isu',
            function (array $match): string {
                $source = html_entity_decode((string) $match[3], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $translated = $this->translate($source);
                if ($translated === $source) {
                    return $match[0];
                }
                return $match[1] . '=' . $match[2]
                    . htmlspecialchars($translated, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                    . $match[2];
            },
            $html
        ) ?? $html;
    }

    /** @return array<string,string> */
    private function loadCatalogue(string $path): array
    {
        if (!is_file($path)) {
            return [];
        }
        $catalogue = require $path;
        return is_array($catalogue)
            ? array_filter($catalogue, static fn(mixed $value): bool => is_string($value))
            : [];
    }

    /** @return array<string,string> */
    private function nonEmptyMessages(mixed $messages): array
    {
        if (!is_array($messages)) {
            return [];
        }
        return array_filter(
            $messages,
            static fn(mixed $value, mixed $key): bool => is_string($key) && is_string($value) && trim($value) !== '',
            ARRAY_FILTER_USE_BOTH
        );
    }
}
