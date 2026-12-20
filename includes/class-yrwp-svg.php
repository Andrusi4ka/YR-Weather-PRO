<?php

namespace YRWP;

if (!defined('ABSPATH')) exit;

/**
 * Cleans an uploaded SVG icon, which the site prints in its pages: only what
 * draws is kept. Anything not on the lists goes, so nothing in it can run.
 */
class Svg
{
    private const ELEMENTS = [
        'svg', 'g', 'defs', 'symbol', 'use', 'title', 'desc', 'style', 'switch',
        'path', 'circle', 'ellipse', 'rect', 'line', 'polyline', 'polygon', 'text', 'tspan',
        'lineargradient', 'radialgradient', 'stop', 'clippath', 'mask', 'pattern', 'marker', 'filter',
        'animate', 'animatetransform', 'animatemotion', 'mpath',
    ];

    /** Elements inside a filter: feGaussianBlur and the like, without feImage, which fetches. */
    private const FILTER_PART = '/^fe(?!image$)[a-z]+$/';

    private const MAX_SIZE = 500 * KB_IN_BYTES;

    /**
     * @param string $svg File.
     * @return string The clean one, '' when it is not an SVG.
     */
    public static function clean(string $svg): string
    {
        if (strlen($svg) > self::MAX_SIZE || !class_exists('DOMDocument') || stripos($svg, '<!ENTITY') !== false) {
            return '';
        }
        // Drawing programs put a DOCTYPE in: not needed, and it may fetch.
        $svg = trim((string) preg_replace('/<!DOCTYPE[^>\[]*(\[[^\]]*\])?[^>]*>/i', '', $svg));

        $document = new \DOMDocument();
        $errors = libxml_use_internal_errors(true);
        $is_read = $svg !== '' && $document->loadXML($svg, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($errors);

        $root = $is_read ? $document->documentElement : null;
        if (!$root || strtolower($root->localName) !== 'svg') {
            return '';
        }
        self::clean_element($root);

        return (string) $document->saveXML($root);
    }

    private static function clean_element(\DOMElement $element): void
    {
        foreach (iterator_to_array($element->attributes, false) as $attribute) {
            if (!self::is_safe_attribute($attribute, $element)) {
                $element->removeAttributeNode($attribute);
            }
        }

        foreach (iterator_to_array($element->childNodes, false) as $child) {
            if ($child instanceof \DOMElement && self::is_safe_element($child)) {
                self::clean_element($child);
            } elseif (!$child instanceof \DOMText || $child instanceof \DOMCdataSection) {
                // Comments, instructions, CDATA: the page's HTML reads them otherwise than XML does.
                self::drop($child);
            }
        }
    }

    /** CDATA (around styles) stays as plain text, where it cannot hold a tag. */
    private static function drop(\DOMNode $node): void
    {
        if ($node instanceof \DOMCdataSection && strpos($node->data, '<') === false) {
            $node->parentNode->replaceChild($node->ownerDocument->createTextNode($node->data), $node);
            return;
        }
        $node->parentNode->removeChild($node);
    }

    private static function is_safe_element(\DOMElement $element): bool
    {
        $name = strtolower($element->localName);
        if (!in_array($name, self::ELEMENTS, true) && !preg_match(self::FILTER_PART, $name)) {
            return false;
        }
        // Its text is CSS of the whole page once the icon is in it.
        if ($name === 'style') {
            return self::is_safe_css($element->textContent);
        }

        // An animation may set any attribute, a link's address too.
        return strpos($name, 'animate') !== 0 || !preg_match('/^(on|.*href)/i', trim($element->getAttribute('attributeName')));
    }

    private static function is_safe_attribute(\DOMAttr $attribute, \DOMElement $element): bool
    {
        $name = strtolower($attribute->localName);
        if (strpos($name, 'on') === 0) {
            return false;
        }
        if ($name === 'href') {
            return strpos(trim($attribute->value), '#') === 0;
        }

        return self::is_safe_css($attribute->value);
    }

    /** No addresses but those inside the file ("url(#shadow)"), no scripts. Backslashes may hide either. */
    private static function is_safe_css(string $css): bool
    {
        return !preg_match('/url\s*\(\s*["\']?\s*(?!["\'\s#])|@import|javascript:|expression\s*\(|<|\\\\/i', $css);
    }
}
