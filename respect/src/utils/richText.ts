/**
 * Formatted text written in the dashboard's editor, as the API sends it (`description_html`, `details_html`).
 *
 * The dashboard cleans that text into a small fixed vocabulary of HTML before it is stored:
 *   blocks  paragraphs, two heading sizes, quotes (with alignment and indent), bulleted, numbered and check lists,
 *           call-out boxes, a divider, pictures, YouTube cards and simple tables
 *   inline  bold, italic, underline, strike-through, sub/superscript, text and highlight colours, three text sizes,
 *           links, and links that are shown as buttons
 * This parser reads exactly that vocabulary into plain data that `RichText` draws with ordinary views. It is not an
 * HTML engine: nothing is executed, loaded or styled beyond what is listed here, and anything else is ignored.
 */

export type Align = 'left' | 'center' | 'right' | 'justify';
export type CalloutTone = 'info' | 'tip' | 'warning' | 'danger';
export type TextSize = 'small' | 'large' | 'huge';

export interface Span {
  text?: string;
  /** A line break inside a paragraph. */
  br?: boolean;
  bold?: boolean;
  italic?: boolean;
  underline?: boolean;
  strike?: boolean;
  script?: 'sub' | 'super';
  size?: TextSize;
  /** `#rrggbb` */
  color?: string;
  /** `#rrggbb` */
  background?: string;
  /** A web, mail or phone address. */
  href?: string;
  /** The link is drawn as a button (when it is alone on its line). */
  button?: boolean;
}

export interface ListItem {
  /** 0 for the first level. */
  level: number;
  /** What leads the item: a bullet, its number, or a box. */
  marker: 'bullet' | 'ordered' | 'check';
  done?: boolean;
  align?: Align;
  indent?: number;
  spans: Span[];
}

export type RichBlock =
  | {
      kind: 'paragraph' | 'heading' | 'subheading' | 'quote';
      align?: Align;
      indent?: number;
      spans: Span[];
    }
  | { kind: 'callout'; tone: CalloutTone; spans: Span[] }
  | { kind: 'list'; items: ListItem[] }
  | { kind: 'divider' }
  | { kind: 'video'; id: string }
  | { kind: 'image'; src: string; alt: string }
  | { kind: 'table'; header: boolean; rows: string[][] };

const SKIP = new Set([
  'script',
  'style',
  'iframe',
  'object',
  'embed',
  'svg',
  'template',
  'noscript',
  'head',
  'title',
]);

const ENTITIES: Record<string, string> = {
  amp: '&',
  lt: '<',
  gt: '>',
  quot: '"',
  apos: "'",
  nbsp: ' ',
};

function decode(text: string): string {
  return text.replace(
    /&(#x[0-9a-f]+|#\d+|[a-z]+);/gi,
    (match, name: string) => {
      if (name[0] === '#') {
        const code =
          name[1] === 'x' || name[1] === 'X'
            ? parseInt(name.slice(2), 16)
            : parseInt(name.slice(1), 10);
        return Number.isFinite(code) && code > 0 && code < 0x110000
          ? String.fromCodePoint(code)
          : match;
      }
      return ENTITIES[name.toLowerCase()] ?? match;
    },
  );
}

const attr = (attributes: string, name: string): string | undefined => {
  const found = new RegExp(
    `(?:^|\\s)${name}\\s*=\\s*(?:"([^"]*)"|'([^']*)'|([^\\s"'>]+))`,
    'i',
  ).exec(attributes);
  const value = found ? found[1] ?? found[2] ?? found[3] : undefined;
  return value === undefined ? undefined : decode(value);
};

const HEX = /^#[0-9a-f]{6}$/i;
const TONES: CalloutTone[] = ['info', 'tip', 'warning', 'danger'];
const SIZES: TextSize[] = ['small', 'large', 'huge'];

const cssValue = (style: string | undefined, property: string) => {
  const found = new RegExp(`(?:^|;)\\s*${property}\\s*:\\s*([^;]+)`, 'i').exec(
    style ?? '',
  );
  return found ? found[1].trim() : undefined;
};

const alignOf = (attributes: string): Align | undefined => {
  const value = cssValue(attr(attributes, 'style'), 'text-align');
  return value === 'center' || value === 'right' || value === 'justify'
    ? value
    : undefined;
};

const indentOf = (attributes: string): number | undefined => {
  const value = Number(attr(attributes, 'data-indent'));
  return Number.isInteger(value) && value > 0 ? Math.min(4, value) : undefined;
};

export const isSafeLink = (href: string | undefined): href is string =>
  !!href && /^(https?:\/\/|mailto:|tel:)/i.test(href.trim());

const TOKEN =
  /<(\/?)([a-zA-Z][a-zA-Z0-9]*)((?:\s[^<>]*?)?)\s*(\/?)>|<!--[\s\S]*?-->|([^<]+|<)/g;

/** Does the text carry formatting worth drawing (any tag at all)? */
export const looksFormatted = (value: string | null | undefined): boolean =>
  !!value && /<[a-z][^>]*>/i.test(value);

type Current = {
  kind: 'paragraph' | 'heading' | 'subheading' | 'quote' | 'callout' | 'item';
  align?: Align;
  indent?: number;
  tone?: CalloutTone;
  marker?: ListItem['marker'];
  done?: boolean;
  spans: Span[];
  level: number;
};

export function parseRichText(html: string | null | undefined): RichBlock[] {
  if (!html) {
    return [];
  }

  const blocks: RichBlock[] = [];
  let current: Current | null = null;
  const lists: { marker: ListItem['marker']; items: ListItem[] }[] = [];
  let table: {
    rows: string[][];
    header: boolean;
    row: string[] | null;
    cell: string | null;
  } | null = null;

  const marks = {
    bold: 0,
    italic: 0,
    underline: 0,
    strike: 0,
    scripts: [] as ('sub' | 'super')[],
    sizes: [] as TextSize[],
    colors: [] as string[],
    backgrounds: [] as string[],
    links: [] as { href: string; button: boolean }[],
  };
  const tagMarks: { tag: string; undo: () => void }[] = [];
  let skipping: string | null = null;

  const trimEnd = (spans: Span[]) => {
    for (let i = spans.length - 1; i >= 0; i--) {
      const span = spans[i];
      if (span.br) {
        return;
      }
      if (span.text !== undefined) {
        span.text = span.text.replace(/\s+$/, '');
        if (span.text !== '') {
          return;
        }
        spans.pop();
      }
    }
  };

  const flush = () => {
    if (!current) {
      return;
    }
    const { kind, align, indent, spans, level, tone, marker, done } = current;
    current = null;
    trimEnd(spans);
    const onlyBreak = spans.length > 0 && spans.every(span => span.br);
    if (kind === 'item') {
      if (spans.length > 0 && lists.length > 0) {
        lists[lists.length - 1].items.push({
          level,
          marker: marker ?? 'bullet',
          done,
          align,
          indent,
          spans,
        });
      }
      return;
    }
    if (spans.length === 0) {
      return;
    }
    // A paragraph that is only a line break is the editor's blank line: kept as a short gap.
    const content = onlyBreak ? [{ br: true }] : spans;
    if (kind === 'callout') {
      blocks.push({ kind, tone: tone ?? 'info', spans: content });
    } else {
      blocks.push({ kind, align, indent, spans: content });
    }
  };

  const start = (
    kind: Current['kind'],
    extra: Partial<Current> = {},
    level = 0,
  ) => {
    flush();
    current = { kind, spans: [], level, ...extra };
  };

  const pushText = (raw: string) => {
    if (table) {
      if (table.cell !== null) {
        table.cell += decode(raw);
      }
      return;
    }
    let text = decode(raw).replace(/\s+/g, ' ');
    if (!current) {
      if (text.trim() === '') {
        return;
      }
      current = { kind: 'paragraph', spans: [], level: 0 };
    }
    if (current.spans.length === 0) {
      text = text.replace(/^\s+/, '');
    }
    if (text === '') {
      return;
    }
    const span: Span = { text };
    if (marks.bold > 0) span.bold = true;
    if (marks.italic > 0) span.italic = true;
    if (marks.underline > 0) span.underline = true;
    if (marks.strike > 0) span.strike = true;
    const script = marks.scripts[marks.scripts.length - 1];
    const size = marks.sizes[marks.sizes.length - 1];
    const color = marks.colors[marks.colors.length - 1];
    const background = marks.backgrounds[marks.backgrounds.length - 1];
    const link = marks.links[marks.links.length - 1];
    if (script) span.script = script;
    if (size) span.size = size;
    if (color) span.color = color;
    if (background) span.background = background;
    if (link && link.href) {
      span.href = link.href;
      if (link.button) span.button = true;
    }
    current.spans.push(span);
  };

  /** Marks switched on by an inline tag, with how to switch them off again. */
  const inline = (tag: string, attributes: string) => {
    switch (tag) {
      case 'strong':
      case 'b':
        marks.bold++;
        return () => marks.bold--;
      case 'em':
      case 'i':
        marks.italic++;
        return () => marks.italic--;
      case 'u':
      case 'ins':
        marks.underline++;
        return () => marks.underline--;
      case 's':
      case 'strike':
      case 'del':
        marks.strike++;
        return () => marks.strike--;
      case 'sub':
      case 'sup':
        marks.scripts.push(tag === 'sub' ? 'sub' : 'super');
        return () => marks.scripts.pop();
      case 'a': {
        const href = attr(attributes, 'href');
        marks.links.push({
          href: isSafeLink(href) ? href.trim() : '',
          button: attr(attributes, 'data-button') === '1',
        });
        return () => marks.links.pop();
      }
      case 'span': {
        const style = attr(attributes, 'style');
        const color = cssValue(style, 'color');
        const background = cssValue(style, 'background-color');
        const size = cssValue(style, 'font-size') as TextSize | undefined;
        marks.colors.push(
          color && HEX.test(color)
            ? color
            : marks.colors[marks.colors.length - 1] ?? '',
        );
        marks.backgrounds.push(
          background && HEX.test(background)
            ? background
            : marks.backgrounds[marks.backgrounds.length - 1] ?? '',
        );
        marks.sizes.push(
          size && SIZES.includes(size)
            ? size
            : marks.sizes[marks.sizes.length - 1] ?? ('' as TextSize),
        );
        return () => {
          marks.colors.pop();
          marks.backgrounds.pop();
          marks.sizes.pop();
        };
      }
      default:
        return null;
    }
  };

  let match: RegExpExecArray | null;
  TOKEN.lastIndex = 0;
  while ((match = TOKEN.exec(html)) !== null) {
    const [, closing, rawTag, attributes = '', selfClosing, text] = match;

    if (text !== undefined) {
      if (!skipping) {
        pushText(text);
      }
      continue;
    }
    if (!rawTag) {
      continue; // a comment
    }

    const tag = rawTag.toLowerCase();
    if (skipping) {
      if (closing && tag === skipping) {
        skipping = null;
      }
      continue;
    }
    if (SKIP.has(tag) && !closing && !selfClosing) {
      skipping = tag;
      continue;
    }

    // ---- Tables: only their text is kept, cell by cell ----
    if (table || (tag === 'table' && !closing)) {
      if (tag === 'table') {
        if (!closing) {
          flush();
          table = { rows: [], header: false, row: null, cell: null };
        } else if (table) {
          const rows = table.rows.filter(row => row.length > 0);
          if (rows.length > 0) {
            blocks.push({ kind: 'table', header: table.header, rows });
          }
          table = null;
        }
      } else if (tag === 'tr') {
        if (!closing) {
          table!.row = [];
        } else if (table!.row) {
          table!.rows.push(table!.row);
          table!.row = null;
        }
      } else if (tag === 'td' || tag === 'th') {
        if (!closing) {
          if (tag === 'th' && table!.rows.length === 0) {
            table!.header = true;
          }
          table!.cell = '';
        } else if (table!.cell !== null) {
          (table!.row ?? (table!.row = [])).push(
            table!.cell.replace(/\s+/g, ' ').trim(),
          );
          table!.cell = null;
        }
      }
      continue;
    }

    if (tag === 'br') {
      if (!current) {
        current = { kind: 'paragraph', spans: [], level: 0 };
      }
      current.spans.push({ br: true });
      continue;
    }
    if (tag === 'hr') {
      flush();
      blocks.push({ kind: 'divider' });
      continue;
    }
    if (tag === 'img') {
      const src = attr(attributes, 'src');
      if (src && /^https?:\/\//i.test(src.trim())) {
        flush();
        blocks.push({
          kind: 'image',
          src: src.trim(),
          alt: (attr(attributes, 'alt') ?? '').trim(),
        });
      }
      continue;
    }

    if (!closing) {
      switch (tag) {
        case 'p':
          start('paragraph', {
            align: alignOf(attributes),
            indent: indentOf(attributes),
          });
          break;
        case 'div': {
          const video = attr(attributes, 'data-youtube');
          const tone = attr(attributes, 'data-callout') as
            | CalloutTone
            | undefined;
          if (video && /^[A-Za-z0-9_-]{11}$/.test(video)) {
            flush();
            blocks.push({ kind: 'video', id: video });
          } else if (tone && TONES.includes(tone)) {
            start('callout', { tone });
          } else {
            start('paragraph', {
              align: alignOf(attributes),
              indent: indentOf(attributes),
            });
          }
          break;
        }
        case 'h1':
        case 'h2':
          start('heading', {
            align: alignOf(attributes),
            indent: indentOf(attributes),
          });
          break;
        case 'h3':
        case 'h4':
        case 'h5':
        case 'h6':
          start('subheading', {
            align: alignOf(attributes),
            indent: indentOf(attributes),
          });
          break;
        case 'blockquote':
          start('quote', {
            align: alignOf(attributes),
            indent: indentOf(attributes),
          });
          break;
        case 'ul':
        case 'ol':
          flush();
          lists.push({
            marker:
              tag === 'ol'
                ? 'ordered'
                : attr(attributes, 'data-check') === '1'
                ? 'check'
                : 'bullet',
            items: [],
          });
          break;
        case 'li':
          start(
            'item',
            {
              align: alignOf(attributes),
              indent: indentOf(attributes),
              marker: lists[lists.length - 1]?.marker ?? 'bullet',
              done: attr(attributes, 'data-done') === '1',
            },
            Math.max(0, lists.length - 1),
          );
          break;
        default: {
          const undo = inline(tag, attributes);
          if (undo) {
            tagMarks.push({ tag, undo });
          }
        }
      }
      continue;
    }

    switch (tag) {
      case 'p':
      case 'div':
      case 'h1':
      case 'h2':
      case 'h3':
      case 'h4':
      case 'h5':
      case 'h6':
      case 'blockquote':
      case 'li':
        flush();
        break;
      case 'ul':
      case 'ol': {
        flush();
        const list = lists.pop();
        if (list && list.items.length > 0) {
          if (lists.length > 0) {
            // A list inside a list item: its items join the outer list, one level deeper.
            lists[lists.length - 1].items.push(...list.items);
          } else {
            blocks.push({ kind: 'list', items: list.items });
          }
        }
        break;
      }
      default: {
        const index = tagMarks.map(entry => entry.tag).lastIndexOf(tag);
        if (index >= 0) {
          tagMarks[index].undo();
          tagMarks.splice(index, 1);
        }
      }
    }
  }
  flush();
  while (lists.length > 0) {
    const list = lists.pop();
    if (list && list.items.length > 0) {
      blocks.push({ kind: 'list', items: list.items });
    }
  }

  return blocks;
}

const spanText = (span: Span) => (span.br ? '\n' : span.text ?? '');

/** The readable words of formatted text, for places that cannot draw formatting (accessibility labels, previews). */
export function richTextToPlain(html: string | null | undefined): string {
  return parseRichText(html)
    .map(block => {
      switch (block.kind) {
        case 'list': {
          const counters: number[] = [];
          return block.items
            .map(item => {
              counters.length = item.level + 1;
              counters[item.level] = (counters[item.level] ?? 0) + 1;
              const lead =
                item.marker === 'ordered'
                  ? `${counters[item.level]}.`
                  : item.marker === 'check'
                  ? item.done
                    ? '☑'
                    : '☐'
                  : '•';
              return `${lead} ${item.spans.map(spanText).join('')}`;
            })
            .join('\n');
        }
        case 'divider':
          return '— — —';
        case 'video':
          return `▶ Video: https://www.youtube.com/watch?v=${block.id}`;
        case 'image':
          return block.alt ? `[Picture: ${block.alt}]` : '';
        case 'table':
          return block.rows.map(row => row.join(' | ')).join('\n');
        default:
          return block.spans.map(spanText).join('');
      }
    })
    .filter(text => text !== '')
    .join('\n\n')
    .trim();
}

/** Unicode look-alikes for small raised or lowered text (the text views have no baseline shift). */
const SUPERSCRIPT: Record<string, string> = {
  '0': '⁰',
  '1': '¹',
  '2': '²',
  '3': '³',
  '4': '⁴',
  '5': '⁵',
  '6': '⁶',
  '7': '⁷',
  '8': '⁸',
  '9': '⁹',
  '+': '⁺',
  '-': '⁻',
  '=': '⁼',
  '(': '⁽',
  ')': '⁾',
  n: 'ⁿ',
  i: 'ⁱ',
};
const SUBSCRIPT: Record<string, string> = {
  '0': '₀',
  '1': '₁',
  '2': '₂',
  '3': '₃',
  '4': '₄',
  '5': '₅',
  '6': '₆',
  '7': '₇',
  '8': '₈',
  '9': '₉',
  '+': '₊',
  '-': '₋',
  '=': '₌',
  '(': '₍',
  ')': '₎',
};

/** The text of a sub- or superscript span, as small characters where they exist. */
export function scriptText(text: string, script: 'sub' | 'super'): string {
  const table = script === 'sub' ? SUBSCRIPT : SUPERSCRIPT;
  return Array.from(text)
    .map(char => table[char] ?? char)
    .join('');
}
