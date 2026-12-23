<?php

namespace App\Support\Text;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Formatted text written in the dashboard's editor, in a form that is safe to store and to show.
 *
 * `clean()` turns anything the editor (or a hostile request) sends into one small, fixed vocabulary of HTML:
 *
 *   blocks    p, h2, h3, blockquote (with alignment and indent), ul / ol / checklists, call-out boxes
 *             (div[data-callout]), a divider (hr), a picture (img[data-file]), a video card (div[data-youtube]),
 *             a simple table
 *   inline    bold, italic, underline, strike-through, sub- and superscript, text and highlight colours, three
 *             text sizes, links, and links shown as buttons
 *
 * Everything else is removed (scripts and their text, event handlers, styles, unknown tags are unwrapped), so the
 * result can be printed as it is and the mobile app only has to understand this vocabulary.
 *
 * `toPlain()` is the same text without formatting (lists as "• " lines, links as "text (address)"). It is what the
 * old plain columns, lists, exports, searches, push notifications and older app versions keep reading.
 */
final class RichText
{
    /** Longest formatted text accepted (the tags make it longer than the 4,000 readable characters). */
    public const MAX_HTML = 60000;

    public const MAX_IMAGES = 12;

    public const MAX_TABLE_ROWS = 30;

    public const MAX_TABLE_COLUMNS = 6;

    public const MAX_CELL_LENGTH = 300;

    private const DEPTH_LIMIT = 24;

    private const CALLOUTS = ['info' => 'ℹ️ ', 'tip' => '💡 ', 'warning' => '⚠️ ', 'danger' => '⛔ '];

    private const SIZES = ['small', 'large', 'huge'];

    /** Elements dropped together with everything inside them. */
    private const DROP = ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'template', 'noscript', 'textarea', 'select', 'title', 'head', 'link', 'meta', 'form', 'button', 'input', 'audio', 'video', 'canvas', 'applet'];

    /** Elements that start a new line of their own. */
    private const BLOCKS = ['p', 'div', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote', 'li', 'ul', 'ol', 'pre', 'section', 'article', 'header', 'footer', 'tr', 'table', 'hr', 'figure'];

    /** What a rendered top-level piece starts with when it is a block of its own. */
    private const BLOCK_START = '#^<(?:p|h2|h3|ul|ol|blockquote|div|hr|table|img)[\s>/]#';

    /** Safe, canonical HTML. An empty string when nothing readable is left. */
    public static function clean(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }

        $out = '';
        $run = '';
        foreach (self::body($html)->childNodes as $node) {
            $piece = self::render($node, 0);
            if ($piece !== '' && preg_match(self::BLOCK_START, $piece)) {
                $out .= self::wrapRun($run).$piece;
                $run = '';
            } else {
                $run .= $piece;
            }
        }
        $out .= self::wrapRun($run);

        // Empty paragraphs at either end are just the editor's blank lines.
        $out = preg_replace('#^(?:<(p|h2|h3|blockquote)(?: [^>]*)?><br></\1>)+|(?:<(p|h2|h3|blockquote)(?: [^>]*)?><br></\2>)+$#', '', $out) ?? $out;
        $out = self::limitImages($out);

        return self::hasContent($out) ? $out : '';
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

    /**
     * Stored (canonical) HTML made ready to print on a dashboard page: pictures get their address and video cards
     * become links with their thumbnail. `$imageUrl` maps a stored file name to its address.
     */
    public static function forDisplay(?string $html, callable $imageUrl): string
    {
        $html = (string) $html;
        if ($html === '') {
            return '';
        }

        $html = preg_replace_callback('#<img data-file="([^"]+)"( alt="[^"]*")?>#', function ($m) use ($imageUrl) {
            return '<img src="'.e($imageUrl(html_entity_decode($m[1]))).'" data-file="'.$m[1].'"'.($m[2] ?? '').' loading="lazy">';
        }, $html) ?? $html;

        return preg_replace_callback('#<div data-youtube="([A-Za-z0-9_-]{11})"></div>#', function ($m) {
            $id = $m[1];

            return '<a class="rt-video" href="https://www.youtube.com/watch?v='.$id.'" target="_blank" rel="noopener noreferrer">'
                .'<img src="https://img.youtube.com/vi/'.$id.'/hqdefault.jpg" alt="Video" loading="lazy"><span aria-hidden="true">▶</span></a>';
        }, $html) ?? $html;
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

    /** Loose text or inline tags between blocks (pasted fragments) get a paragraph of their own. */
    private static function wrapRun(string $run): string
    {
        return trim(str_replace('<br>', '', $run)) === '' ? '' : '<p>'.$run.'</p>';
    }

    private static function hasContent(string $html): bool
    {
        return self::toPlain($html) !== '' || str_contains($html, '<hr>') || str_contains($html, '<img ') || str_contains($html, 'data-youtube=');
    }

    private static function limitImages(string $html): string
    {
        $count = 0;

        return preg_replace_callback('#<img data-file="[^"]+"(?: alt="[^"]*")?>#', function ($m) use (&$count) {
            return ++$count > self::MAX_IMAGES ? '' : $m[0];
        }, $html) ?? $html;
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

        // Pieces that are not made of their children.
        switch ($tag) {
            case 'br':
                return '<br>';
            case 'hr':
                return '<hr>';
            case 'img':
                return self::picture($node);
            case 'table':
                return self::table($node);
        }
        if ($tag === 'div' && ($id = self::youtubeId($node->getAttribute('data-youtube')))) {
            return '<div data-youtube="'.$id.'"></div>';
        }
        if ($tag === 'figure') {
            // A picture wrapped in a figure: keep the picture (and its caption as the description).
            $picture = $node->getElementsByTagName('img')->item(0);

            return $picture instanceof DOMElement ? self::picture($picture, self::visibleText($node)) : '';
        }

        $children = '';
        foreach ($node->childNodes as $child) {
            $children .= self::render($child, $depth + 1);
        }

        $attributes = self::blockAttributes($node);

        return match ($tag) {
            'p', 'section', 'article', 'pre', 'tr' => self::block('p', $children, $attributes),
            'div' => self::callout($node, $children, $attributes),
            'h1', 'h2' => self::block('h2', $children, $attributes),
            'h3', 'h4', 'h5', 'h6' => self::block('h3', $children, $attributes),
            'blockquote' => self::block('blockquote', $children, $attributes),
            'ul' => $children === '' ? '' : '<ul'.(self::isChecklist($node) ? ' data-check="1"' : '').'>'.$children.'</ul>',
            'ol' => $children === '' ? '' : '<ol>'.$children.'</ol>',
            'li' => '<li'.self::itemAttributes($node, $attributes).'>'.$children.'</li>',
            'strong', 'b' => self::inline('strong', $children),
            'em', 'i' => self::inline('em', $children),
            'u', 'ins' => self::inline('u', $children),
            's', 'strike', 'del' => self::inline('s', $children),
            'sub' => self::inline('sub', $children),
            'sup' => self::inline('sup', $children),
            'a' => self::link($node, $children),
            'span', 'font' => self::spanStyles($node, $children),
            default => $children,
        };
    }

    private static function block(string $tag, string $children, string $attributes): string
    {
        return $children === '' ? '' : "<{$tag}{$attributes}>{$children}</{$tag}>";
    }

    private static function inline(string $tag, string $children): string
    {
        return trim(strip_tags($children)) === '' && ! str_contains($children, '<br>') ? $children : "<{$tag}>{$children}</{$tag}>";
    }

    /** `data-indent` and the alignment, in a fixed order, for the elements that can have them. */
    private static function blockAttributes(DOMElement $node): string
    {
        $indent = 0;
        if (preg_match('/ql-indent-(\d)/', $node->getAttribute('class'), $m)) {
            $indent = (int) $m[1];
        } elseif (ctype_digit($node->getAttribute('data-indent'))) {
            $indent = (int) $node->getAttribute('data-indent');
        }
        $indent = min(4, $indent);

        $align = self::alignment($node);

        return ($indent > 0 ? ' data-indent="'.$indent.'"' : '').($align ? ' style="text-align:'.$align.'"' : '');
    }

    private static function isChecklist(DOMElement $list): bool
    {
        return $list->getAttribute('data-check') === '1' || $list->getAttribute('data-checked') !== '';
    }

    private static function itemAttributes(DOMElement $item, string $attributes): string
    {
        $parent = $item->parentNode;
        $done = '';
        if ($parent instanceof DOMElement && self::isChecklist($parent)) {
            $state = $item->getAttribute('data-done') ?: $item->getAttribute('data-checked') ?: $parent->getAttribute('data-checked');
            $done = in_array($state, ['1', 'true'], true) ? ' data-done="1"' : '';
        }

        return $attributes.$done;
    }

    private static function callout(DOMElement $node, string $children, string $attributes): string
    {
        $kind = strtolower($node->getAttribute('data-callout'));
        if (isset(self::CALLOUTS[$kind])) {
            return $children === '' ? '' : '<div data-callout="'.$kind.'">'.$children.'</div>';
        }

        return self::block('p', $children, $attributes);
    }

    private static function youtubeId(string $value): ?string
    {
        return preg_match('/^[A-Za-z0-9_-]{11}$/', $value) ? $value : null;
    }

    private static function picture(DOMElement $node, string $caption = ''): string
    {
        $file = trim($node->getAttribute('data-file'));
        if ($file === '') {
            // Some editors keep the address: only a picture of this app's images folder counts.
            $path = (string) parse_url($node->getAttribute('src'), PHP_URL_PATH);
            $file = str_contains($path, '/images/') ? basename($path) : '';
        }
        if (! preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,120}\.(jpe?g|png|gif|webp)$/i', $file)) {
            return '';
        }

        $alt = trim(preg_replace('/\s+/u', ' ', $node->getAttribute('alt') ?: $caption) ?? '');
        $alt = mb_substr($alt, 0, 200);

        return '<img data-file="'.e($file).'"'.($alt !== '' ? ' alt="'.e($alt).'"' : '').'>';
    }

    /** A simple table: rows of plain text cells, the first row a heading row when it is made of header cells. */
    private static function table(DOMElement $table): string
    {
        $rows = [];
        foreach ($table->getElementsByTagName('tr') as $row) {
            $cells = [];
            $heading = false;
            foreach ($row->childNodes as $cell) {
                if (! $cell instanceof DOMElement || ! in_array(strtolower($cell->tagName), ['td', 'th'], true)) {
                    continue;
                }
                $heading = $heading || strtolower($cell->tagName) === 'th';
                $text = trim(preg_replace('/\s+/u', ' ', self::visibleText($cell)) ?? '');
                $cells[] = mb_substr(str_replace("\u{00A0}", ' ', $text), 0, self::MAX_CELL_LENGTH);
                if (count($cells) >= self::MAX_TABLE_COLUMNS) {
                    break;
                }
            }
            if ($cells !== []) {
                $rows[] = [$cells, $heading && $rows === []];
            }
            if (count($rows) >= self::MAX_TABLE_ROWS) {
                break;
            }
        }
        if ($rows === []) {
            return '';
        }

        $out = '<table>';
        foreach ($rows as [$cells, $heading]) {
            $tag = $heading ? 'th' : 'td';
            $out .= '<tr>'.implode('', array_map(fn ($cell) => "<{$tag}>".e($cell)."</{$tag}>", $cells)).'</tr>';
        }

        return $out.'</table>';
    }

    /** The words inside an element, without the text of scripts and the like. */
    private static function visibleText(DOMNode $node): string
    {
        if ($node->nodeType === XML_TEXT_NODE || $node->nodeType === XML_CDATA_SECTION_NODE) {
            return $node->nodeValue ?? '';
        }
        if (! $node instanceof DOMElement || in_array(strtolower($node->tagName), self::DROP, true)) {
            return '';
        }

        $text = '';
        foreach ($node->childNodes as $child) {
            $text .= self::visibleText($child);
        }

        return $text;
    }

    private static function link(DOMElement $node, string $children): string
    {
        $href = trim($node->getAttribute('href'));
        if ($children === '' || ! preg_match('#^(https?://|mailto:|tel:)#i', $href) || preg_match('/[\x00-\x20"<>]/', $href)) {
            return $children;
        }
        $button = $node->getAttribute('data-button') === '1' || str_contains($node->getAttribute('class'), 'rx-linkbutton');

        return '<a href="'.e($href).'"'.($button ? ' data-button="1"' : '').' target="_blank" rel="noopener noreferrer">'.$children.'</a>';
    }

    /** `<span>` (or Quill's colour spans) with a valid text colour, highlight and/or size; anything else is unwrapped. */
    private static function spanStyles(DOMElement $node, string $children): string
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
        $size = null;
        if (preg_match('/ql-size-(small|large|huge)/', $node->getAttribute('class'), $m)) {
            $size = $m[1];
        } elseif (preg_match('/font-size\s*:\s*(small|large|huge)\b/', $style, $m)) {
            $size = $m[1];
        }
        if ($size !== null && in_array($size, self::SIZES, true)) {
            $rules[] = 'font-size:'.$size;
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
        if ($tag === 'hr') {
            return "\n— — —\n\n";
        }
        if ($tag === 'img') {
            $alt = trim($node->getAttribute('alt'));

            return $alt !== '' ? "[Picture: {$alt}]\n\n" : '';
        }
        if ($tag === 'div' && ($id = self::youtubeId($node->getAttribute('data-youtube')))) {
            return "▶ Video: https://www.youtube.com/watch?v={$id}\n\n";
        }
        if ($tag === 'table') {
            return self::plainTable($node);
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
            $parent = $node->parentNode instanceof DOMElement ? $node->parentNode : null;
            $ordered = $parent && strtolower($parent->tagName) === 'ol';
            $checklist = $parent && self::isChecklist($parent);
            $done = in_array($node->getAttribute('data-done') ?: $node->getAttribute('data-checked') ?: ($parent ? $parent->getAttribute('data-checked') : ''), ['1', 'true'], true);
            $bullet = $checklist ? ($done ? '☑ ' : '☐ ') : ($ordered ? ($number ?? 1).'. ' : '• ');

            return $bullet.trim($text)."\n";
        }
        if ($tag === 'div' && isset(self::CALLOUTS[strtolower($node->getAttribute('data-callout'))])) {
            return self::CALLOUTS[strtolower($node->getAttribute('data-callout'))].trim($text)."\n\n";
        }
        if (in_array($tag, self::BLOCKS, true)) {
            $isList = in_array($tag, ['ul', 'ol'], true);
            $nested = $node->parentNode instanceof DOMElement && strtolower($node->parentNode->tagName) === 'li';

            return $nested ? $text : ($isList ? $text."\n" : $text."\n\n");
        }

        return $text;
    }

    private static function plainTable(DOMElement $table): string
    {
        $lines = [];
        foreach ($table->getElementsByTagName('tr') as $row) {
            $cells = [];
            foreach ($row->childNodes as $cell) {
                if ($cell instanceof DOMElement && in_array(strtolower($cell->tagName), ['td', 'th'], true)) {
                    $cells[] = trim(preg_replace('/\s+/u', ' ', self::visibleText($cell)) ?? '');
                }
            }
            if ($cells !== []) {
                $lines[] = implode(' | ', $cells);
            }
        }

        return $lines === [] ? '' : implode("\n", $lines)."\n\n";
    }
}
