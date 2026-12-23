<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\View\Theme;

final readonly class ThemeSettingsSchema
{
    private const KEY_PATTERN = '/^[a-z][a-z0-9_.-]{1,119}$/';
    private const GROUP_PATTERN = '/^[a-z][a-z0-9_-]{1,59}$/';
    private const SECTION_PATTERN = '/^[a-z][a-z0-9_]{1,60}$/';
    private const TYPES = [
        'color','select','toggle','range','text','textarea','image','url','enum','section_order',
    ];

    /**
     * @param list<array{key:string,label:string,description:string,settings:list<array<string,mixed>>}> $groups
     * @param array<string,array<string,mixed>> $definitions
     */
    private function __construct(
        private string $themeDirectory,
        public array $groups,
        public array $definitions
    ) {
    }

    public static function load(ThemeManifest $manifest): self
    {
        $path = $manifest->directory . '/' . $manifest->settingsSchema;
        try {
            $decoded = json_decode((string) file_get_contents($path), true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new \InvalidArgumentException('Theme settings schema JSON is invalid.');
        }

        if (!is_array($decoded) || ($decoded['schema_version'] ?? null) !== 1) {
            throw new \InvalidArgumentException('Unsupported theme settings schema.');
        }

        $rawGroups = $decoded['groups'] ?? null;
        if (!is_array($rawGroups) || count($rawGroups) > 40) {
            throw new \InvalidArgumentException('Theme settings groups are invalid.');
        }

        $groups = [];
        $definitions = [];
        foreach ($rawGroups as $rawGroup) {
            if (!is_array($rawGroup)) {
                throw new \InvalidArgumentException('Theme settings group must be an object.');
            }
            $groupKey = self::requiredString($rawGroup, 'key', 60);
            if (preg_match(self::GROUP_PATTERN, $groupKey) !== 1) {
                throw new \InvalidArgumentException('Theme settings group key is invalid.');
            }
            $label = self::requiredString($rawGroup, 'label', 120);
            $description = self::optionalString($rawGroup['description'] ?? '', 500);

            $rawSettings = $rawGroup['settings'] ?? null;
            if (!is_array($rawSettings) || count($rawSettings) > 80) {
                throw new \InvalidArgumentException('Theme settings group entries are invalid.');
            }

            $settings = [];
            foreach ($rawSettings as $rawSetting) {
                if (!is_array($rawSetting)) {
                    throw new \InvalidArgumentException('Theme setting definition must be an object.');
                }
                $definition = self::definition($rawSetting, $groupKey);
                $key = (string) $definition['key'];
                if (isset($definitions[$key])) {
                    throw new \InvalidArgumentException('Theme setting key is duplicated: ' . $key);
                }
                $definitions[$key] = $definition;
                $settings[] = $definition;
            }

            $groups[] = [
                'key' => $groupKey,
                'label' => $label,
                'description' => $description,
                'settings' => $settings,
            ];
        }

        return new self($manifest->directory, $groups, $definitions);
    }

    /** @return array<string,string> */
    public function defaults(): array
    {
        $result = [];
        foreach ($this->definitions as $key => $definition) {
            if (array_key_exists('default', $definition)) {
                $result[$key] = $this->normalizeValue($definition, $definition['default']);
            }
        }
        return $result;
    }

    /**
     * @param array<string,mixed> $input
     * @return array<string,string>
     */
    public function validate(array $input): array
    {
        if (count($input) > 500) {
            throw new \InvalidArgumentException('Too many theme settings were submitted.');
        }

        $result = [];
        foreach ($input as $key => $value) {
            if (!isset($this->definitions[$key])) {
                throw new \InvalidArgumentException('Unknown theme setting: ' . (string) $key);
            }
            $result[$key] = $this->normalizeValue($this->definitions[$key], $value);
        }
        return $result;
    }

    /** @param array<string,mixed> $definition */
    private function normalizeValue(array $definition, mixed $value): string
    {
        $type = (string) $definition['type'];
        $required = (bool) ($definition['required'] ?? false);

        if ($type === 'toggle') {
            if (is_bool($value)) {
                return $value ? '1' : '0';
            }
            $normalized = strtolower(trim((string) $value));
            if (in_array($normalized, ['1','true','on','yes'], true)) {
                return '1';
            }
            if (in_array($normalized, ['0','false','off','no',''], true)) {
                return '0';
            }
            throw new \InvalidArgumentException('Theme toggle setting is invalid.');
        }

        if ($type === 'section_order') {
            $items = is_array($value)
                ? $value
                : preg_split('/\s*,\s*/', trim((string) $value));
            if (!is_array($items)) {
                $items = [];
            }
            $result = [];
            $allowed = array_keys((array) ($definition['options'] ?? []));
            foreach ($items as $item) {
                $item = trim((string) $item);
                if ($item === '') {
                    continue;
                }
                if (
                    preg_match(self::SECTION_PATTERN, $item) !== 1
                    || ($allowed !== [] && !in_array($item, $allowed, true))
                ) {
                    throw new \InvalidArgumentException('Theme section order contains an invalid section.');
                }
                if (!in_array($item, $result, true)) {
                    $result[] = $item;
                }
            }
            if (count($result) > 40) {
                throw new \InvalidArgumentException('Theme section order is too long.');
            }
            return implode(',', $result);
        }

        if (!is_scalar($value) && $value !== null) {
            throw new \InvalidArgumentException('Theme setting value must be scalar.');
        }
        $string = trim((string) $value);
        if ($required && $string === '') {
            throw new \InvalidArgumentException('A required theme setting is empty.');
        }

        if ($type === 'color') {
            if (preg_match('/^#[0-9a-fA-F]{6}$/', $string) !== 1) {
                throw new \InvalidArgumentException('Theme color setting must be a 6-digit hex color.');
            }
            return strtolower($string);
        }

        if (in_array($type, ['select','enum'], true)) {
            $options = (array) ($definition['options'] ?? []);
            if (!array_key_exists($string, $options)) {
                throw new \InvalidArgumentException('Theme option setting is invalid.');
            }
            return $string;
        }

        if ($type === 'range') {
            if ($string === '' || !is_numeric($string)) {
                throw new \InvalidArgumentException('Theme range setting must be numeric.');
            }
            $number = (float) $string;
            $min = isset($definition['min']) ? (float) $definition['min'] : null;
            $max = isset($definition['max']) ? (float) $definition['max'] : null;
            if (($min !== null && $number < $min) || ($max !== null && $number > $max)) {
                throw new \InvalidArgumentException('Theme range setting is outside its allowed bounds.');
            }
            return rtrim(rtrim(sprintf('%.4F', $number), '0'), '.');
        }

        if ($type === 'url') {
            if ($string === '') {
                return '';
            }
            if (str_starts_with($string, '/') && !str_starts_with($string, '//')) {
                if (str_contains($string, '..') || str_contains($string, "\0")) {
                    throw new \InvalidArgumentException('Theme URL setting is unsafe.');
                }
                return $string;
            }
            $parts = parse_url($string);
            $scheme = is_array($parts) ? strtolower((string) ($parts['scheme'] ?? '')) : '';
            if (!in_array($scheme, ['http','https'], true) || filter_var($string, FILTER_VALIDATE_URL) === false) {
                throw new \InvalidArgumentException('Theme URL setting must use HTTP(S) or a site-relative path.');
            }
            return $string;
        }

        if ($type === 'image') {
            if ($string === '') {
                return '';
            }
            if (str_starts_with($string, 'theme://assets/')) {
                $relative = substr($string, strlen('theme://'));
                self::assertSafeAssetPath($relative);
                self::assertImageExtension($relative);
                $path = $this->themeDirectory . '/' . $relative;
                if (!is_file($path) || is_link($path)) {
                    throw new \InvalidArgumentException('Theme image asset does not exist in the package.');
                }
                return $string;
            }
            if (str_starts_with($string, '/') && !str_starts_with($string, '//')) {
                if (str_contains($string, '..') || str_contains($string, "\0")) {
                    throw new \InvalidArgumentException('Theme image path is unsafe.');
                }
                self::assertImageExtension((string) parse_url($string, PHP_URL_PATH));
                return $string;
            }
            $parts = parse_url($string);
            $scheme = is_array($parts) ? strtolower((string) ($parts['scheme'] ?? '')) : '';
            if ($scheme !== 'https' || filter_var($string, FILTER_VALIDATE_URL) === false) {
                throw new \InvalidArgumentException('Theme image must be a theme asset, site-relative path or HTTPS URL.');
            }
            self::assertImageExtension((string) parse_url($string, PHP_URL_PATH));
            return $string;
        }

        $maxLength = (int) ($definition['max_length'] ?? ($type === 'textarea' ? 12000 : 500));
        $maxLength = max(1, min(20000, $maxLength));
        if (mb_strlen($string) > $maxLength || str_contains($string, "\0")) {
            throw new \InvalidArgumentException('Theme text setting is invalid or too long.');
        }
        return $string;
    }

    /**
     * @param array<string,mixed> $raw
     * @return array<string,mixed>
     */
    private static function definition(array $raw, string $groupKey): array
    {
        $key = self::requiredString($raw, 'key', 120);
        if (!str_contains($key, '.')) {
            $key = $groupKey . '.' . $key;
        }
        if (preg_match(self::KEY_PATTERN, $key) !== 1) {
            throw new \InvalidArgumentException('Theme setting key is invalid.');
        }

        $type = self::requiredString($raw, 'type', 40);
        if (!in_array($type, self::TYPES, true)) {
            throw new \InvalidArgumentException('Theme setting type is unsupported.');
        }

        $definition = [
            'key' => $key,
            'type' => $type,
            'label' => self::requiredString($raw, 'label', 120),
            'help' => self::optionalString($raw['help'] ?? '', 500),
            'placeholder' => self::optionalString($raw['placeholder'] ?? '', 300),
            'required' => ($raw['required'] ?? false) === true,
        ];

        if (array_key_exists('default', $raw) && (is_scalar($raw['default']) || is_array($raw['default']) || $raw['default'] === null)) {
            $definition['default'] = $raw['default'];
        }
        if (isset($raw['max_length'])) {
            $definition['max_length'] = max(1, min(20000, (int) $raw['max_length']));
        }
        foreach (['min','max','step'] as $numberField) {
            if (isset($raw[$numberField]) && is_numeric($raw[$numberField])) {
                $definition[$numberField] = (float) $raw[$numberField];
            }
        }

        if (in_array($type, ['select','enum','section_order'], true)) {
            $rawOptions = $raw['options'] ?? [];
            if (!is_array($rawOptions) || count($rawOptions) > 100) {
                throw new \InvalidArgumentException('Theme setting options are invalid.');
            }
            $options = [];
            foreach ($rawOptions as $optionKey => $optionLabel) {
                if (is_int($optionKey)) {
                    $optionKey = (string) $optionLabel;
                }
                if (
                    preg_match('/^[a-zA-Z0-9_.:\\-]{1,100}$/', $optionKey) !== 1
                    || !is_scalar($optionLabel)
                ) {
                    throw new \InvalidArgumentException('Theme setting option is invalid.');
                }
                $options[$optionKey] = mb_substr(trim((string) $optionLabel), 0, 120);
            }
            $definition['options'] = $options;
        }

        return $definition;
    }

    /** @param array<string,mixed> $source */
    private static function requiredString(array $source, string $field, int $max): string
    {
        $value = $source[$field] ?? null;
        if (!is_string($value) || trim($value) === '' || mb_strlen(trim($value)) > $max) {
            throw new \InvalidArgumentException('Theme settings schema field is invalid: ' . $field);
        }
        return trim($value);
    }

    private static function optionalString(mixed $value, int $max): string
    {
        if (!is_scalar($value) && $value !== null) {
            throw new \InvalidArgumentException('Theme settings schema text field is invalid.');
        }
        $text = trim((string) $value);
        if (mb_strlen($text) > $max) {
            throw new \InvalidArgumentException('Theme settings schema text field is too long.');
        }
        return $text;
    }

    private static function assertImageExtension(string $path): void
    {
        $extension = strtolower((string) pathinfo($path, PATHINFO_EXTENSION));
        if (!in_array($extension, ['png','jpg','jpeg','webp','avif','gif','svg'], true)) {
            throw new \InvalidArgumentException('Theme image path must use an allowed image extension.');
        }
    }

    private static function assertSafeAssetPath(string $path): void
    {
        $path = str_replace('\\', '/', trim($path));
        if (!str_starts_with($path, 'assets/') || str_contains($path, "\0")) {
            throw new \InvalidArgumentException('Theme asset path is invalid.');
        }
        foreach (explode('/', $path) as $part) {
            if ($part === '' || $part === '.' || $part === '..') {
                throw new \InvalidArgumentException('Theme asset path traversal is not allowed.');
            }
        }
    }
}
