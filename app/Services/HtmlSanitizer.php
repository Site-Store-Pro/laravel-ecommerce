<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;

class HtmlSanitizer
{
    /**
     * Allowed rich-text HTML tags for Knowledge Base articles.
     *
     * @var array<string, array<int, string>>
     */
    private const ALLOWED_TAGS = [
        'h1'         => ['class', 'id'],
        'h2'         => ['class', 'id'],
        'h3'         => ['class', 'id'],
        'h4'         => ['class', 'id'],
        'h5'         => ['class', 'id'],
        'h6'         => ['class', 'id'],
        'p'          => ['class'],
        'br'         => [],
        'hr'         => ['class'],
        'div'        => ['class'],
        'span'       => ['class'],
        'strong'     => ['class'],
        'b'          => ['class'],
        'em'         => ['class'],
        'i'          => ['class'],
        'u'          => ['class'],
        's'          => ['class'],
        'small'      => ['class'],
        'sub'        => [],
        'sup'        => [],
        'code'       => ['class'],
        'pre'        => ['class'],
        'blockquote' => ['class'],
        'ul'         => ['class'],
        'ol'         => ['class', 'start'],
        'li'         => ['class'],
        'a'          => ['href', 'title', 'target', 'rel', 'class'],
        'img'        => ['src', 'alt', 'title', 'width', 'height', 'class'],
        'table'      => ['class'],
        'thead'      => ['class'],
        'tbody'      => ['class'],
        'tfoot'      => ['class'],
        'tr'         => ['class'],
        'th'         => ['class', 'colspan', 'rowspan', 'scope'],
        'td'         => ['class', 'colspan', 'rowspan'],
        'figure'     => ['class'],
        'figcaption' => ['class'],
    ];

    /**
     * Tags whose entire subtree (including text content) must be removed.
     *
     * @var array<int, string>
     */
    private const DROP_CONTENT_TAGS = [
        'script',
        'style',
        'iframe',
        'object',
        'embed',
        'applet',
        'svg',
        'math',
        'template',
        'noscript',
        'form',
        'input',
        'button',
        'textarea',
        'select',
        'option',
        'link',
        'meta',
        'base',
        'head',
        'title',
    ];

    public static function sanitize(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        $previousErrors = libxml_use_internal_errors(true);

        $wrapped = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>' . $html . '</body></html>';
        $dom->loadHTML($wrapped, LIBXML_HTML_NODEFDTD | LIBXML_NONET);

        libxml_clear_errors();
        libxml_use_internal_errors($previousErrors);

        $body = $dom->getElementsByTagName('body')->item(0);
        if (! $body) {
            return e($html);
        }

        self::cleanNode($body);

        $output = '';
        foreach ($body->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        return $output;
    }

    private static function cleanNode(DOMNode $parent): void
    {
        $children = [];
        foreach ($parent->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $node) {
            if ($node->nodeType === XML_COMMENT_NODE) {
                $parent->removeChild($node);
                continue;
            }

            if ($node->nodeType !== XML_ELEMENT_NODE) {
                continue;
            }

            /** @var DOMElement $node */
            $tag = strtolower($node->tagName);

            if (in_array($tag, self::DROP_CONTENT_TAGS, true)) {
                $parent->removeChild($node);
                continue;
            }

            self::cleanNode($node);

            if (! array_key_exists($tag, self::ALLOWED_TAGS)) {
                while ($node->firstChild) {
                    $parent->insertBefore($node->firstChild, $node);
                }
                $parent->removeChild($node);
                continue;
            }

            $allowedAttrs = self::ALLOWED_TAGS[$tag];
            $attrsToRemove = [];

            foreach ($node->attributes as $attr) {
                $attrName = strtolower($attr->nodeName);

                if (str_starts_with($attrName, 'on') || ! in_array($attrName, $allowedAttrs, true)) {
                    $attrsToRemove[] = $attr->nodeName;
                    continue;
                }

                if ($attrName === 'href' || $attrName === 'src') {
                    if (! self::isSafeUrl($attr->nodeValue, $attrName === 'src')) {
                        $attrsToRemove[] = $attr->nodeName;
                    }
                }
            }

            foreach ($attrsToRemove as $attrName) {
                $node->removeAttribute($attrName);
            }

            if ($tag === 'a' && strtolower($node->getAttribute('target')) === '_blank') {
                $node->setAttribute('rel', 'noopener noreferrer');
            }
        }
    }

    private static function isSafeUrl(string $url, bool $isImageSrc): bool
    {
        $trimmed = trim(html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $normalized = preg_replace('/[\x00-\x20]+/', '', strtolower($trimmed)) ?? '';

        if ($normalized === '') {
            return false;
        }

        if (str_starts_with($normalized, '/') && ! str_starts_with($normalized, '//')) {
            return true;
        }
        if (! $isImageSrc && str_starts_with($normalized, '#')) {
            return true;
        }

        if (str_starts_with($normalized, 'http://') || str_starts_with($normalized, 'https://')) {
            return true;
        }

        if (! $isImageSrc && str_starts_with($normalized, 'mailto:')) {
            return true;
        }

        return false;
    }
}
