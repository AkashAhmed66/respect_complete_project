<?php

namespace App\Support\Text;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Formatted text written in the dashboard's editor, in a form that is safe to store and to show.
 *
 * `clean()` turns anything the editor (or a hostile request) sends into one small, fixed vocabulary of HTML:
 * paragraphs, two heading sizes, bold, italic, underline, strike-through, text and highlight colours, lists, quotes,
 * alignment and links. Everything else is removed (scripts and their text, event handlers, styles, unknown tags are
 * unwrapped), so the result can be printed as it is and the mobile app only has to understand this vocabulary.
 *
 * `toPlain()` is the same text without formatting (lists as "• " lines, links as "text (address)"). It is what the
 * old plain columns, lists, exports, searches, push notifications and older app versions keep reading.
 */
final class RichText
{
    /** Longest formatted text accepted (the tags make it longer than the 4,000 readable characters). */
    public const MAX_HTML = 30000;

    private const DEPTH_LIMIT = 24;

    /** Elements dropped together with everything inside them. */
    private const DROP = ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'template', 'noscript', 'textarea', 'select', 'title', 'head', 'link', 'meta', 'form', 'button', 'input', 'audio', 'video', 'canvas', 'applet'];

    /** Elements that start a new line of their own. */
    private const BLOCKS = ['p', 'div', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote', 'li', 'ul', 'ol', 'pre', 'section', 'article', 'header', 'footer', 'tr', 'table'];

    private const ALIGN = ['center', 'right', 'justify'];

    /** Safe, canonical HTML. An empty string when nothing readable is left. */
    public static function clean(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }

        $out = '';
        foreach (self::body($html)->childNodes as $node) {
            $out .= self::render($node, 0);
        }
        $out = self::wrapStrayText($out);
        // Empty paragraphs at either end are just the editor's blank lines.
        $out = preg_replace('#^(?:<p><br></p>)+|(?:<p><br></p>)+$#', '', $out) ?? $out;

        return self::toPlain($out) === '' ? '' : $out;
    }

    /** Readable text without formatting. */
    public static function toPlain(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }
        if (! str_contains($html, '<') && ! str_contains($html, '&')) {
            return $html;
        }

        $text = '';
        foreach (self::body($html)->childNodes as $node) {
            $text .= self::plain($node, 0);
        }
        $text = str_replace("\u{00A0}", ' ', $text);
        $text = preg_replace("/[ \t]+\n/", "\n", $text) ?? $text;
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;

        return trim($text);
    }

    /** The editor's starting point for text written before formatting existed: its paragraphs and line breaks. */
    public static function fromPlain(?string $text): string
    {
        $text = trim(str_replace(["\r\n", "\r"], "\n", (string) $text));
        if ($text === '') {
            return '';
        }

        return collect(preg_split("/\n{2,}/", $text))
            ->map(fn ($paragraph) => '<p>'.str_replace("\n", '<br>', e($paragraph)).'</p>')
            ->implode('');
    }

    private static function body(string $html): DOMElement
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $document->getElementsByTagName('body')->item(0) ?? $document->createElement('body');
    }

    private static function render(DOMNode $node, int $depth): string
    {
        if ($node->nodeType === XML_TEXT_NODE || $node->nodeType === XML_CDATA_SECTION_NODE) {
            return e(str_replace("\u{00A0}", ' ', $node->nodeValue ?? ''));
        }
        if (! $node instanceof DOMElement || $depth > self::DEPTH_LIMIT) {
            return '';
        }

        $tag = strtolower($node->tagName);
        if (in_array($tag, self::DROP, true)) {
            return '';
        }

        $children = '';
        foreach ($node->childNodes as $child) {
            $children .= self::render($child, $depth + 1);
        }

        $align = self::alignment($node);
        $style = $align ? ' style="text-align:'.$align.'"' : '';

        return match ($tag) {
            'br' => '<br>',
            'p', 'div', 'section', 'article', 'pre', 'tr' => self::block('p', $children, $style),
            'h1', 'h2' => self::block('h2', $children, $style),
            'h3', 'h4', 'h5', 'h6' => self::block('h3', $children, $style),
            'blockquote' => self::block('blockquote', $children, $style),
            'ul' => $children === '' ? '' : '<ul>'.$children.'</ul>',
            'ol' => $children === '' ? '' : '<ol>'.$children.'</ol>',
            'li' => '<li'.$style.'>'.$children.'</li>',
            'strong', 'b' => self::inline('strong', $children),
            'em', 'i' => self::inline('em', $children),
            'u', 'ins' => self::inline('u', $children),
            's', 'strike', 'del' => self::inline('s', $children),
            'a' => self::link($node, $children),
            'span', 'font' => self::colours($node, $children),
            default => $children,
        };
    }

    private static function block(string $tag, string $children, string $style): string
    {
        return $children === '' ? '' : "<{$tag}{$style}>{$children}</{$tag}>";
    }

    private static function inline(string $tag, string $children): string
    {
        return trim(strip_tags($children)) === '' && ! str_contains($children, '<br>') ? $children : "<{$tag}>{$children}</{$tag}>";
    }

    private static function link(DOMElement $node, string $children): string
    {
        $href = trim($node->getAttribute('href'));
        if ($children === '' || ! preg_match('#^(https?://|mailto:|tel:)#i', $href) || preg_match('/[\x00-\x20"<>]/', $href)) {
            return $children;
        }

        return '<a href="'.e($href).'" target="_blank" rel="noopener noreferrer">'.$children.'</a>';
    }

    /** `<span>` (or Quill's colour spans) with a valid text and/or highlight colour; anything else is unwrapped. */
    private static function colours(DOMElement $node, string $children): string
    {
        $style = strtolower($node->getAttribute('style'));
        $rules = [];
        foreach (['color' => '/(?<![-\w])color\s*:\s*([^;]+)/', 'background-color' => '/background(?:-color)?\s*:\s*([^;]+)/'] as $property => $pattern) {
            if (preg_match($pattern, $style, $match) && ($hex = self::hex(trim($match[1])))) {
                $rules[] = $property.':'.$hex;
            }
        }
        if ($node->tagName === 'font' && ($hex = self::hex(strtolower(trim($node->getAttribute('color')))))) {
            $rules[] = 'color:'.$hex;
        }

        return $rules === [] || $children === '' ? $children : '<span style="'.implode(';', array_unique($rules)).'">'.$children.'</span>';
    }

    private static function hex(string $value): ?string
    {
        if (preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/', $value, $m)) {
            return strlen($m[1]) === 3 ? '#'.$m[1][0].$m[1][0].$m[1][1].$m[1][1].$m[1][2].$m[1][2] : '#'.$m[1];
        }
        if (preg_match('/^rgba?\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})\s*(?:,\s*[\d.]+\s*)?\)$/', $value, $m)) {
            return sprintf('#%02x%02x%02x', min(255, (int) $m[1]), min(255, (int) $m[2]), min(255, (int) $m[3]));
        }

        return null;
    }

    private static function alignment(DOMElement $node): ?string
    {
        if (preg_match('/ql-align-(center|right|justify)/', $node->getAttribute('class'), $m)) {
            return $m[1];
        }
        if (preg_match('/text-align\s*:\s*(center|right|justify)/i', $node->getAttribute('style'), $m)) {
            return strtolower($m[1]);
        }

        return null;
    }

    /** Loose text or inline tags at the top level (pasted fragments) get a paragraph of their own. */
    private static function wrapStrayText(string $html): string
    {
        $blocks = '(?:p|h2|h3|ul|ol|blockquote)';
        $parts = preg_split('#(<'.$blocks.'(?:\s[^>]*)?>.*?</'.$blocks.'>)#s', $html, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [];

        return collect($parts)->map(function ($part) use ($blocks) {
            if (preg_match('#^<'.$blocks.'[\s>]#', $part)) {
                return $part;
            }

            return trim(preg_replace('#<br>#', '', $part) ?? '') === '' ? '' : '<p>'.$part.'</p>';
        })->implode('');
    }

    private static function plain(DOMNode $node, int $depth, ?int $number = null): string
    {
        if ($node->nodeType === XML_TEXT_NODE || $node->nodeType === XML_CDATA_SECTION_NODE) {
            return $node->nodeValue ?? '';
        }
        if (! $node instanceof DOMElement || $depth > self::DEPTH_LIMIT) {
            return '';
        }

        $tag = strtolower($node->tagName);
        if (in_array($tag, self::DROP, true)) {
            return '';
        }
        if ($tag === 'br') {
            return "\n";
        }

        $text = '';
        $counter = 0;
        foreach ($node->childNodes as $child) {
            $isItem = $child instanceof DOMElement && strtolower($child->tagName) === 'li';
            $text .= self::plain($child, $depth + 1, $isItem ? ++$counter : null);
        }

        if ($tag === 'a') {
            $href = trim($node->getAttribute('href'));
            $label = trim($text);

            return $href !== '' && $label !== '' && ! str_contains($label, $href) && preg_match('#^(https?://|mailto:|tel:)#i', $href)
                ? $text.' ('.$href.')'
                : $text;
        }
        if ($tag === 'li') {
            $bullet = $node->parentNode instanceof DOMElement && strtolower($node->parentNode->tagName) === 'ol' ? ($number ?? 1).'. ' : '• ';

            return $bullet.trim($text)."\n";
        }
        if (in_array($tag, self::BLOCKS, true)) {
            $isList = in_array($tag, ['ul', 'ol'], true);
            $nested = $node->parentNode instanceof DOMElement && strtolower($node->parentNode->tagName) === 'li';

            return $nested ? $text : ($isList ? $text."\n" : $text."\n\n");
        }

        return $text;
    }
}
