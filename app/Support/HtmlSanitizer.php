<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Reduces rich-text HTML to a safe whitelist of formatting tags, so content
 * written in the admin editor can be rendered unescaped on the storefront.
 */
class HtmlSanitizer
{
    private const ALLOWED = [
        'p' => [], 'br' => [], 'h2' => [], 'h3' => [], 'h4' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [],
        'u' => [], 's' => [], 'ul' => [], 'ol' => [], 'li' => [], 'blockquote' => [], 'hr' => [],
        'a' => ['href', 'target'], 'img' => ['src', 'alt'],
        'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [], 'th' => [], 'td' => [],
    ];

    /** Short headings (slider titles): line breaks, emphasis and styled spans only. */
    private const INLINE = [
        'br' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 'span' => ['class'],
    ];

    /** Removed together with everything inside them. */
    private const DROPPED = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'select', 'textarea', 'svg', 'math', 'template'];

    public static function clean(?string $html): string
    {
        return self::sanitize($html, self::ALLOWED);
    }

    public static function inline(?string $html): string
    {
        return self::sanitize($html, self::INLINE);
    }

    /** @param array<string, list<string>> $allowed tag => allowed attributes */
    private static function sanitize(?string $html, array $allowed): string
    {
        if (blank($html)) {
            return '';
        }

        $doc = new DOMDocument;
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        $root = $doc->getElementById('root');
        self::walk($root, $allowed);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }

        return trim($out);
    }

    /** @param array<string, list<string>> $allowed */
    private static function walk(DOMNode $node, array $allowed): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child->nodeType === XML_COMMENT_NODE) {
                $node->removeChild($child);
                continue;
            }
            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, self::DROPPED)) {
                $node->removeChild($child);
                continue;
            }

            self::walk($child, $allowed);

            if (! array_key_exists($tag, $allowed)) {
                // Keep the text of unknown wrappers such as <div> or <span>.
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }

            foreach (iterator_to_array($child->attributes) as $attribute) {
                $name = strtolower($attribute->name);
                if (! in_array($name, $allowed[$tag]) || (in_array($name, ['href', 'src']) && ! self::safeUrl($attribute->value))) {
                    $child->removeAttribute($attribute->name);
                }
            }

            if ($tag === 'a' && $child->getAttribute('target') === '_blank') {
                $child->setAttribute('rel', 'noopener noreferrer');
            } elseif ($tag === 'a') {
                $child->removeAttribute('target');
            }
        }
    }

    private static function safeUrl(string $url): bool
    {
        $url = trim($url);

        return (bool) preg_match('#^(https?://|mailto:|tel:|/|\#)#i', $url);
    }
}
