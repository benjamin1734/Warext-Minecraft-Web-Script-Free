<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\View;

use Warext\MinecraftWeb\Services\Localization\Translator;
use Warext\MinecraftWeb\Services\Localization\LocalePackManager;
use Warext\MinecraftWeb\View\Theme\ThemeViewResolver;

final class ViewRenderer
{
    private ?\Closure $sharedProvider = null;
    private ?string $renderThemeKey = null;
    private readonly LocalePackManager $locales;

    public function __construct(
        private readonly string $basePath,
        private readonly ?ThemeViewResolver $themeViews = null,
        ?LocalePackManager $locales = null
    ) {
        $this->locales = $locales ?? new LocalePackManager(dirname($basePath, 2));
    }

    public function setSharedProvider(\Closure $provider): void
    {
        $this->sharedProvider = $provider;
    }

    public function formatDateTime(mixed $value, bool $dateOnly = false): string
    {
        $raw = is_scalar($value) ? trim((string) $value) : '';
        if ($raw === '') {
            return '';
        }

        try {
            $date = new \DateTimeImmutable($raw, new \DateTimeZone('UTC'));
            $timezone = date_default_timezone_get();
            if (!class_exists(\IntlDateFormatter::class)) {
                return $date->setTimezone(new \DateTimeZone($timezone))
                    ->format($dateOnly ? 'd.m.Y' : 'd.m.Y H:i');
            }

            $requestedLocale = $_COOKIE['warext_locale'] ?? 'tr';
            $locale = is_string($requestedLocale) && $this->locales->supports($requestedLocale) ? str_replace('-', '_', $requestedLocale) : 'tr_TR';
            $formatter = new \IntlDateFormatter(
                $locale,
                \IntlDateFormatter::MEDIUM,
                $dateOnly ? \IntlDateFormatter::NONE : \IntlDateFormatter::SHORT,
                $timezone
            );
            $formatted = $formatter->format($date);

            if (is_string($formatted)) {
                return $formatted;
            }

            return $date->setTimezone(new \DateTimeZone($timezone))
                ->format($dateOnly ? 'd.m.Y' : 'd.m.Y H:i');
        } catch (\Throwable) {
            try {
                return (new \DateTimeImmutable($raw, new \DateTimeZone('UTC')))
                    ->setTimezone(new \DateTimeZone(date_default_timezone_get()))
                    ->format($dateOnly ? 'd.m.Y' : 'd.m.Y H:i');
            } catch (\Throwable) {
                return $raw;
            }
        }
    }

    public function dateTimeAttribute(mixed $value): string
    {
        $raw = is_scalar($value) ? trim((string) $value) : '';
        if ($raw === '') {
            return '';
        }

        try {
            return (new \DateTimeImmutable($raw, new \DateTimeZone('UTC')))
                ->setTimezone(new \DateTimeZone(date_default_timezone_get()))
                ->format(\DateTimeInterface::ATOM);
        } catch (\Throwable) {
            return '';
        }
    }

    /** @param array<string,mixed> $data */
    public function render(string $view, array $data = []): string
    {
        $file = $this->themeViews !== null
            ? $this->themeViews->resolve($view, $this->renderThemeKey)
            : $this->coreFile($view);

        extract($data, EXTR_SKIP);
        ob_start();
        require $file;

        $output = (string) ob_get_clean();
        if ($this->renderThemeKey !== null && str_contains(str_replace('\\', '/', $file), '/themes/')) {
            $output = \Warext\MinecraftWeb\View\Theme\ThemeSdk::replaceTokens($output, $data);
        }
        $requestedLocale = $_COOKIE['warext_locale'] ?? 'tr';
        if (is_string($requestedLocale) && $this->locales->supports($requestedLocale)) {
            $output = (new Translator($requestedLocale, $this->locales))->translateHtml($output);
        }
        return $output;
    }

    /** @param array<string,mixed> $data */
    public function page(
        string $view,
        array $data = [],
        string $layout = 'layouts.public',
        bool $themeAware = true
    ): string {
        $shared = $this->sharedProvider !== null
            ? ($this->sharedProvider)()
            : [];

        if (!is_array($shared)) {
            $shared = [];
        }

        $merged = [...$shared, ...$data];
        $previousTheme = $this->renderThemeKey;
        $theme = $merged['theme'] ?? null;
        $this->renderThemeKey = $themeAware && is_array($theme) && is_string($theme['key'] ?? null)
            ? (string) $theme['key']
            : null;

        try {
            $content = $this->render($view, $merged);

            return $this->render(
                $layout,
                [...$merged, 'content' => $content]
            );
        } finally {
            $this->renderThemeKey = $previousTheme;
        }
    }

    /** @param array<string,mixed> $data */
    public function adminPage(
        string $view,
        array $data = []
    ): string {
        return $this->page($view, $data, 'layouts.admin', false);
    }

    private function coreFile(string $view): string
    {
        $file = $this->basePath . '/' . str_replace('.', '/', $view) . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("View not found: {$view}");
        }

        return $file;
    }
}
