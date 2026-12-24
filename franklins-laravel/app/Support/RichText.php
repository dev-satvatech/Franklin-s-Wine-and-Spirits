<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

/**
 * Text from the Admin Panel's visual editor. Only simple formatting is kept: whatever else is pasted or sent (scripts, styles,
 * classes, images) is dropped, both when it is saved and when it is shown.
 */
class RichText
{
    private const TAGS = ['p', 'br', 'strong', 'em', 'u', 's', 'h2', 'h3', 'h4', 'ul', 'ol', 'li', 'blockquote', 'a'];

    /** Other names for the same thing. */
    private const SAME = ['b' => 'strong', 'i' => 'em', 'del' => 's', 'strike' => 's', 'h1' => 'h2', 'h5' => 'h4', 'h6' => 'h4', 'div' => 'p'];

    /** Dropped with everything inside them. */
    private const DROPPED = ['script', 'style', 'template', 'iframe', 'object', 'embed', 'svg', 'math', 'noscript', 'head', 'title', 'textarea', 'select'];

    /** Safe HTML, or null when there is no text in it. Text without any formatting stays as it is. */
    public static function clean(?string $html): ?string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return null;
        }
        if (! self::isHtml($html)) {
            return $html; // plain text, made safe when it is shown
        }
        $document = new DOMDocument;
        $before = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8"><body>'.$html.'</body>', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($before);

        $body = $document->getElementsByTagName('body')->item(0);
        $clean = trim($body === null ? '' : self::children($body));

        return self::plain($clean) === '' ? null : $clean;
    }

    /** What a page shows: descriptions from before the editor are plain text and become paragraphs. */
    public static function html(?string $text): string
    {
        $text = trim((string) $text);
        if ($text === '') {
            return '';
        }
        if (! self::isHtml($text)) {
            return implode('', array_map(fn (string $paragraph) => '<p>'.nl2br(e(trim($paragraph)), false).'</p>', preg_split('/\R{2,}/', $text)));
        }

        return (string) self::clean($text);
    }

    /** Without any formatting, for search engines. */
    public static function plain(?string $text): string
    {
        $text = (string) preg_replace('#<(script|style)\b.*?</\1\s*>#is', '', (string) $text);
        if (self::isHtml($text)) {
            $text = html_entity_decode(strip_tags(preg_replace('#<(br|/p|/li|/h\d|/blockquote)\b[^>]*>#i', ' ', $text)), ENT_QUOTES | ENT_HTML5);
        }

        return trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $text));
    }

    private static function isHtml(string $text): bool
    {
        return preg_match('#</?('.implode('|', [...self::TAGS, ...array_keys(self::SAME)]).')\b[^>]*>#i', $text) === 1;
    }

    private static function children(DOMNode $node): string
    {
        $html = '';
        foreach ($node->childNodes as $child) {
            $html .= match (true) {
                // The editor writes some spaces as non-breaking ones, which would keep lines from wrapping.
                $child instanceof DOMText => e(str_replace("\u{00A0}", ' ', $child->textContent)),
                $child instanceof DOMElement => self::element($child),
                default => '',
            };
        }

        return $html;
    }

    private static function element(DOMElement $element): string
    {
        $tag = strtolower($element->tagName);
        $tag = self::SAME[$tag] ?? $tag;
        if (in_array($tag, self::DROPPED, true)) {
            return '';
        }
        $inside = self::children($element);
        if (! in_array($tag, self::TAGS, true)) {
            return $inside;
        }
        if ($tag === 'br') {
            return '<br>';
        }
        if ($tag === 'a') {
            $href = self::address($element->getAttribute('href'));

            return $href === null ? $inside : '<a href="'.e($href).'">'.$inside.'</a>';
        }

        return trim($inside) === '' ? '' : "<{$tag}>{$inside}</{$tag}>";
    }

    /** A web address, an email address, a phone number or a page of this website. */
    private static function address(string $href): ?string
    {
        $href = trim($href);

        return preg_match('#^(https?://|mailto:|tel:|/(?![/\\\\])|\#)[^\s<>"]*$#i', $href) === 1 ? $href : null;
    }
}
