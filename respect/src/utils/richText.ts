/**
 * Formatted text written in the dashboard's editor, as the API sends it (`description_html`, `details_html`).
 *
 * The dashboard cleans that text into a small fixed vocabulary of HTML before it is stored: paragraphs, two heading
 * sizes, quotes, bold, italic, underline, strike-through, text and highlight colours, lists, alignment and links.
 * This parser reads exactly that vocabulary into plain data that `RichText` draws with ordinary text views. It is not
 * an HTML engine: nothing is executed, loaded or styled beyond what is listed here, and anything else is ignored.
 */

export type Align = 'left' | 'center' | 'right' | 'justify';

export interface Span {
  text?: string;
  /** A line break inside a paragraph. */
  br?: boolean;
  bold?: boolean;
  italic?: boolean;
  underline?: boolean;
  strike?: boolean;
  /** `#rrggbb` */
  color?: string;
  /** `#rrggbb` */
  background?: string;
  /** A web, mail or phone address. */
  href?: string;
}

export interface ListItem {
  /** 0 for the first level. */
  level: number;
  align?: Align;
  spans: Span[];
}

export type RichBlock =
  | {
      kind: 'paragraph' | 'heading' | 'subheading' | 'quote';
      align?: Align;
      spans: Span[];
    }
  | { kind: 'list'; ordered: boolean; items: ListItem[] };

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

export const isSafeLink = (href: string | undefined): href is string =>
  !!href && /^(https?:\/\/|mailto:|tel:)/i.test(href.trim());

const TOKEN =
  /<(\/?)([a-zA-Z][a-zA-Z0-9]*)((?:\s[^<>]*?)?)\s*(\/?)>|<!--[\s\S]*?-->|([^<]+|<)/g;

/** Does the text carry formatting worth drawing (any tag at all)? */
export const looksFormatted = (value: string | null | undefined): boolean =>
  !!value && /<[a-z][^>]*>/i.test(value);

export function parseRichText(html: string | null | undefined): RichBlock[] {
  if (!html) {
    return [];
  }

  const blocks: RichBlock[] = [];
  let current: {
    kind: 'paragraph' | 'heading' | 'subheading' | 'quote' | 'item';
    align?: Align;
    spans: Span[];
    level: number;
  } | null = null;
  const lists: { ordered: boolean; items: ListItem[] }[] = [];

  const marks = {
    bold: 0,
    italic: 0,
    underline: 0,
    strike: 0,
    colors: [] as string[],
    backgrounds: [] as string[],
    hrefs: [] as string[],
  };
  const tagMarks: { tag: string; apply: () => void; undo: () => void }[] = [];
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
    const { kind, align, spans, level } = current;
    current = null;
    trimEnd(spans);
    const onlyBreak = spans.length > 0 && spans.every(span => span.br);
    if (spans.length === 0 && kind !== 'paragraph') {
      return;
    }
    if (kind === 'item') {
      if (spans.length > 0 && lists.length > 0) {
        lists[lists.length - 1].items.push({ level, align, spans });
      }
      return;
    }
    if (spans.length === 0 && kind === 'paragraph') {
      return;
    }
    // A paragraph that is only a line break is the editor's blank line: kept as a short gap.
    blocks.push({ kind, align, spans: onlyBreak ? [{ br: true }] : spans });
  };

  const start = (
    kind: NonNullable<typeof current>['kind'],
    align?: Align,
    level = 0,
  ) => {
    flush();
    current = { kind, align, spans: [], level };
  };

  const pushText = (raw: string) => {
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
    const color = marks.colors[marks.colors.length - 1];
    const background = marks.backgrounds[marks.backgrounds.length - 1];
    const href = marks.hrefs[marks.hrefs.length - 1];
    if (color) span.color = color;
    if (background) span.background = background;
    if (href) span.href = href;
    current.spans.push(span);
  };

  const inline = (tag: string, attributes: string) => {
    switch (tag) {
      case 'strong':
      case 'b':
        return {
          apply: () => marks.bold++,
          undo: () => marks.bold--,
        };
      case 'em':
      case 'i':
        return {
          apply: () => marks.italic++,
          undo: () => marks.italic--,
        };
      case 'u':
        return {
          apply: () => marks.underline++,
          undo: () => marks.underline--,
        };
      case 's':
      case 'strike':
      case 'del':
        return {
          apply: () => marks.strike++,
          undo: () => marks.strike--,
        };
      case 'a': {
        const href = attr(attributes, 'href');
        const safe = isSafeLink(href) ? href.trim() : undefined;
        return {
          apply: () => marks.hrefs.push(safe ?? ''),
          undo: () => marks.hrefs.pop(),
        };
      }
      case 'span': {
        const style = attr(attributes, 'style');
        const color = cssValue(style, 'color');
        const background = cssValue(style, 'background-color');
        const useColor = color && HEX.test(color) ? color : undefined;
        const useBackground =
          background && HEX.test(background) ? background : undefined;
        return {
          apply: () => {
            marks.colors.push(
              useColor ?? marks.colors[marks.colors.length - 1] ?? '',
            );
            marks.backgrounds.push(
              useBackground ??
                marks.backgrounds[marks.backgrounds.length - 1] ??
                '',
            );
          },
          undo: () => {
            marks.colors.pop();
            marks.backgrounds.pop();
          },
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

    if (tag === 'br') {
      if (!current) {
        current = { kind: 'paragraph', spans: [], level: 0 };
      }
      current.spans.push({ br: true });
      continue;
    }

    if (!closing) {
      switch (tag) {
        case 'p':
        case 'div':
          start('paragraph', alignOf(attributes));
          break;
        case 'h1':
        case 'h2':
          start('heading', alignOf(attributes));
          break;
        case 'h3':
        case 'h4':
        case 'h5':
        case 'h6':
          start('subheading', alignOf(attributes));
          break;
        case 'blockquote':
          start('quote', alignOf(attributes));
          break;
        case 'ul':
        case 'ol':
          flush();
          lists.push({ ordered: tag === 'ol', items: [] });
          break;
        case 'li':
          start('item', alignOf(attributes), Math.max(0, lists.length - 1));
          break;
        default: {
          const mark = inline(tag, attributes);
          if (mark) {
            mark.apply();
            tagMarks.push({ tag, ...mark });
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
            blocks.push({
              kind: 'list',
              ordered: list.ordered,
              items: list.items,
            });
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
      blocks.push({ kind: 'list', ordered: list.ordered, items: list.items });
    }
  }

  return blocks;
}

/** The readable words of formatted text, for places that cannot draw formatting (accessibility labels, previews). */
export function richTextToPlain(html: string | null | undefined): string {
  return parseRichText(html)
    .map(block => {
      if (block.kind === 'list') {
        return block.items
          .map((item, index) => {
            const text = item.spans.map(spanText).join('');
            return `${block.ordered ? `${index + 1}.` : '•'} ${text}`;
          })
          .join('\n');
      }
      return block.spans.map(spanText).join('');
    })
    .join('\n\n')
    .trim();
}

const spanText = (span: Span) => (span.br ? '\n' : span.text ?? '');
