<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Localization;

/** Reads and validates non-executable JSON translation packs. */
final class LocalePackManager
{
    private const MAX_UPLOAD_BYTES = 2_097_152;
    private const MAX_MESSAGES = 10_000;
    private const CODE_PATTERN = '/^[a-z]{2,3}(?:-[a-z0-9]{2,8})?$/D';

    public function __construct(private readonly ?string $basePath = null)
    {
    }

    /** @return list<array{code:string,name:string,native_name:string,direction:string,builtin:bool}> */
    public function available(): array
    {
        $locales = [];
        foreach ($this->builtInCodes() as $code) {
            $label = match ($code) {
                'tr' => ['Türkçe', 'Türkçe'],
                'en' => ['English', 'English'],
                default => [$code, $code],
            };
            $locales[] = [
                'code' => $code,
                'name' => $label[0],
                'native_name' => $label[1],
                'direction' => preg_match('/^(ar|fa|he|ur)(?:-|$)/', $code) === 1 ? 'rtl' : 'ltr',
                'builtin' => true,
            ];
        }

        foreach ($this->packFiles() as $code => $path) {
            $pack = $this->readPack($path);
            if ($pack === null || ($pack['code'] ?? null) !== $code) {
                continue;
            }
            $locales[] = [
                'code' => $code,
                'name' => (string) $pack['name'],
                'native_name' => (string) $pack['native_name'],
                'direction' => (string) $pack['direction'],
                'builtin' => false,
            ];
        }

        usort($locales, static fn(array $a, array $b): int => strcmp($a['code'], $b['code']));
        return $locales;
    }

    public function supports(string $locale): bool
    {
        return in_array($locale, array_column($this->available(), 'code'), true);
    }

    /** @return array<string,mixed>|null */
    public function customPack(string $locale): ?array
    {
        if (in_array($locale, $this->builtInCodes(), true)) {
            return null;
        }
        $path = $this->packFiles()[$locale] ?? null;
        return is_string($path) ? $this->readPack($path) : null;
    }

    /** @param array<string,mixed> $upload @return array{code:string,name:string} */
    public function installUpload(array $upload): array
    {
        if ((int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new \InvalidArgumentException($this->uploadError((int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE)));
        }
        $temporaryPath = $upload['tmp_name'] ?? null;
        if (!is_string($temporaryPath) || !is_uploaded_file($temporaryPath)) {
            throw new \InvalidArgumentException('Yüklenen dil dosyası doğrulanamadı.');
        }
        $size = (int) ($upload['size'] ?? 0);
        if ($size < 2 || $size > self::MAX_UPLOAD_BYTES) {
            throw new \InvalidArgumentException('Dil dosyası 2 MB sınırını aşmamalı.');
        }
        $raw = file_get_contents($temporaryPath);
        if (!is_string($raw) || strlen($raw) > self::MAX_UPLOAD_BYTES) {
            throw new \InvalidArgumentException('Dil dosyası okunamadı veya boyut sınırını aştı.');
        }
        $pack = $this->decodeAndValidate($raw);
        $code = $pack['code'];
        if (in_array($code, $this->builtInCodes(), true)) {
            throw new \InvalidArgumentException('Dahili diller dışarıdan yüklenemez veya değiştirilemez.');
        }

        $directory = $this->packDirectory();
        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
            throw new \RuntimeException('Dil dosyaları için güvenli klasör oluşturulamadı.');
        }
        $path = $directory . DIRECTORY_SEPARATOR . $code . '.json';
        $temporary = $path . '.tmp-' . bin2hex(random_bytes(8));
        $contents = json_encode($pack, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . "\n";
        $handle = fopen($temporary, 'xb');
        if ($handle === false) {
            throw new \RuntimeException('Geçici dil paketi oluşturulamadı.');
        }
        try {
            if (fwrite($handle, $contents) !== strlen($contents) || !fflush($handle)) {
                throw new \RuntimeException('Dil paketi diske tam olarak yazılamadı.');
            }
        } finally {
            fclose($handle);
        }
        if (!@rename($temporary, $path)) {
            @unlink($temporary);
            throw new \RuntimeException('Dil paketi güvenli biçimde etkinleştirilemedi.');
        }
        $this->protectDirectory($directory);
        return ['code' => $code, 'name' => $pack['native_name']];
    }

    public function remove(string $locale): void
    {
        $this->assertCode($locale);
        if (in_array($locale, $this->builtInCodes(), true)) {
            throw new \InvalidArgumentException('Dahili diller kaldırılamaz.');
        }
        $path = $this->packFiles()[$locale] ?? null;
        if (!is_string($path) || !is_file($path)) {
            throw new \InvalidArgumentException('Kaldırılacak dil paketi bulunamadı.');
        }
        if (!unlink($path)) {
            throw new \RuntimeException('Dil paketi kaldırılamadı.');
        }
    }

    /** @return array<string,mixed> */
    public function template(): array
    {
        $root = $this->root();
        $main = require $root . '/resources/lang/en.php';
        $completion = is_file($root . '/resources/lang/en-completion.php')
            ? require $root . '/resources/lang/en-completion.php'
            : [];
        $client = is_file($root . '/resources/lang/en-client.php')
            ? require $root . '/resources/lang/en-client.php'
            : [];
        $source = array_replace(is_array($main) ? $main : [], is_array($completion) ? $completion : []);
        $client = is_array($client) ? $client : [];

        return [
            'format' => 'warext-language-pack',
            'version' => 1,
            'code' => 'de',
            'name' => 'German',
            'native_name' => 'Deutsch',
            'direction' => 'ltr',
            'app_name' => 'Warext Minecraft Web Script',
            'messages' => array_fill_keys(array_keys($source), ''),
            'client_messages' => array_fill_keys(array_keys($client), ''),
        ];
    }

    /** @return array<string,mixed> */
    private function decodeAndValidate(string $raw): array
    {
        try {
            $pack = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new \InvalidArgumentException('Dil dosyası geçerli bir JSON değil.');
        }
        if (!is_array($pack) || ($pack['format'] ?? '') !== 'warext-language-pack' || ($pack['version'] ?? null) !== 1) {
            throw new \InvalidArgumentException('Dil paketi biçimi veya sürümü tanınmıyor.');
        }
        $code = strtolower(trim((string) ($pack['code'] ?? '')));
        $this->assertCode($code);
        $name = $this->plainLabel($pack['name'] ?? null, 'Dil adı');
        $nativeName = $this->plainLabel($pack['native_name'] ?? null, 'Yerel dil adı');
        $direction = ($pack['direction'] ?? 'ltr') === 'rtl' ? 'rtl' : 'ltr';
        $appName = trim((string) ($pack['app_name'] ?? ''));
        if ($appName !== '' && (mb_strlen($appName, 'UTF-8') > 80 || preg_match('/[<>\x00-\x1f]/u', $appName) === 1)) {
            throw new \InvalidArgumentException('PWA uygulama adı düz metin ve en fazla 80 karakter olmalı.');
        }
        $messages = $this->validateMessages($pack['messages'] ?? [], 'messages');
        $clientMessages = $this->validateMessages($pack['client_messages'] ?? [], 'client_messages');
        if ($messages === [] && $clientMessages === []) {
            throw new \InvalidArgumentException('Dil paketi en az bir çeviri girdisi içermeli.');
        }
        return [
            'format' => 'warext-language-pack',
            'version' => 1,
            'code' => $code,
            'name' => $name,
            'native_name' => $nativeName,
            'direction' => $direction,
            'app_name' => $appName,
            'messages' => $messages,
            'client_messages' => $clientMessages,
        ];
    }

    /** @return array<string,string> */
    private function validateMessages(mixed $input, string $field): array
    {
        if (!is_array($input) || count($input) > self::MAX_MESSAGES) {
            throw new \InvalidArgumentException("{$field} alanı en fazla " . self::MAX_MESSAGES . ' metin içermeli.');
        }
        $result = [];
        foreach ($input as $source => $translation) {
            if (!is_string($source) || $source === '' || mb_strlen($source, 'UTF-8') > 1000
                || !is_string($translation) || mb_strlen($translation, 'UTF-8') > 3000
                || preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f]/u', $translation) === 1
                || preg_match('/<\/?[a-z][^>]*>/iu', $translation) === 1) {
                throw new \InvalidArgumentException("{$field} alanında geçersiz kaynak veya çeviri metni var.");
            }
            $sourceTokens = $this->tokens($source);
            if ($translation !== '' && $sourceTokens !== $this->tokens($translation)) {
                throw new \InvalidArgumentException('Çevirilerdeki {değişken} yer tutucuları kaynak metinle aynı olmalı.');
            }
            $result[$source] = trim($translation);
        }
        return $result;
    }

    /** @return list<string> */
    private function tokens(string $value): array
    {
        preg_match_all('/\{[a-zA-Z0-9_]+\}/', $value, $matches);
        $tokens = array_values(array_unique($matches[0] ?? []));
        sort($tokens);
        return $tokens;
    }

    private function plainLabel(mixed $value, string $field): string
    {
        $label = trim(is_string($value) ? $value : '');
        if ($label === '' || mb_strlen($label, 'UTF-8') > 80 || preg_match('/[<>\x00-\x1f]/u', $label) === 1) {
            throw new \InvalidArgumentException("{$field} düz metin ve en fazla 80 karakter olmalı.");
        }
        return $label;
    }

    private function assertCode(string $code): void
    {
        if (preg_match(self::CODE_PATTERN, $code) !== 1) {
            throw new \InvalidArgumentException('Dil kodu küçük harfli BCP-47 biçiminde olmalı; örnek: de veya pt-br.');
        }
    }

    /** @return list<string> */
    private function builtInCodes(): array
    {
        $files = glob($this->root() . '/resources/lang/*.php') ?: [];
        $codes = [];
        foreach ($files as $file) {
            $code = basename($file, '.php');
            if (!in_array($code, ['en-client', 'en-completion'], true)
                && preg_match(self::CODE_PATTERN, $code) === 1) {
                $codes[] = $code;
            }
        }
        sort($codes);
        return array_values(array_unique($codes));
    }

    /** @return array<string,string> */
    private function packFiles(): array
    {
        $files = glob($this->packDirectory() . '/*.json') ?: [];
        $result = [];
        foreach ($files as $file) {
            $code = basename($file, '.json');
            if (preg_match(self::CODE_PATTERN, $code) === 1 && !in_array($code, $this->builtInCodes(), true)) {
                $result[$code] = $file;
            }
        }
        return $result;
    }

    /** @return array<string,mixed>|null */
    private function readPack(string $path): ?array
    {
        $raw = @file_get_contents($path);
        if (!is_string($raw) || strlen($raw) > self::MAX_UPLOAD_BYTES) {
            return null;
        }
        try {
            $pack = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
            if (!is_array($pack)) {
                return null;
            }
            return $this->decodeAndValidate($raw);
        } catch (\Throwable) {
            return null;
        }
    }

    private function uploadError(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Dil dosyası 2 MB sınırını aşmamalı.',
            UPLOAD_ERR_PARTIAL => 'Dil dosyası eksik yüklendi.',
            UPLOAD_ERR_NO_FILE => 'Yüklenecek JSON dil dosyasını seç.',
            default => 'Dil dosyası yüklenemedi.',
        };
    }

    private function packDirectory(): string
    {
        return $this->root() . '/storage/languages';
    }

    private function protectDirectory(string $directory): void
    {
        $rule = "Options -Indexes\n<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n";
        $path = $directory . '/.htaccess';
        if (!is_file($path)) {
            file_put_contents($path, $rule, LOCK_EX);
        }
        $index = $directory . '/index.html';
        if (!is_file($index)) {
            file_put_contents($index, '', LOCK_EX);
        }
    }

    private function root(): string
    {
        return $this->basePath ?? dirname(__DIR__, 3);
    }
}
