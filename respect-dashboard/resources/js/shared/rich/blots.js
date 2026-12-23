/**
 * The editor's own building blocks, on top of Quill: a call-out box, a "button" link, a divider, a video card, a
 * picture with a caption and a simple table. Each one has exactly one counterpart in the stored vocabulary
 * (see convert.js), which is also all the mobile app can draw.
 */

'use strict';

import Quill from 'quill';
import { CALLOUT_KINDS, escapeHtml } from './convert';

const Block = Quill.import('blots/block');
const BlockEmbed = Quill.import('blots/block/embed');
const Inline = Quill.import('blots/inline');

const imageSrc = file => `${typeof baseUrl === 'string' ? baseUrl : '/'}images/${encodeURIComponent(file)}`;

/** A box that stands out: information, a tip, a warning or a danger. */
class Callout extends Block {
  static blotName = 'callout';
  static tagName = 'div';
  static className = 'rx-callout';

  static create(value) {
    const node = super.create();
    node.setAttribute('data-kind', CALLOUT_KINDS.includes(value) ? value : 'info');
    return node;
  }

  static formats(node) {
    return node.getAttribute('data-kind');
  }
}

/** A link that is shown as a button in the app. */
class LinkButton extends Inline {
  static blotName = 'linkbutton';
  static tagName = 'a';
  static className = 'rx-linkbutton';

  static create(value) {
    const node = super.create(value);
    node.setAttribute('href', LinkButton.sanitize(value));
    node.setAttribute('target', '_blank');
    node.setAttribute('rel', 'noopener noreferrer');
    return node;
  }

  static formats(node) {
    return node.getAttribute('href');
  }

  static sanitize(url) {
    return /^(https?:\/\/|mailto:|tel:)/i.test(String(url || '').trim()) ? String(url).trim() : 'about:blank';
  }

  format(name, value) {
    if (name !== this.statics.blotName || !value) {
      super.format(name, value);
    } else {
      this.domNode.setAttribute('href', LinkButton.sanitize(value));
    }
  }
}

class Divider extends BlockEmbed {
  static blotName = 'divider';
  static tagName = 'hr';
}

/** A YouTube video, shown as a card that opens the video. The value is the 11 character video id. */
class VideoCard extends BlockEmbed {
  static blotName = 'ytcard';
  static tagName = 'div';
  static className = 'rx-ytcard';

  static create(value) {
    const node = super.create();
    node.setAttribute('data-id', value);
    node.setAttribute('contenteditable', 'false');
    node.innerHTML =
      `<img src="https://img.youtube.com/vi/${escapeHtml(value)}/hqdefault.jpg" alt="">` +
      '<span class="rx-ytplay" aria-hidden="true">▶</span>' +
      '<span class="rx-ytlabel">YouTube video</span>';
    return node;
  }

  static value(node) {
    return node.getAttribute('data-id');
  }
}

/** A picture kept in the images folder, with an optional caption. The value is { file, alt }. */
class Picture extends BlockEmbed {
  static blotName = 'rximage';
  static tagName = 'figure';
  static className = 'rx-figure';

  static create(value) {
    const node = super.create();
    node.setAttribute('contenteditable', 'false');
    node.setAttribute('data-file', value.file);
    node.setAttribute('data-alt', value.alt || '');
    node.innerHTML = `<img src="${escapeHtml(imageSrc(value.file))}" alt="${escapeHtml(value.alt || '')}">` + `<figcaption>${escapeHtml(value.alt || '')}</figcaption>`;
    return node;
  }

  static value(node) {
    return { file: node.getAttribute('data-file'), alt: node.getAttribute('data-alt') || '' };
  }
}

/** A simple table of text cells. The value is { rows: string[][], header: boolean }; it is edited in a dialog. */
class Table extends BlockEmbed {
  static blotName = 'rxtable';
  static tagName = 'div';
  static className = 'rx-tableblock';

  static create(value) {
    const node = super.create();
    node.setAttribute('contenteditable', 'false');
    node.setAttribute('data-table', JSON.stringify({ rows: value.rows || [], header: !!value.header }));
    node.innerHTML =
      '<table>' +
      (value.rows || [])
        .map((row, index) => `<tr>${row.map(cell => `<${value.header && index === 0 ? 'th' : 'td'}>${escapeHtml(cell)}</${value.header && index === 0 ? 'th' : 'td'}>`).join('')}</tr>`)
        .join('') +
      '</table><span class="rx-tablehint">Double-click to edit the table</span>';
    return node;
  }

  static value(node) {
    try {
      return JSON.parse(node.getAttribute('data-table') || '{}');
    } catch {
      return { rows: [], header: false };
    }
  }
}

let registered = false;

/** Registers the blots once, however many editors the page has. */
export function registerBlots() {
  if (registered) return;
  registered = true;
  Quill.register({ 'formats/callout': Callout, 'formats/linkbutton': LinkButton, 'formats/divider': Divider, 'formats/ytcard': VideoCard, 'formats/rximage': Picture, 'formats/rxtable': Table }, true);
}

export { imageSrc };
