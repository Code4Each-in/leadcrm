<?php

namespace App\Support;

use DOMDocument;
use DOMElement;

/**
 * Keeps the basic formatting a rich text editor produces (paragraphs,
 * bold / italic / underline, lists, links) and drops everything else -
 * scripts, styles, event handlers and any other attribute. Notes are
 * shown as HTML in Notes & Documents, so this runs before one is saved.
 */
class HtmlSanitizer
{
    private const ALLOWED_TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'strike',
        'ul', 'ol', 'li', 'a', 'blockquote', 'h3', 'h4', 'span',
    ];

    public static function clean(?string $html): string
    {
        $html = trim((string) $html);

        if ($html === '') {
            return '';
        }

        // Drop the contents of script / style blocks, not just the tags.
        $html = preg_replace('#<(script|style|iframe|object|embed|template)\b[^>]*>.*?</\1\s*>#is', '', $html);
        $html = strip_tags($html, self::ALLOWED_TAGS);

        $dom = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8"?><div id="__root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $dom->getElementById('__root') ?? $dom->getElementsByTagName('div')->item(0);

        if (!$root) {
            return '';
        }

        foreach (iterator_to_array($root->getElementsByTagName('*')) as $element) {
            /** @var DOMElement $element */
            $href = $element->tagName === 'a' ? trim($element->getAttribute('href')) : null;

            foreach (iterator_to_array($element->attributes) as $attribute) {
                $element->removeAttribute($attribute->name);
            }

            if ($href !== null && preg_match('#^(https?://|mailto:)#i', $href)) {
                $element->setAttribute('href', $href);
                $element->setAttribute('target', '_blank');
                $element->setAttribute('rel', 'noopener noreferrer');
            }
        }

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $dom->saveHTML($child);
        }

        return trim($out);
    }

    /** True when the HTML has no visible text. */
    public static function isBlank(?string $html): bool
    {
        return trim(html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8'), " \t\n\r\0\x0B\u{00A0}") === '';
    }
}
