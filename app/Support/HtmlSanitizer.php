<?php

namespace App\Support;

use Dom\Element;
use Dom\HTMLDocument;
use Dom\Node;

/**
 * Whitelist sanitizer for rich-text (Quill) HTML stored in activity descriptions.
 * Keeps formatting tags, drops scripts, event handlers and unsafe URLs.
 */
class HtmlSanitizer
{
    /**
     * Allowed tags mapped to their allowed attributes.
     *
     * @var array<string, list<string>>
     */
    protected const ALLOWED = [
        'p' => ['class', 'style'],
        'br' => [],
        'h1' => ['class'],
        'h2' => ['class'],
        'h3' => ['class'],
        'h4' => ['class'],
        'strong' => [],
        'b' => [],
        'em' => [],
        'i' => [],
        'u' => [],
        's' => [],
        'span' => ['class', 'style'],
        'ul' => ['class'],
        'ol' => ['class'],
        'li' => ['class', 'data-list'],
        'blockquote' => ['class'],
        'pre' => ['class', 'spellcheck'],
        'code' => [],
        'a' => ['href', 'target', 'rel'],
    ];

    /**
     * Tags removed together with their content.
     *
     * @var list<string>
     */
    protected const DROP_WITH_CONTENT = ['script', 'style', 'iframe', 'object', 'embed', 'template', 'noscript', 'svg', 'math'];

    /**
     * Sanitize an HTML fragment.
     */
    public static function clean(?string $html): string
    {
        if (blank($html)) {
            return '';
        }

        $document = HTMLDocument::createFromString(
            '<!DOCTYPE html><html><body>'.$html.'</body></html>',
            LIBXML_NOERROR
        );

        static::cleanChildren($document->body);

        return trim($document->body->innerHTML);
    }

    /**
     * Recursively sanitize child nodes of the given parent.
     */
    protected static function cleanChildren(Node $parent): void
    {
        foreach (iterator_to_array($parent->childNodes) as $node) {
            if ($node->nodeType === XML_COMMENT_NODE) {
                $node->remove();

                continue;
            }

            if (! $node instanceof Element) {
                continue;
            }

            $tag = strtolower($node->localName);

            if (in_array($tag, self::DROP_WITH_CONTENT, true)) {
                $node->remove();

                continue;
            }

            static::cleanChildren($node);

            if (! array_key_exists($tag, self::ALLOWED)) {
                // Unwrap unknown elements but keep their (already cleaned) children.
                while ($node->firstChild) {
                    $parent->insertBefore($node->firstChild, $node);
                }
                $node->remove();

                continue;
            }

            static::cleanAttributes($node, self::ALLOWED[$tag]);
        }
    }

    /**
     * Remove attributes not on the whitelist and neutralise unsafe values.
     *
     * @param  list<string>  $allowed
     */
    protected static function cleanAttributes(Element $element, array $allowed): void
    {
        foreach (iterator_to_array($element->attributes) as $attribute) {
            $name = strtolower($attribute->name);
            $value = trim($attribute->value);

            $isUnsafe = ! in_array($name, $allowed, true)
                || ($name === 'href' && ! static::isSafeUrl($value))
                || ($name === 'style' && preg_match('/expression|url\s*\(|javascript:/i', $value));

            if ($isUnsafe) {
                $element->removeAttribute($attribute->name);
            }
        }

        if (strtolower($element->localName) === 'a' && $element->getAttribute('target') === '_blank') {
            $element->setAttribute('rel', 'noopener noreferrer');
        }
    }

    /**
     * Allow only http(s), mailto, tel, anchors and relative URLs.
     */
    protected static function isSafeUrl(string $url): bool
    {
        $normalized = strtolower(preg_replace('/[\x00-\x20]+/', '', $url));

        if (! preg_match('/^([a-z][a-z0-9+.-]*):/', $normalized, $matches)) {
            return true;
        }

        return in_array($matches[1], ['http', 'https', 'mailto', 'tel'], true);
    }
}
