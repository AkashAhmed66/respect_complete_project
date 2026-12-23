/**
 * Quill's content (a Delta) <-> the dashboard's stored HTML (see App\Support\Text\RichText for the vocabulary).
 *
 * Quill's own HTML output is not faithful for everything the editor offers (an unticked checklist looks like a bullet
 * list, tables and cards have no HTML form), so the editor never uses it: this file writes and reads the stored
 * vocabulary itself, in both directions. The server cleans whatever arrives again before it is stored.
 */

'use strict';

const BLOCK_KEYS = ['header', 'list', 'indent', 'align', 'blockquote', 'callout'];
export const CALLOUT_KINDS = ['info', 'tip', 'warning', 'danger'];
const SIZES = ['small', 'large', 'huge'];
const HEX = /^#[0-9a-f]{6}$/i;

const escapeHtml = text => String(text).replace(/[&<>"]/g, ch => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[ch]);

/** Colours as Quill hands them over (hex or rgb()) -> '#rrggbb', or null. */
function hexOf(value) {
  if (typeof value !== 'string') return null;
  const text = value.trim().toLowerCase();
  if (HEX.test(text)) return text;
  const short = /^#([0-9a-f])([0-9a-f])([0-9a-f])$/.exec(text);
  if (short) return `#${short[1]}${short[1]}${short[2]}${short[2]}${short[3]}${short[3]}`;
  const rgb = /^rgba?\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})/.exec(text);
  if (rgb) return '#' + [rgb[1], rgb[2], rgb[3]].map(n => Math.min(255, Number(n)).toString(16).padStart(2, '0')).join('');
  return null;
}

const safeHref = href => (/^(https?:\/\/|mailto:|tel:)/i.test(String(href || '').trim()) ? String(href).trim() : null);

/* ------------------------------------------------------------------------------------------------------------------
 * Delta -> HTML
 * ---------------------------------------------------------------------------------------------------------------- */

function spanHtml(text, attrs) {
  let out = escapeHtml(text);
  if (attrs.bold) out = `<strong>${out}</strong>`;
  if (attrs.italic) out = `<em>${out}</em>`;
  if (attrs.underline) out = `<u>${out}</u>`;
  if (attrs.strike) out = `<s>${out}</s>`;
  if (attrs.script === 'sub') out = `<sub>${out}</sub>`;
  if (attrs.script === 'super') out = `<sup>${out}</sup>`;

  const rules = [];
  const color = hexOf(attrs.color);
  const background = hexOf(attrs.background);
  if (color) rules.push(`color:${color}`);
  if (background) rules.push(`background-color:${background}`);
  if (SIZES.includes(attrs.size)) rules.push(`font-size:${attrs.size}`);
  if (rules.length) out = `<span style="${rules.join(';')}">${out}</span>`;

  const button = safeHref(attrs.linkbutton);
  const link = safeHref(attrs.link);
  if (button) out = `<a href="${escapeHtml(button)}" data-button="1" target="_blank" rel="noopener noreferrer">${out}</a>`;
  else if (link) out = `<a href="${escapeHtml(link)}" target="_blank" rel="noopener noreferrer">${out}</a>`;
  return out;
}

function blockAttributes(attrs) {
  const indent = Math.min(4, Number(attrs.indent) || 0);
  const align = ['center', 'right', 'justify'].includes(attrs.align) ? attrs.align : '';
  return (indent > 0 ? ` data-indent="${indent}"` : '') + (align ? ` style="text-align:${align}"` : '');
}

function lineHtml(line) {
  const content = line.inline.map(part => spanHtml(part.text, part.attrs)).join('') || '<br>';
  const attrs = line.attrs;
  if (CALLOUT_KINDS.includes(attrs.callout)) return `<div data-callout="${attrs.callout}">${content}</div>`;
  const extra = blockAttributes(attrs);
  if (attrs.header) return `<${Number(attrs.header) <= 2 ? 'h2' : 'h3'}${extra}>${content}</${Number(attrs.header) <= 2 ? 'h2' : 'h3'}>`;
  if (attrs.blockquote) return `<blockquote${extra}>${content}</blockquote>`;
  return `<p${extra}>${content}</p>`;
}

function listHtml(items) {
  let out = '';
  const stack = [];
  for (const item of items) {
    const level = Math.min(item.level, stack.length);
    while (stack.length > level + 1) {
      out += `</li></${stack.pop().tag}>`;
    }
    if (stack.length === level + 1) {
      const top = stack[stack.length - 1];
      if (top.key !== item.key) {
        out += `</li></${stack.pop().tag}>`;
      } else {
        out += '</li>';
      }
    }
    if (stack.length < level + 1) {
      out += `<${item.tag}${item.check ? ' data-check="1"' : ''}>`;
      stack.push({ tag: item.tag, key: item.key });
    }
    out += `<li${item.done ? ' data-done="1"' : ''}${blockAttributes({ align: item.align })}>${item.html}`;
  }
  while (stack.length) out += `</li></${stack.pop().tag}>`;
  return out;
}

function embedHtml(kind, value) {
  switch (kind) {
    case 'divider':
      return '<hr>';
    case 'ytcard':
      return /^[A-Za-z0-9_-]{11}$/.test(String(value)) ? `<div data-youtube="${value}"></div>` : '';
    case 'rximage': {
      const file = value && value.file;
      if (!file || !/^[A-Za-z0-9][A-Za-z0-9._-]{0,120}\.(jpe?g|png|gif|webp)$/i.test(file)) return '';
      const alt = String((value && value.alt) || '').trim().slice(0, 200);
      return `<img data-file="${escapeHtml(file)}"${alt ? ` alt="${escapeHtml(alt)}"` : ''}>`;
    }
    case 'rxtable': {
      const rows = (value && Array.isArray(value.rows) ? value.rows : []).filter(row => Array.isArray(row) && row.length);
      if (!rows.length) return '';
      return (
        '<table>' +
        rows
          .map((row, index) => {
            const tag = value.header && index === 0 ? 'th' : 'td';
            return '<tr>' + row.map(cell => `<${tag}>${escapeHtml(String(cell ?? '').trim())}</${tag}>`).join('') + '</tr>';
          })
          .join('') +
        '</table>'
      );
    }
    default:
      return '';
  }
}

/** Quill's content as the stored HTML ('' when there is nothing in it). */
export function deltaToHtml(delta) {
  const ops = (delta && delta.ops) || delta || [];
  const blocks = [];
  let inline = [];
  const endLine = attrs => {
    blocks.push({ type: 'line', inline, attrs });
    inline = [];
  };

  for (const op of ops) {
    const attributes = op.attributes || {};
    if (typeof op.insert === 'string') {
      const block = {};
      const text = {};
      Object.keys(attributes).forEach(key => (BLOCK_KEYS.includes(key) ? (block[key] = attributes[key]) : (text[key] = attributes[key])));
      const parts = op.insert.split('\n');
      parts.forEach((part, index) => {
        if (part) inline.push({ text: part, attrs: text });
        if (index < parts.length - 1) endLine(block);
      });
    } else if (op.insert && typeof op.insert === 'object') {
      if (inline.length) endLine({});
      const [kind, value] = Object.entries(op.insert)[0];
      blocks.push({ type: 'embed', kind, value });
    }
  }
  if (inline.length) endLine({});

  let html = '';
  let items = [];
  const flushList = () => {
    if (items.length) html += listHtml(items);
    items = [];
  };
  for (const block of blocks) {
    if (block.type === 'line' && block.attrs.list) {
      const type = block.attrs.list;
      const check = ['check', 'checked', 'unchecked'].includes(type);
      items.push({
        level: Math.max(0, Number(block.attrs.indent) || 0),
        tag: type === 'ordered' ? 'ol' : 'ul',
        check,
        key: (type === 'ordered' ? 'ol' : 'ul') + (check ? ':check' : ''),
        done: type === 'checked',
        align: block.attrs.align,
        html: block.inline.map(part => spanHtml(part.text, part.attrs)).join(''),
      });
      continue;
    }
    flushList();
    html += block.type === 'line' ? lineHtml(block) : embedHtml(block.kind, block.value);
  }
  flushList();

  // The blank lines at either end are only the editor's room to type.
  html = html.replace(/^(?:<(p|h2|h3|blockquote)(?: [^>]*)?><br><\/\1>)+|(?:<(p|h2|h3|blockquote)(?: [^>]*)?><br><\/\2>)+$/g, '');
  return html;
}

/* ------------------------------------------------------------------------------------------------------------------
 * HTML -> Delta
 * ---------------------------------------------------------------------------------------------------------------- */

function textStyle(element) {
  const style = element.getAttribute('style') || '';
  const find = property => {
    const found = new RegExp(`(?:^|;)\\s*${property}\\s*:\\s*([^;]+)`, 'i').exec(style);
    return found ? found[1].trim() : null;
  };
  return { color: hexOf(find('color')), background: hexOf(find('background-color')), size: find('font-size') };
}

/** Inline content of `node` as segments, one list per line (a <br> starts the next one). */
function inlineLines(node, attrs, lines) {
  node.childNodes.forEach(child => {
    if (child.nodeType === 3) {
      const text = child.nodeValue.replace(/\s+/g, ' ');
      if (text) lines[lines.length - 1].push({ insert: text, attributes: { ...attrs } });
      return;
    }
    if (child.nodeType !== 1) return;
    const tag = child.tagName.toLowerCase();
    if (tag === 'br') {
      lines.push([]);
      return;
    }
    if (tag === 'ul' || tag === 'ol') return; // handled as lists
    const next = { ...attrs };
    if (tag === 'strong' || tag === 'b') next.bold = true;
    else if (tag === 'em' || tag === 'i') next.italic = true;
    else if (tag === 'u' || tag === 'ins') next.underline = true;
    else if (tag === 's' || tag === 'strike' || tag === 'del') next.strike = true;
    else if (tag === 'sub') next.script = 'sub';
    else if (tag === 'sup') next.script = 'super';
    else if (tag === 'a') {
      const href = safeHref(child.getAttribute('href'));
      if (href) {
        if (child.getAttribute('data-button') === '1') next.linkbutton = href;
        else next.link = href;
      }
    } else if (tag === 'span' || tag === 'font') {
      const style = textStyle(child);
      if (style.color) next.color = style.color;
      if (style.background) next.background = style.background;
      if (SIZES.includes(style.size)) next.size = style.size;
    }
    inlineLines(child, next, lines);
  });
}

function blockAttrsOf(element) {
  const attrs = {};
  const indent = Number(element.getAttribute('data-indent')) || 0;
  if (indent > 0) attrs.indent = Math.min(4, indent);
  const align = /text-align\s*:\s*(center|right|justify)/i.exec(element.getAttribute('style') || '');
  if (align) attrs.align = align[1].toLowerCase();
  return attrs;
}

/** The stored HTML as Quill content (always ends with a newline, as Quill requires). */
export function htmlToDelta(html) {
  const ops = [];
  const body = new DOMParser().parseFromString(`<body>${html || ''}</body>`, 'text/html').body;

  const line = (segments, attrs) => {
    segments.forEach(segment => ops.push(segment.attributes && Object.keys(segment.attributes).length ? segment : { insert: segment.insert }));
    ops.push(Object.keys(attrs).length ? { insert: '\n', attributes: attrs } : { insert: '\n' });
  };

  const textBlock = (element, attrs) => {
    const lines = [[]];
    inlineLines(element, {}, lines);
    // A trailing <br> only ends the line it is on.
    if (lines.length > 1 && lines[lines.length - 1].length === 0) lines.pop();
    lines.forEach(segments => line(segments, attrs));
  };

  const list = (element, level) => {
    const ordered = element.tagName.toLowerCase() === 'ol';
    const check = element.getAttribute('data-check') === '1';
    element.childNodes.forEach(item => {
      if (item.nodeType !== 1 || item.tagName.toLowerCase() !== 'li') return;
      const attrs = { ...blockAttrsOf(item) };
      attrs.list = ordered ? 'ordered' : check ? (item.getAttribute('data-done') === '1' ? 'checked' : 'unchecked') : 'bullet';
      if (level > 0) attrs.indent = level;
      const lines = [[]];
      inlineLines(item, {}, lines);
      line(lines[0], attrs);
      item.childNodes.forEach(child => {
        if (child.nodeType === 1 && ['ul', 'ol'].includes(child.tagName.toLowerCase())) list(child, level + 1);
      });
    });
  };

  body.childNodes.forEach(node => {
    if (node.nodeType === 3) {
      if (node.nodeValue.trim()) line([{ insert: node.nodeValue.replace(/\s+/g, ' ').trim() }], {});
      return;
    }
    if (node.nodeType !== 1) return;
    const tag = node.tagName.toLowerCase();
    switch (tag) {
      case 'h1':
      case 'h2':
        return textBlock(node, { ...blockAttrsOf(node), header: 2 });
      case 'h3':
      case 'h4':
        return textBlock(node, { ...blockAttrsOf(node), header: 3 });
      case 'blockquote':
        return textBlock(node, { ...blockAttrsOf(node), blockquote: true });
      case 'ul':
      case 'ol':
        return list(node, 0);
      case 'hr':
        return ops.push({ insert: { divider: true } });
      case 'img': {
        const file = node.getAttribute('data-file');
        return file ? ops.push({ insert: { rximage: { file, alt: node.getAttribute('alt') || '' } } }) : undefined;
      }
      case 'table': {
        const rows = [...node.querySelectorAll('tr')].map(tr => [...tr.children].filter(cell => /^t[dh]$/i.test(cell.tagName)).map(cell => cell.textContent.trim()));
        const header = !!node.querySelector('tr th');
        return rows.length ? ops.push({ insert: { rxtable: { rows, header } } }) : undefined;
      }
      case 'div':
        if (node.getAttribute('data-youtube')) return ops.push({ insert: { ytcard: node.getAttribute('data-youtube') } });
        if (CALLOUT_KINDS.includes(node.getAttribute('data-callout'))) {
          return textBlock(node, { callout: node.getAttribute('data-callout') });
        }
        return textBlock(node, blockAttrsOf(node));
      default:
        return textBlock(node, blockAttrsOf(node));
    }
  });

  const last = ops[ops.length - 1];
  if (!last || typeof last.insert !== 'string' || !last.insert.endsWith('\n')) ops.push({ insert: '\n' });
  return { ops };
}

/** Plain text that was written before formatting existed: its paragraphs and line breaks as stored HTML. */
export function plainToHtml(text) {
  const clean = String(text ?? '')
    .replace(/\r\n?/g, '\n')
    .trim();
  if (!clean) return '';
  return clean
    .split(/\n{2,}/)
    .map(paragraph => `<p>${escapeHtml(paragraph).replace(/\n/g, '<br>')}</p>`)
    .join('');
}

/** Stored HTML made ready to show in the dashboard (picture addresses, video cards): same idea as RichText::forDisplay. */
export function htmlForDisplay(html) {
  const base = typeof baseUrl === 'string' ? baseUrl : '/';
  return String(html || '')
    .replace(/<img data-file="([^"]+)"( alt="[^"]*")?>/g, (m, file, alt) => `<img src="${base}images/${encodeURIComponent(file.replace(/&amp;/g, '&'))}" data-file="${file}"${alt || ''}>`)
    .replace(
      /<div data-youtube="([A-Za-z0-9_-]{11})"><\/div>/g,
      (m, id) =>
        `<a class="rt-video" href="https://www.youtube.com/watch?v=${id}" target="_blank" rel="noopener noreferrer"><img src="https://img.youtube.com/vi/${id}/hqdefault.jpg" alt="Video"><span aria-hidden="true">▶</span></a>`
    );
}

export { escapeHtml, hexOf };
