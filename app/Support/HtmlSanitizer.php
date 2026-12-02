<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Allow-list HTML sanitiser for administrator-authored article bodies.
 *
 * The body is stored as HTML so the editor can produce headings, lists,
 * tables and media. Everything outside the allow-list is removed: scripts,
 * styles, event handlers, embedded objects, javascript: URLs and iframes from
 * hosts other than YouTube/Vimeo. Text inside a removed wrapper is preserved
 * by unwrapping rather than deleting it.
 */
class HtmlSanitizer
{
    /** Elements removed together with their children. */
    private const DANGEROUS_TAGS = [
        'script', 'style', 'object', 'embed', 'form', 'input', 'button', 'select',
        'textarea', 'link', 'meta', 'base', 'svg', 'math', 'noscript', 'template',
    ];

    /** Tags that may stay; anything else is unwrapped. */
    private const ALLOWED_TAGS = [
        'p', 'br', 'hr', 'strong', 'b', 'em', 'i', 'u', 's', 'small', 'mark',
        'h2', 'h3', 'h4', 'h5', 'blockquote', 'cite',
        'ul', 'ol', 'li', 'a', 'img', 'figure', 'figcaption',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td', 'caption',
        'div', 'span', 'pre', 'code',
        'video', 'source', 'iframe',
    ];

    /** @var array<string, array<int, string>> */
    private const ALLOWED_ATTRIBUTES = [
        'a' => ['href', 'title', 'target', 'rel'],
        'img' => ['src', 'alt', 'title', 'width', 'height'],
        'iframe' => ['src', 'title', 'width', 'height', 'allow', 'allowfullscreen'],
        'video' => ['src', 'poster', 'controls', 'width', 'height', 'preload'],
        'source' => ['src', 'type'],
        'blockquote' => ['cite'],
        'td' => ['colspan', 'rowspan'],
        'th' => ['colspan', 'rowspan', 'scope'],
        'div' => ['class'],
        'p' => ['class'],
        'span' => ['class'],
        'figure' => ['class'],
        'table' => ['class'],
    ];

    private const ALLOWED_IFRAME_HOSTS = [
        'www.youtube.com',
        'youtube.com',
        'www.youtube-nocookie.com',
        'youtube-nocookie.com',
        'player.vimeo.com',
        'vimeo.com',
    ];

    public static function clean(?string $html): string
    {
        $html = trim((string) $html);

        if ($html === '') {
            return '';
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);

        $document->loadHTML(
            '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head>'
            .'<body><div id="sanitizer-root">'.$html.'</div></body></html>',
            LIBXML_NOWARNING | LIBXML_NOERROR,
        );

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $document->getElementById('sanitizer-root');

        if ($root === null) {
            return e(strip_tags($html));
        }

        self::sanitizeChildren($root);

        $output = '';

        foreach ($root->childNodes as $child) {
            $output .= $document->saveHTML($child);
        }

        return trim($output);
    }

    private static function sanitizeChildren(DOMNode $node): void
    {
        // Iterate over a static copy: the live list changes as nodes are removed.
        $children = iterator_to_array($node->childNodes);

        foreach ($children as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->nodeName);

            if (in_array($tag, self::DANGEROUS_TAGS, true)) {
                $node->removeChild($child);

                continue;
            }

            self::sanitizeChildren($child);

            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                self::unwrap($child);

                continue;
            }

            if ($tag === 'iframe' && ! self::isAllowedEmbed($child)) {
                $node->removeChild($child);

                continue;
            }

            self::sanitizeAttributes($child, $tag);
        }
    }

    private static function sanitizeAttributes(DOMElement $element, string $tag): void
    {
        $allowed = self::ALLOWED_ATTRIBUTES[$tag] ?? [];
        $attributes = iterator_to_array($element->attributes);

        foreach ($attributes as $attribute) {
            $name = strtolower($attribute->nodeName);

            if (! in_array($name, $allowed, true)) {
                $element->removeAttribute($attribute->nodeName);

                continue;
            }

            if (in_array($name, ['href', 'src', 'poster', 'cite'], true) && ! self::isSafeUrl($attribute->nodeValue)) {
                $element->removeAttribute($attribute->nodeName);
            }
        }

        if ($tag === 'a') {
            $target = strtolower((string) $element->getAttribute('target'));

            if ($target === '_blank') {
                $element->setAttribute('rel', 'noopener noreferrer');
            }
        }

        if ($tag === 'img') {
            $element->setAttribute('loading', 'lazy');
            $element->setAttribute('decoding', 'async');

            if (! $element->hasAttribute('alt')) {
                $element->setAttribute('alt', '');
            }
        }
    }

    private static function isSafeUrl(?string $url): bool
    {
        $url = trim((string) $url);

        if ($url === '') {
            return false;
        }

        return (bool) preg_match('~^(https?://|mailto:|tel:|/|#)~i', $url);
    }

    private static function isAllowedEmbed(DOMElement $iframe): bool
    {
        $src = trim((string) $iframe->getAttribute('src'));

        if (! preg_match('~^https://([^/]+)/~i', $src, $matches)) {
            return false;
        }

        return in_array(strtolower($matches[1]), self::ALLOWED_IFRAME_HOSTS, true);
    }

    private static function unwrap(DOMElement $element): void
    {
        $parent = $element->parentNode;

        if ($parent === null) {
            return;
        }

        while ($element->firstChild !== null) {
            $parent->insertBefore($element->firstChild, $element);
        }

        $parent->removeChild($element);
    }
}
