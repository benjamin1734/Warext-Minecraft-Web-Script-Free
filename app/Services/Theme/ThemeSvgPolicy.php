<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Theme;

final class ThemeSvgPolicy
{
    /** @var list<string> */
    private const FORBIDDEN_ELEMENTS = [
        'script', 'style', 'foreignobject', 'iframe', 'object', 'embed',
        'audio', 'video', 'canvas',
    ];

    public static function assertSafe(string $svg): void
    {
        if (
            $svg === ''
            || str_contains($svg, '<!DOCTYPE')
            || str_contains($svg, '<!ENTITY')
            || str_contains(strtolower($svg), '<?xml-stylesheet')
        ) {
            throw new \InvalidArgumentException('SVG contains a forbidden document feature.');
        }

        $previous = libxml_use_internal_errors(true);
        try {
            $document = new \DOMDocument();
            if (!$document->loadXML($svg, LIBXML_NONET | LIBXML_NOBLANKS | LIBXML_NOERROR | LIBXML_NOWARNING)) {
                throw new \InvalidArgumentException('SVG is not valid XML.');
            }

            $root = $document->documentElement;
            if (strtolower($root->localName) !== 'svg') {
                throw new \InvalidArgumentException('SVG root element is invalid.');
            }

            foreach ($document->getElementsByTagName('*') as $element) {
                if (in_array(strtolower($element->localName), self::FORBIDDEN_ELEMENTS, true)) {
                    throw new \InvalidArgumentException('SVG contains a forbidden element.');
                }

                foreach ($element->attributes as $attribute) {
                    $name = strtolower($attribute->nodeName);
                    $value = trim($attribute->value);
                    $lowerValue = strtolower($value);

                    if (str_starts_with($name, 'on')) {
                        throw new \InvalidArgumentException('SVG event handler attributes are forbidden.');
                    }

                    if (
                        str_contains($lowerValue, 'javascript:')
                        || str_contains($lowerValue, 'data:text/html')
                        || str_contains($lowerValue, 'url(')
                    ) {
                        throw new \InvalidArgumentException('SVG contains an unsafe URI or resource reference.');
                    }

                    if (in_array($name, ['href', 'xlink:href', 'src'], true)
                        && $value !== ''
                        && !str_starts_with($value, '#')) {
                        throw new \InvalidArgumentException('SVG external references are forbidden.');
                    }

                    if ($name === 'style' && (
                        str_contains($lowerValue, 'expression(')
                        || str_contains($lowerValue, '@import')
                    )) {
                        throw new \InvalidArgumentException('SVG inline style contains an unsafe expression.');
                    }
                }
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }
}
