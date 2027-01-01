<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Content;

final class ContentSanitizer
{
    /** @var array<string,true> */
    private array $allowed = [
        'p' => true, 'br' => true, 'strong' => true, 'b' => true,
        'em' => true, 'i' => true, 'u' => true, 's' => true,
        'ul' => true, 'ol' => true, 'li' => true, 'blockquote' => true,
        'code' => true, 'pre' => true, 'h2' => true, 'h3' => true,
        'h4' => true, 'a' => true, 'img' => true, 'details' => true,
        'summary' => true,
    ];

    public function sanitize(string $html): string
    {
        $html = trim($html);
        if ($html === '') {
            return '';
        }

        $hasHtml = preg_match('/<\/?(?:p|div|br|strong|b|em|i|u|s|h[1-6]|ul|ol|li|blockquote|pre|code|details|summary|a|img)\b/i', $html) === 1;
        $hasBbcode = preg_match('/\[(?:b|i|u|s|heading|list|quote|code|url|img|spoiler)(?:=|\])/i', $html) === 1;
        if ($hasBbcode) {
            $html = $hasHtml ? $this->convertMixedBbcode($html) : $this->bbcodeToHtml($html);
        }
        $document = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML(
            '<?xml encoding="utf-8" ?><div id="warext-root">' . $html . '</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $document->getElementById('warext-root');
        if (!$root instanceof \DOMElement) {
            return '';
        }

        $this->cleanChildren($root);

        $result = '';
        foreach ($root->childNodes as $child) {
            $result .= (string) $document->saveHTML($child);
        }

        return trim($result);
    }

    private function bbcodeToHtml(string $value): string
    {
        $stash = [];
        $hold = static function (string $html) use (&$stash): string {
            $key = "\x1A" . count($stash) . "\x1A";
            $stash[] = $html;
            return $key;
        };
        $value = preg_replace_callback('/\[SPOILER\]([\s\S]*?)\[\/SPOILER\]/i', function (array $m) use ($hold): string {
            return $hold('<details><summary>Spoiler</summary><div>' . $this->bbcodeToHtml(trim($m[1])) . '</div></details>');
        }, $value) ?? $value;
        $value = preg_replace_callback('/\[CODE\]([\s\S]*?)\[\/CODE\]/i', static fn(array $m): string => $hold('<pre><code>' . htmlspecialchars($m[1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</code></pre>'), $value) ?? $value;
        $value = preg_replace_callback('/\[QUOTE(?:=([^\]]{1,120}))?\]([\s\S]*?)\[\/QUOTE\]/i', static function (array $m) use ($hold): string {
            $author = trim((string) ($m[1] ?? ''));
            $body = trim((string) $m[2]);
            $heading = $author === '' ? '' : '<p><strong>' . htmlspecialchars($author, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</strong></p>';
            return $hold('<blockquote>' . $heading . '<p>' . nl2br(htmlspecialchars($body, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), false) . '</p></blockquote>');
        }, $value) ?? $value;
        $value = preg_replace_callback('/\[URL=(https?:\/\/[^\]\s]{1,2048})\]([\s\S]*?)\[\/URL\]/i', static function (array $m) use ($hold): string {
            $url = htmlspecialchars($m[1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            return $hold('<a href="' . $url . '">' . htmlspecialchars($m[2], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</a>');
        }, $value) ?? $value;
        $value = preg_replace_callback('/\[IMG\]((?:https:\/\/[^\s\[\]]{1,2048}|\/uploads\/editor-media\/[a-f0-9]{40}\.(?:jpg|png|gif|webp)))\[\/IMG\]/i', static function (array $m) use ($hold): string {
            $src = htmlspecialchars($m[1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            return $hold('<img src="' . $src . '" alt="İçerik görseli" loading="lazy">');
        }, $value) ?? $value;
        $value = htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        foreach (['B'=>'strong','I'=>'em','U'=>'u','S'=>'s'] as $bb => $tag) {
            $value = preg_replace('/\[' . $bb . '\]([\s\S]*?)\[\/' . $bb . '\]/i', '<' . $tag . '>$1</' . $tag . '>', $value) ?? $value;
        }
        $value = preg_replace('/\[HEADING\]([\s\S]*?)\[\/HEADING\]/i', '<h2>$1</h2>', $value) ?? $value;
        $value = preg_replace_callback('/\[LIST(?:=1)?\]([\s\S]*?)\[\/LIST\]/i', static function (array $m): string {
            $items = preg_split('/\[\*\]/', $m[1]) ?: [];
            $html = '';
            foreach ($items as $item) {
                $item = trim($item);
                if ($item !== '') $html .= '<li>' . nl2br($item, false) . '</li>';
            }
            return $html === '' ? '' : (str_starts_with(strtoupper($m[0]), '[LIST=') ? '<ol>' : '<ul>') . $html . (str_starts_with(strtoupper($m[0]), '[LIST=') ? '</ol>' : '</ul>');
        }, $value) ?? $value;
        $value = nl2br($value, false);
        return preg_replace_callback('/\x1A(\d+)\x1A/', static fn(array $m): string => $stash[(int) $m[1]] ?? '', $value) ?? $value;
    }

    private function convertMixedBbcode(string $value): string
    {
        $stash = [];
        $hold = static function (string $html) use (&$stash): string {
            $key = "\x1A" . count($stash) . "\x1A";
            $stash[] = $html;
            return $key;
        };
        $value = preg_replace_callback('/\[CODE\]([\s\S]*?)\[\/CODE\]/i', static fn(array $m): string => $hold('<pre><code>' . htmlspecialchars($m[1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</code></pre>'), $value) ?? $value;
        $value = preg_replace_callback('/\[SPOILER\]([\s\S]*?)\[\/SPOILER\]/i', function (array $m) use ($hold): string {
            return $hold('<details><summary>Spoiler</summary><div>' . $this->convertMixedBbcode(trim($m[1])) . '</div></details>');
        }, $value) ?? $value;
        $value = preg_replace_callback('/\[QUOTE(?:=([^\]]{1,120}))?\]([\s\S]*?)\[\/QUOTE\]/i', static function (array $m) use ($hold): string {
            $author = trim((string) ($m[1] ?? ''));
            $heading = $author === '' ? '' : '<p><strong>' . htmlspecialchars($author, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</strong></p>';
            return $hold('<blockquote>' . $heading . $m[2] . '</blockquote>');
        }, $value) ?? $value;
        $value = preg_replace_callback('/\[URL=(https?:\/\/[^\]\s]{1,2048})\]([\s\S]*?)\[\/URL\]/i', static function (array $m) use ($hold): string {
            $url = htmlspecialchars($m[1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            return $hold('<a href="' . $url . '">' . htmlspecialchars($m[2], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</a>');
        }, $value) ?? $value;
        $value = preg_replace_callback('/\[IMG\]((?:https:\/\/[^\s\[\]]{1,2048}|\/uploads\/editor-media\/[a-f0-9]{40}\.(?:jpg|png|gif|webp)))\[\/IMG\]/i', static function (array $m) use ($hold): string {
            $src = htmlspecialchars($m[1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            return $hold('<img src="' . $src . '" alt="İçerik görseli" loading="lazy">');
        }, $value) ?? $value;
        foreach (['B' => 'strong', 'I' => 'em', 'U' => 'u', 'S' => 's'] as $bb => $tag) {
            $value = preg_replace('/\[' . $bb . '\]([\s\S]*?)\[\/' . $bb . '\]/i', '<' . $tag . '>$1</' . $tag . '>', $value) ?? $value;
        }
        $value = preg_replace('/\[HEADING\]([\s\S]*?)\[\/HEADING\]/i', '<h2>$1</h2>', $value) ?? $value;
        $value = preg_replace_callback('/\[LIST(?:=1)?\]([\s\S]*?)\[\/LIST\]/i', static function (array $m): string {
            $items = preg_split('/\[\*\]/', $m[1]) ?: [];
            $html = '';
            foreach ($items as $item) {
                $item = trim($item);
                if ($item !== '') {
                    $html .= '<li>' . $item . '</li>';
                }
            }
            return $html === '' ? '' : (str_starts_with(strtoupper($m[0]), '[LIST=') ? '<ol>' : '<ul>') . $html . (str_starts_with(strtoupper($m[0]), '[LIST=') ? '</ol>' : '</ul>');
        }, $value) ?? $value;
        return preg_replace_callback('/\x1A(\d+)\x1A/', static fn(array $m): string => $stash[(int) $m[1]] ?? '', $value) ?? $value;
    }

    public function plainText(string $html): string
    {
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    private function cleanChildren(\DOMNode $parent): void
    {
        for ($node = $parent->firstChild; $node !== null;) {
            $next = $node->nextSibling;

            if ($node instanceof \DOMComment) {
                $parent->removeChild($node);
                $node = $next;
                continue;
            }

            if ($node instanceof \DOMElement) {
                $tag = strtolower($node->tagName);
                if (!isset($this->allowed[$tag])) {
                    if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math'], true)) {
                        $parent->removeChild($node);
                    } else {
                        while ($node->firstChild !== null) {
                            $parent->insertBefore($node->firstChild, $node);
                        }
                        $parent->removeChild($node);
                    }
                    $node = $next;
                    continue;
                }

                $this->cleanAttributes($node, $tag);
                if ($tag === 'img' && !$node->hasAttribute('src')) {
                    $parent->removeChild($node);
                    $node = $next;
                    continue;
                }
                $this->cleanChildren($node);
            }

            $node = $next;
        }
    }

    private function cleanAttributes(\DOMElement $element, string $tag): void
    {
        $names = [];
        foreach ($element->attributes as $attribute) {
            $names[] = $attribute->name;
        }

        foreach ($names as $name) {
            if ($tag === 'a' && in_array($name, ['href', 'title'], true)) {
                continue;
            }
            if ($tag === 'img' && in_array($name, ['src', 'alt', 'title'], true)) {
                continue;
            }
            $element->removeAttribute($name);
        }

        if ($tag === 'img') {
            $src = trim($element->getAttribute('src'));
            $scheme = strtolower((string) parse_url($src, PHP_URL_SCHEME));
            $localEditorImage = preg_match('#^/uploads/editor-media/[a-f0-9]{40}\.(?:jpg|png|gif|webp)$#', $src) === 1;
            if (!$localEditorImage && ($src === '' || $scheme !== 'https' || parse_url($src, PHP_URL_HOST) === null)) {
                $element->removeAttribute('src');
            }
            $element->setAttribute('loading', 'lazy');
            return;
        }

        if ($tag !== 'a') {
            return;
        }

        $href = trim($element->getAttribute('href'));
        if ($href === '' || !$this->safeHref($href)) {
            $element->removeAttribute('href');
        }

        if ($element->hasAttribute('href')) {
            $element->setAttribute('rel', 'nofollow noopener noreferrer');
        }
    }

    private function safeHref(string $href): bool
    {
        if (str_starts_with($href, '//')) {
            return false;
        }
        if (str_starts_with($href, '/') || str_starts_with($href, '#')) {
            return true;
        }

        $scheme = strtolower((string) parse_url($href, PHP_URL_SCHEME));
        return in_array($scheme, ['http', 'https', 'mailto'], true);
    }
}
