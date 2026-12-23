<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\View\Theme;

final readonly class ThemeContext
{
    /** @param array<string,string> $tokens
     *  @param list<string> $styles
     *  @param list<string> $scripts
     *  @param array<string,mixed>|null $manifest
     *  @param array<string,string> $studioSettings
     */
    public function __construct(
        public string $key,
        public string $name,
        public string $description,
        public string $version,
        public string $author,
        public string $license,
        public bool $preview,
        public bool $system,
        public array $tokens,
        public string $cssVariables,
        public array $styles,
        public array $scripts,
        public ?array $manifest,
        public array $studioSettings = [],
        public bool $studioDraftPreview = false
    ) {
    }

    /** @return array{
     * key:string,name:string,description:string,version:string,author:string,license:string,
     * is_preview:bool,is_system:bool,tokens:array<string,string>,css_variables:string,
     * styles:list<string>,scripts:list<string>,manifest:array<string,mixed>|null,
     * studio_settings:array<string,string>,studio_draft_preview:bool
     * } */
    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'name' => $this->name,
            'description' => $this->description,
            'version' => $this->version,
            'author' => $this->author,
            'license' => $this->license,
            'is_preview' => $this->preview,
            'is_system' => $this->system,
            'tokens' => $this->tokens,
            'css_variables' => $this->cssVariables,
            'styles' => $this->styles,
            'scripts' => $this->scripts,
            'manifest' => $this->manifest,
            'studio_settings' => $this->studioSettings,
            'studio_draft_preview' => $this->studioDraftPreview,
        ];
    }
}
