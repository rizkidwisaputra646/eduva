<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;

class HtmlSanitizer
{
    private const ALLOWED_TAGS = [
        'p', 'br', 'div', 'span', 'strong', 'b', 'em', 'i', 'u',
        's', 'strike', 'del', 'ol', 'ul', 'li', 'sub', 'sup',
        'blockquote', 'code', 'pre', 'img',
    ];

    /**
     * Sanitize rich text HTML to prevent XSS and disallow base64 data URIs.
     */
    public static function sanitize(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        // If plain text with no HTML tags, preserve newlines safely
        if ($html === strip_tags($html)) {
            return trim($html);
        }

        $previousErrorState = libxml_use_internal_errors(true);

        $dom = new DOMDocument('1.0', 'UTF-8');
        $wrapped = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body><div id="__eduva_root__">' . $html . '</div></body></html>';
        $dom->loadHTML(mb_convert_encoding($wrapped, 'HTML-ENTITIES', 'UTF-8'), LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);

        $root = $dom->getElementById('__eduva_root__');
        if (! $root) {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrorState);
            return e(strip_tags($html));
        }

        self::sanitizeNode($root);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        libxml_clear_errors();
        libxml_use_internal_errors($previousErrorState);

        return trim($output);
    }

    /**
     * Check whether sanitized HTML contains meaningful text or at least one image.
     */
    public static function hasVisibleContent(?string $html): bool
    {
        if ($html === null) {
            return false;
        }

        if (preg_match('/<img\b[^>]*>/i', $html)) {
            return true;
        }

        $plain = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plain = preg_replace('/\x{00A0}|\s+/u', '', $plain);

        return $plain !== '';
    }

    private static function sanitizeNode(DOMNode $node): void
    {
        if (! $node->hasChildNodes()) {
            return;
        }

        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child instanceof DOMElement) {
                $tag = strtolower($child->tagName);

                if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                    // Completely drop dangerous containers and their contents
                    if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'form', 'link', 'meta'], true)) {
                        $node->removeChild($child);
                        continue;
                    }
                    // Otherwise unwrap unknown formatting tags
                    self::sanitizeNode($child);
                    while ($child->firstChild) {
                        $node->insertBefore($child->firstChild, $child);
                    }
                    $node->removeChild($child);
                    continue;
                }

                self::sanitizeAttributes($child, $tag);
                self::sanitizeNode($child);

                // Drop img tags whose src was stripped
                if ($tag === 'img' && ! $child->hasAttribute('src')) {
                    $node->removeChild($child);
                }
            }
        }
    }

    private static function sanitizeAttributes(DOMElement $el, string $tag): void
    {
        $toRemove = [];
        foreach ($el->attributes as $attr) {
            $name = strtolower($attr->name);
            $value = trim($attr->value);

            if (str_starts_with($name, 'on')) {
                $toRemove[] = $attr->name;
                continue;
            }

            if ($tag === 'img') {
                if ($name === 'src') {
                    if (! self::isSafeImageSrc($value)) {
                        $toRemove[] = $attr->name;
                    }
                } elseif (in_array($name, ['alt', 'width', 'height'], true)) {
                    if ($name === 'width' || $name === 'height') {
                        if (! preg_match('/^\d+(%|px)?$/', $value)) {
                            $toRemove[] = $attr->name;
                        }
                    }
                } elseif ($name === 'style') {
                    $cleanStyle = self::sanitizeStyle($value, ['width', 'max-width', 'height']);
                    if ($cleanStyle === '') {
                        $toRemove[] = $attr->name;
                    } else {
                        $el->setAttribute('style', $cleanStyle);
                    }
                } elseif ($name === 'class') {
                    $el->setAttribute('class', preg_replace('/[^a-zA-Z0-9_\-\s]/', '', $value));
                } else {
                    $toRemove[] = $attr->name;
                }
            } elseif (in_array($tag, ['p', 'div', 'span', 'ol', 'ul', 'li'], true) && $name === 'style') {
                $cleanStyle = self::sanitizeStyle($value, ['text-align']);
                if ($cleanStyle === '') {
                    $toRemove[] = $attr->name;
                } else {
                    $el->setAttribute('style', $cleanStyle);
                }
            } else {
                $toRemove[] = $attr->name;
            }
        }

        foreach ($toRemove as $attrName) {
            $el->removeAttribute($attrName);
        }
    }

    private static function isSafeImageSrc(string $src): bool
    {
        if ($src === '' || preg_match('/^(data|javascript|vbscript):/i', $src)) {
            return false;
        }

        // Allow internal authorized media paths
        if (str_starts_with($src, '/quiz-media/')) {
            return true;
        }

        // Allow safe http/https URLs if explicitly pasted
        if (preg_match('/^https?:\/\//i', $src)) {
            return true;
        }

        return false;
    }

    private static function sanitizeStyle(string $style, array $allowedProps): string
    {
        $parts = array_filter(array_map('trim', explode(';', $style)));
        $safe = [];

        foreach ($parts as $part) {
            if (! str_contains($part, ':')) {
                continue;
            }
            [$prop, $val] = array_map('trim', explode(':', $part, 2));
            $prop = strtolower($prop);
            $valLower = strtolower($val);

            if (! in_array($prop, $allowedProps, true)) {
                continue;
            }

            if ($prop === 'text-align' && in_array($valLower, ['left', 'center', 'right', 'justify'], true)) {
                $safe[] = "text-align: {$valLower}";
            } elseif (in_array($prop, ['width', 'max-width', 'height'], true) && preg_match('/^(\d+(px|%|rem|em)|auto)$/', $valLower)) {
                $safe[] = "{$prop}: {$valLower}";
            }
        }

        return implode('; ', $safe);
    }
}
