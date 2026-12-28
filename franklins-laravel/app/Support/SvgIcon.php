<?php

namespace App\Support;

use DOMDocument;
use DOMElement;

/**
 * A small one-colour icon kept as SVG code, such as that of a product tag. Only shapes are kept: scripts, styles, links, images and
 * event attributes are dropped. Every colour becomes currentColor, so an icon always has the colour of the text beside it.
 */
class SvgIcon
{
    private const SHAPES = ['g', 'path', 'circle', 'ellipse', 'rect', 'line', 'polyline', 'polygon'];

    private const COLOURS = ['fill', 'stroke'];

    /** Attributes and what their value may look like. */
    private const ATTRIBUTES = [
        'viewBox' => '/^[\d\s.,-]+$/',
        'd' => '/^[MmZzLlHhVvCcSsQqTtAaEe\d\s.,+-]+$/',
        'points' => '/^[\d\s.,eE+-]+$/',
        'transform' => '/^[a-zA-Z\d\s.,()+-]+$/',
        'fill-rule' => '/^(nonzero|evenodd)$/',
        'clip-rule' => '/^(nonzero|evenodd)$/',
        'stroke-linecap' => '/^(butt|round|square)$/',
        'stroke-linejoin' => '/^(miter|round|bevel)$/',
    ];

    private const NUMBERS = ['x', 'y', 'x1', 'y1', 'x2', 'y2', 'cx', 'cy', 'r', 'rx', 'ry', 'width', 'height', 'stroke-width', 'opacity', 'fill-opacity', 'stroke-opacity'];

    /** Safe SVG code without a size or name of its own, or null when it isn't an icon. */
    public static function clean(?string $svg): ?string
    {
        // Icon files may start with an XML line or a comment. A document type is never needed and could bring in entities.
        $svg = trim((string) preg_replace('/<\?xml.*?\?>|<!--.*?-->/s', '', (string) $svg));
        if (! str_starts_with($svg, '<svg') || str_contains($svg, '<!')) {
            return null;
        }
        $document = new DOMDocument;
        $before = libxml_use_internal_errors(true);
        $loaded = $document->loadXML($svg, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($before);

        $root = $document->documentElement;
        if (! $loaded || $root?->localName !== 'svg') {
            return null;
        }
        $shapes = self::shapes($root);
        $attributes = self::attributes($root, ['x', 'y', 'width', 'height']);
        if ($shapes === '' || ! str_contains($attributes, ' viewBox=')) {
            return null;
        }
        // Shapes without a fill are black by default.
        $fill = $root->hasAttribute('fill') ? '' : ' fill="currentColor"';

        return '<svg xmlns="http://www.w3.org/2000/svg"'.$attributes.$fill.'>'.$shapes.'</svg>';
    }

    private static function shapes(DOMElement $parent): string
    {
        $html = '';
        foreach ($parent->childNodes as $child) {
            if (! $child instanceof DOMElement || ! in_array($child->localName, self::SHAPES, true)) {
                continue;
            }
            $inside = $child->localName === 'g' ? self::shapes($child) : '';
            if ($child->localName !== 'g' || $inside !== '') {
                $html .= '<'.$child->localName.self::attributes($child).($inside === '' ? '/>' : '>'.$inside.'</g>');
            }
        }

        return $html;
    }

    /** @param  list<string>  $except */
    private static function attributes(DOMElement $element, array $except = []): string
    {
        $html = '';
        foreach ($element->attributes as $attribute) {
            $name = $attribute->nodeName;
            $value = trim($attribute->value);
            if (in_array($name, $except, true)) {
                continue;
            }
            if (in_array($name, self::COLOURS, true)) {
                $html .= ' '.$name.'="'.(in_array($value, ['none', 'transparent'], true) ? 'none' : 'currentColor').'"';
            } elseif (preg_match(self::ATTRIBUTES[$name] ?? (in_array($name, self::NUMBERS, true) ? '/^-?[\d.]+(px|%)?$/' : '/^(?!)/'), $value) === 1) {
                $html .= ' '.$name.'="'.e($value).'"';
            }
        }

        return $html;
    }
}
