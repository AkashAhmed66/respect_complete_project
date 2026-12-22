/**
 * The rich text editor of the dashboard (Quill, bundled with the app: free, no account, no key, nothing loaded from
 * the internet).
 *
 *   const editor = initRichEditor(textarea, { placeholder, maxText: 4000, kind: 'notice' })
 *
 * The <textarea> stays in the form, hidden, and always holds the editor's HTML (empty when the editor is empty), so
 * the form's existing validation and submit code read it unchanged. The HTML is the dashboard's stored vocabulary
 * (convert.js); the server cleans it again (App\Support\Text\RichText). What the editor offers is exactly what the
 * mobile app can show.
 */

'use strict';

import Quill from 'quill';
import 'quill/dist/quill.snow.css';
import './rich-text.scss';
import { registerBlots } from './rich/blots';
import { CALLOUT_KINDS, deltaToHtml, htmlToDelta, plainToHtml, htmlForDisplay } from './rich/convert';
import {
  BUILT_IN_TEMPLATES,
  ask,
  closeMenus,
  confirmAction,
  deleteTemplate,
  editTable,
  emojiMenu,
  menuItems,
  popover,
  savedTemplates,
  saveTemplate,
} from './rich/ui';

registerBlots();

const editors = new WeakMap();

/** The editor of a textarea, once initRichEditor ran on it. */
export function richEditorOf(textarea) {
  return textarea ? editors.get(textarea) || null : null;
}

export { plainToHtml, htmlForDisplay };

const FORMATS = [
  'header', 'bold', 'italic', 'underline', 'strike', 'script', 'size', 'color', 'background', 'list', 'indent', 'align', 'blockquote', 'link',
  'linkbutton', 'callout', 'divider', 'ytcard', 'rximage', 'rxtable',
];

const MAX_IMAGES = 12;
const MAX_PICTURE_BYTES = 5 * 1024 * 1024;

const button = (cls, label, extra = '') => `<button type="button" class="${cls}" aria-label="${label}" title="${label}" ${extra}></button>`;
const tool = (cls, icon, label, extra = '') =>
  `<button type="button" class="rx-tool ${cls}" aria-label="${label}" title="${label}" ${extra}><i class="${icon}" aria-hidden="true"></i></button>`;

function toolbarHtml() {
  return `
    <span class="ql-formats">
      <select class="ql-header" aria-label="Text style" title="Text style">
        <option value="" selected>Normal</option><option value="2">Heading</option><option value="3">Subheading</option>
      </select>
      <select class="ql-size" aria-label="Text size" title="Text size">
        <option value="small">Small</option><option selected>Normal</option><option value="large">Large</option><option value="huge">Huge</option>
      </select>
    </span>
    <span class="ql-formats">
      ${button('ql-bold', 'Bold (Ctrl+B)')}${button('ql-italic', 'Italic (Ctrl+I)')}${button('ql-underline', 'Underline (Ctrl+U)')}${button('ql-strike', 'Strike-through')}
      ${button('ql-script', 'Subscript', 'value="sub"')}${button('ql-script', 'Superscript', 'value="super"')}
    </span>
    <span class="ql-formats">
      <select class="ql-color" aria-label="Text colour" title="Text colour"></select>
      <select class="ql-background" aria-label="Highlight colour" title="Highlight colour"></select>
    </span>
    <span class="ql-formats">
      ${button('ql-list', 'Numbered list', 'value="ordered"')}${button('ql-list', 'Bulleted list', 'value="bullet"')}${button('ql-list', 'Checklist', 'value="check"')}
      ${button('ql-indent', 'Decrease indent', 'value="-1"')}${button('ql-indent', 'Increase indent', 'value="+1"')}
    </span>
    <span class="ql-formats">
      ${button('ql-blockquote', 'Quote')}
      <select class="ql-align" aria-label="Alignment" title="Alignment">
        <option selected></option><option value="center"></option><option value="right"></option><option value="justify"></option>
      </select>
    </span>
    <span class="ql-formats">
      ${button('ql-link', 'Link (Ctrl+K)')}${button('ql-clean', 'Clear formatting')}
    </span>
    <span class="ql-formats rx-insert">
      <button type="button" class="rx-tool rx-insert-menu rx-wide" aria-haspopup="menu" aria-expanded="false" title="Insert a picture, table, video, divider, button, call-out or emoji"><i class="ri-add-circle-line" aria-hidden="true"></i><span>Insert</span><i class="ri-arrow-down-s-line" aria-hidden="true"></i></button>
      <button type="button" class="rx-tool rx-template-menu rx-wide" aria-haspopup="menu" aria-expanded="false" title="Start from a ready-made text, or save this one"><i class="ri-file-text-line" aria-hidden="true"></i><span>Templates</span><i class="ri-arrow-down-s-line" aria-hidden="true"></i></button>
    </span>
    <span class="ql-formats rx-end">
      ${tool('rx-undo', 'ri-arrow-go-back-line', 'Undo (Ctrl+Z)')}${tool('rx-redo', 'ri-arrow-go-forward-line', 'Redo (Ctrl+Shift+Z)')}${tool('rx-full', 'ri-fullscreen-line', 'Full screen')}
    </span>`;
}

const youtubeId = value => {
  const match = /(?:youtube\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/|live\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/.exec(String(value || ''));
  return match ? match[1] : /^[A-Za-z0-9_-]{11}$/.test(String(value || '').trim()) ? String(value).trim() : null;
};

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

async function uploadPicture(file) {
  if (!/^image\/(jpeg|png|gif|webp)$/.test(file.type)) throw new Error('Choose a JPG, PNG, GIF or WEBP picture.');
  if (file.size > MAX_PICTURE_BYTES) throw new Error('The picture is larger than 5 MB.');
  const body = new FormData();
  body.append('image', file);
  const response = await fetch(`${typeof baseUrl === 'string' ? baseUrl : '/'}rich-text/images`, {
    method: 'POST',
    headers: { 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' },
    body,
  });
  const json = await response.json().catch(() => ({}));
  if (!response.ok) throw new Error((json.errors && json.errors.image && json.errors.image[0]) || json.message || 'The picture could not be uploaded.');
  return json.file;
}

/**
 * @param {HTMLTextAreaElement} textarea
 * @param {{ placeholder?: string, maxText?: number, minHeight?: number, kind?: string }} [options]
 */
export function initRichEditor(textarea, { placeholder = '', maxText = 4000, minHeight = 200, kind = textarea?.dataset.richKind || 'notice' } = {}) {
  if (!textarea) return null;
  const existing = editors.get(textarea);
  if (existing) return existing;

  const form = textarea.closest('form');
  const counter = form ? form.querySelector(`[data-ce-counter-for="${textarea.id}"]`) : null;
  const label = textarea.id ? document.querySelector(`label[for="${textarea.id}"]`) : null;

  const wrapper = document.createElement('div');
  wrapper.className = 'rx-editor';
  wrapper.innerHTML =
    `<div class="rx-editor-toolbar" role="toolbar" aria-label="Text formatting">${toolbarHtml()}</div>` +
    '<div class="rx-editor-draft" hidden></div>' +
    '<div class="rx-editor-body"></div>' +
    '<div class="rx-editor-status" role="status" aria-live="polite" hidden></div>';
  textarea.insertAdjacentElement('beforebegin', wrapper);
  textarea.hidden = true;
  textarea.removeAttribute('required');

  const body = wrapper.querySelector('.rx-editor-body');
  body.style.setProperty('--rx-editor-min', `${minHeight}px`);

  const quill = new Quill(body, {
    theme: 'snow',
    placeholder,
    formats: FORMATS,
    modules: {
      toolbar: wrapper.querySelector('.rx-editor-toolbar'),
      history: { delay: 600, maxStack: 100, userOnly: true },
    },
  });

  quill.root.setAttribute('role', 'textbox');
  quill.root.setAttribute('aria-multiline', 'true');
  quill.root.setAttribute('aria-label', label ? label.textContent.replace('*', '').trim() : 'Text');
  if (label) {
    label.addEventListener('click', event => {
      event.preventDefault();
      quill.focus();
    });
  }

  const Delta = Quill.import('delta');

  /* ---------- Value ---------- */

  const plain = () => quill.getText().replace(/\u00a0/g, ' ').trim();
  const html = () => deltaToHtml(quill.getContents());
  const isEmpty = () => html() === '';
  let applying = false;
  let dirty = false; // the person changed the text since it was loaded

  function wordCount() {
    const text = plain();
    return text ? text.split(/\s+/).length : 0;
  }

  function updateCounter() {
    if (!counter) return;
    const length = Math.max(0, quill.getLength() - 1);
    const words = wordCount();
    const minutes = Math.max(1, Math.ceil(words / 200));
    counter.textContent = `${length.toLocaleString()} / ${maxText.toLocaleString()}` + (words ? ` · ${words.toLocaleString()} ${words === 1 ? 'word' : 'words'} · ${minutes} min read` : '');
    counter.classList.toggle('text-warning', maxText > 0 && length >= maxText * 0.9);
  }

  function sync(source) {
    if (applying) return;
    // The readable text is capped like a maxlength: whatever goes past it (typing, pasting) is removed again.
    const length = quill.getLength() - 1;
    if (maxText && length > maxText) {
      applying = true;
      quill.deleteText(maxText, length, 'user');
      applying = false;
    }
    textarea.value = html();
    updateCounter();
    textarea.dispatchEvent(new Event('input', { bubbles: true }));
    if (source === 'user') {
      dirty = true;
      scheduleDraft();
    }
  }

  quill.on('text-change', (delta, old, source) => {
    sync(source);
    markdownInline(delta, source);
  });
  quill.on('selection-change', range => wrapper.classList.toggle('is-focused', Boolean(range)));

  /* ---------- Status line ---------- */

  const status = wrapper.querySelector('.rx-editor-status');
  function say(message, error = false) {
    status.hidden = !message;
    status.textContent = message || '';
    status.classList.toggle('is-error', error);
  }

  /* ---------- Inserting things ---------- */

  const imageCount = () => quill.getContents().ops.filter(op => op.insert && op.insert.rximage).length;

  function insertBlock(name, value) {
    const range = quill.getSelection(true);
    quill.insertEmbed(range.index, name, value, 'user');
    quill.setSelection(range.index + 1, 0, 'silent');
  }

  async function addPicture() {
    if (imageCount() >= MAX_IMAGES) return say(`A text can hold up to ${MAX_IMAGES} pictures.`, true);
    const values = await ask({
      title: 'Insert picture',
      fields: [
        { name: 'file', label: 'Picture', type: 'file', accept: 'image/jpeg,image/png,image/gif,image/webp', required: true, help: 'JPG, PNG, GIF or WEBP, up to 5 MB.' },
        { name: 'alt', label: 'Caption (optional)', placeholder: 'Shown under the picture', help: 'Also read out to workers who use a screen reader.' },
      ],
      confirmText: 'Insert',
    });
    if (values) await placePicture(values.file, values.alt);
  }

  async function placePicture(file, alt = '') {
    if (imageCount() >= MAX_IMAGES) return say(`A text can hold up to ${MAX_IMAGES} pictures.`, true);
    say('Uploading the picture…');
    try {
      insertBlock('rximage', { file: await uploadPicture(file), alt });
      say('');
    } catch (error) {
      say(error.message, true);
    }
  }

  async function addTable() {
    const value = await editTable(null);
    if (value) insertBlock('rxtable', value);
  }

  async function addVideo() {
    const values = await ask({
      title: 'Insert YouTube video',
      fields: [{ name: 'url', label: 'YouTube address', type: 'url', placeholder: 'https://www.youtube.com/watch?v=…', required: true, validate: value => (youtubeId(value) ? '' : 'Paste the address of a YouTube video.') }],
      text: 'Workers see a card with the video picture. Tapping it opens the video.',
      confirmText: 'Insert',
    });
    if (values) insertBlock('ytcard', youtubeId(values.url));
  }

  async function addButtonLink() {
    const range = quill.getSelection(true);
    const selected = range.length ? quill.getText(range.index, range.length).trim() : '';
    const values = await ask({
      title: 'Insert button link',
      text: 'It gets a line of its own and shows as a button in the app.',
      fields: [
        { name: 'label', label: 'Button text', value: selected, placeholder: 'e.g. Open the form', required: true },
        { name: 'url', label: 'Address', type: 'url', placeholder: 'https://…', required: true, validate: value => (/^(https?:\/\/|mailto:|tel:)/i.test(value) ? '' : 'Start the address with https://, mailto: or tel:') },
      ],
      confirmText: 'Insert',
    });
    if (!values) return;
    quill.focus();

    // The app draws a link as a button only when it is alone on its line, so the button always gets its own line:
    // text before it stays above, text after it moves below, and a new empty line follows to carry on writing.
    let index = range.index;
    if (range.length) quill.deleteText(index, range.length, 'user');
    const [line, offset] = quill.getLine(index);
    if (offset > 0) {
      quill.insertText(index, '\n', 'user');
      index += 1;
    }
    quill.insertText(index, values.label, { linkbutton: values.url }, 'user');
    index += values.label.length;
    const atEnd = line && offset >= line.length() - 1;
    quill.insertText(index, '\n', 'user');
    // A call-out, heading, list... must not carry over onto the button's line or the one after it.
    const plain = { header: false, list: false, blockquote: false, callout: false, indent: false, align: false };
    quill.formatLine(index - values.label.length, 1, plain, 'user');
    if (atEnd) quill.formatLine(index + 1, 1, plain, 'user');
    quill.setSelection(index + 1, 0, 'silent');
  }

  function insertEmoji(emoji) {
    const range = quill.getSelection(true);
    quill.insertText(range.index, emoji, 'user');
    quill.setSelection(range.index + emoji.length, 0, 'silent');
  }

  function setCallout(kindName) {
    quill.focus();
    quill.format('callout', kindName, 'user');
  }

  const insertMenu = wrapper.querySelector('.rx-insert-menu');
  insertMenu.addEventListener('click', () =>
    popover(wrapper, insertMenu, 'rx-insert-pop', menu =>
      menuItems(menu, [
        { icon: 'ri-image-add-line', label: 'Picture…', run: addPicture },
        { icon: 'ri-table-line', label: 'Table…', run: addTable },
        { icon: 'ri-youtube-line', label: 'YouTube video…', run: addVideo },
        { icon: 'ri-separator', label: 'Divider line', run: () => insertBlock('divider', true) },
        { icon: 'ri-cursor-line', label: 'Button link…', run: addButtonLink },
        { icon: 'ri-emotion-happy-line', label: 'Emoji…', run: () => setTimeout(() => popover(wrapper, insertMenu, 'rx-emoji-pop', emoji => emojiMenu(emoji, picked => (closeMenus(), insertEmoji(picked)))), 0) },
        { separator: true },
        { heading: 'Call-out box (the current line)' },
        ...CALLOUT_KINDS.map(name => ({ icon: { info: 'ri-information-line', tip: 'ri-lightbulb-line', warning: 'ri-alert-line', danger: 'ri-error-warning-line' }[name], label: { info: 'Information', tip: 'Tip', warning: 'Warning', danger: 'Danger' }[name], run: () => setCallout(name) })),
        { icon: 'ri-close-circle-line', label: 'Remove call-out', run: () => setCallout(false) },
      ])
    )
  );

  /* ---------- Templates ---------- */

  function useTemplate(templateHtml) {
    const delta = htmlToDelta(templateHtml);
    applying = true;
    if (isEmpty()) {
      quill.setContents(delta, 'user');
    } else {
      const length = quill.getLength() - 1;
      quill.updateContents(new Delta().retain(length).concat(delta), 'user');
    }
    applying = false;
    sync('user');
    quill.focus();
  }

  async function saveCurrent() {
    if (isEmpty()) return say('Write something first, then save it as a template.', true);
    const values = await ask({ title: 'Save as template', text: 'Kept in this browser, for you only.', fields: [{ name: 'name', label: 'Template name', required: true, placeholder: 'e.g. Monthly safety reminder' }], confirmText: 'Save' });
    if (values) say(saveTemplate(kind, values.name, html()) ? `Saved “${values.name}”.` : 'This browser could not save the template.', false);
  }

  const templateMenu = wrapper.querySelector('.rx-template-menu');
  templateMenu.addEventListener('click', () =>
    popover(wrapper, templateMenu, 'rx-template-pop', menu => {
      const built = BUILT_IN_TEMPLATES[kind] || [];
      const mine = savedTemplates(kind);
      menuItems(menu, [
        ...(built.length ? [{ heading: 'Ready-made' }, ...built.map(item => ({ icon: 'ri-file-text-line', label: item.name, run: () => useTemplate(item.html) }))] : []),
        ...(mine.length ? [{ separator: true }, { heading: 'Saved by you' }] : []),
      ]);
      mine.forEach(item => {
        const row = document.createElement('div');
        row.className = 'rx-popover-row';
        const use = document.createElement('button');
        use.type = 'button';
        use.className = 'rx-popover-item';
        use.setAttribute('role', 'menuitem');
        use.innerHTML = '<i class="ri-bookmark-line" aria-hidden="true"></i><span></span>';
        use.querySelector('span').textContent = item.name;
        use.addEventListener('click', () => (closeMenus(), useTemplate(item.html)));
        const remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'rx-popover-x';
        remove.setAttribute('aria-label', `Delete template ${item.name}`);
        remove.title = 'Delete this template';
        remove.innerHTML = '<i class="ri-delete-bin-line" aria-hidden="true"></i>';
        remove.addEventListener('click', () => (deleteTemplate(item.id), row.remove()));
        row.append(use, remove);
        menu.appendChild(row);
      });
      menuItems(menu, [{ separator: true }, { icon: 'ri-save-line', label: 'Save this text as a template…', run: saveCurrent }]);
    })
  );

  /* ---------- Undo, redo, full screen ---------- */

  wrapper.querySelector('.rx-undo').addEventListener('click', () => quill.history.undo());
  wrapper.querySelector('.rx-redo').addEventListener('click', () => quill.history.redo());

  const fullButton = wrapper.querySelector('.rx-full');
  function setFullscreen(on) {
    wrapper.classList.toggle('is-fullscreen', on);
    document.body.classList.toggle('rx-editor-fullscreen', on);
    fullButton.setAttribute('aria-pressed', on ? 'true' : 'false');
    fullButton.title = fullButton.ariaLabel = on ? 'Leave full screen (Esc)' : 'Full screen';
    fullButton.querySelector('i').className = on ? 'ri-fullscreen-exit-line' : 'ri-fullscreen-line';
    quill.focus();
  }
  fullButton.addEventListener('click', () => setFullscreen(!wrapper.classList.contains('is-fullscreen')));
  wrapper.addEventListener('keydown', event => {
    if (event.key === 'Escape' && wrapper.classList.contains('is-fullscreen') && !document.querySelector('.swal2-container') && !wrapper.querySelector('.rx-popover')) {
      event.stopPropagation(); // the side panel must not close with it
      setFullscreen(false);
    }
  });

  /* ---------- Markdown-style shortcuts ---------- */

  const keyboard = quill.keyboard;
  keyboard.addBinding({ key: ' ', collapsed: true, format: { header: false, list: false, blockquote: false, callout: false }, prefix: /^#{1,2}$/ }, (range, context) => {
    const marks = context.prefix.length;
    quill.deleteText(range.index - marks, marks, 'user');
    quill.formatLine(range.index - marks, 1, 'header', marks === 1 ? 2 : 3, 'user');
  });
  keyboard.addBinding({ key: ' ', collapsed: true, format: { header: false, list: false, blockquote: false, callout: false }, prefix: /^>$/ }, range => {
    quill.deleteText(range.index - 1, 1, 'user');
    quill.formatLine(range.index - 1, 1, 'blockquote', true, 'user');
  });
  keyboard.addBinding({ key: 'Enter', collapsed: true, prefix: /^(---|___)$/ }, range => {
    quill.deleteText(range.index - 3, 3, 'user');
    quill.insertEmbed(range.index - 3, 'divider', true, 'user');
    quill.setSelection(range.index - 2, 0, 'silent');
  });
  // Enter on an empty line of a call-out leaves the box, as it does for a list.
  keyboard.addBinding({ key: 'Enter', collapsed: true, format: { callout: true }, empty: true }, () => {
    quill.format('callout', false, 'user');
  });
  // Quill's own Enter handling comes first and would swallow it: this one has to be asked before.
  const enterBindings = keyboard.bindings.Enter;
  if (Array.isArray(enterBindings)) enterBindings.unshift(enterBindings.pop());

  const INLINE = [
    { pattern: /\*\*([^*\s][^*]*?)\*\*$/, open: 2, close: 2, format: 'bold' },
    { pattern: /(?<![*\w])\*([^*\s][^*]*?)\*$/, open: 1, close: 1, format: 'italic' },
    { pattern: /~~([^~\s][^~]*?)~~$/, open: 2, close: 2, format: 'strike' },
  ];

  /** `**bold**`, `*italic*` and `~~strike~~` typed in the text turn into the formatting itself. */
  function markdownInline(delta, source) {
    if (source !== 'user' || applying) return;
    // Where the typing ended: after the text this change inserted.
    const insert = delta.ops.find(op => typeof op.insert === 'string');
    if (!insert || delta.ops.some(op => op.delete) || insert.insert.length > 200 || !/[*~]$/.test(insert.insert)) return;
    const end = (delta.ops[0] && delta.ops[0].retain ? delta.ops[0].retain : 0) + insert.insert.length;
    const [line, offset] = quill.getLine(end);
    if (!line) return;
    const start = end - offset;
    const before = quill.getText(start, offset);
    for (const rule of INLINE) {
      const found = rule.pattern.exec(before);
      if (!found || !/[*~]$/.test(before)) continue;
      const matchStart = start + found.index;
      const inner = found[1].length;
      setTimeout(() => {
        applying = true;
        quill.deleteText(matchStart + rule.open + inner, rule.close, 'user');
        quill.deleteText(matchStart, rule.open, 'user');
        quill.formatText(matchStart, inner, rule.format, true, 'user');
        quill.setSelection(matchStart + inner, 0, 'silent');
        quill.format(rule.format, false, 'user');
        applying = false;
        sync('user');
      }, 0);
      return;
    }
  }

  /* ---------- Pasting and dropping ---------- */

  // A picture pasted into the text is not kept inside it: its file is uploaded and placed like any other picture.
  quill.clipboard.addMatcher('IMG', () => new Delta());
  const imageOf = transfer => [...(transfer?.files || [])].find(file => file.type.startsWith('image/'));
  quill.root.addEventListener('paste', event => {
    const file = imageOf(event.clipboardData);
    if (file) {
      event.preventDefault();
      placePicture(file);
    }
  });
  quill.root.addEventListener('drop', event => {
    const file = imageOf(event.dataTransfer);
    if (file) {
      event.preventDefault();
      placePicture(file);
    }
  });

  // Pictures and tables are changed by double-clicking them.
  quill.root.addEventListener('dblclick', async event => {
    const figure = event.target.closest('.rx-figure');
    const table = event.target.closest('.rx-tableblock');
    const node = figure || table;
    if (!node) return;
    const blot = Quill.find(node);
    if (!blot) return;
    const index = quill.getIndex(blot);
    if (figure) {
      const values = await ask({ title: 'Picture caption', fields: [{ name: 'alt', label: 'Caption', value: figure.getAttribute('data-alt') || '', placeholder: 'Shown under the picture' }], confirmText: 'Save' });
      if (values) {
        quill.deleteText(index, 1, 'user');
        quill.insertEmbed(index, 'rximage', { file: figure.getAttribute('data-file'), alt: values.alt }, 'user');
      }
    } else {
      const edited = await editTable(JSON.parse(table.getAttribute('data-table') || '{}'));
      if (edited) {
        quill.deleteText(index, 1, 'user');
        quill.insertEmbed(index, 'rxtable', edited, 'user');
      }
    }
  });

  /* ---------- Unsaved text is kept in this browser ---------- */

  const draftBox = wrapper.querySelector('.rx-editor-draft');
  const draftKey = () => `rx.rich.draft:${location.pathname}:${textarea.id}:${form?.querySelector('[name="id"]')?.value ?? ''}`;
  let draftTimer = null;

  function scheduleDraft() {
    clearTimeout(draftTimer);
    draftTimer = setTimeout(() => {
      try {
        const current = html();
        if (current && dirty) localStorage.setItem(draftKey(), JSON.stringify({ html: current, at: Date.now() }));
        else localStorage.removeItem(draftKey());
      } catch {
        /* storage full or blocked: drafts are a convenience only */
      }
    }, 800);
  }

  function forgetDraft() {
    clearTimeout(draftTimer);
    dirty = false;
    try {
      localStorage.removeItem(draftKey());
    } catch {
      /* nothing stored */
    }
    draftBox.hidden = true;
  }

  function offerDraft() {
    draftBox.hidden = true;
    let saved = null;
    try {
      saved = JSON.parse(localStorage.getItem(draftKey()) || 'null');
    } catch {
      saved = null;
    }
    if (!saved || !saved.html || saved.html === html() || Date.now() - saved.at > 7 * 24 * 3600 * 1000) return;
    const when = new Date(saved.at).toLocaleString([], { dateStyle: 'medium', timeStyle: 'short' });
    draftBox.innerHTML = `<span><i class="ri-history-line" aria-hidden="true"></i> Unsaved text from ${when} was found.</span><button type="button" class="btn btn-sm btn-primary" data-restore>Restore it</button><button type="button" class="btn btn-sm btn-text-secondary" data-discard>Discard</button>`;
    draftBox.hidden = false;
    draftBox.querySelector('[data-restore]').onclick = () => {
      api.setHtml(saved.html);
      dirty = true;
      sync('user');
      draftBox.hidden = true;
    };
    draftBox.querySelector('[data-discard]').onclick = forgetDraft;
  }

  // A successful save of this form removes its draft.
  const saves = textarea.dataset.richSaves;
  if (saves && window.jQuery) {
    window.jQuery(document).ajaxSuccess((event, xhr, settings) => {
      if (String(settings.type).toUpperCase() === 'POST' && String(settings.url || '').includes(saves)) forgetDraft();
    });
  }

  /* ---------- The editor's methods ---------- */

  const api = {
    quill,
    /** Stored HTML of what is written ('' when empty). */
    html,
    /** What is written, without formatting. */
    plain,
    isEmpty,
    /** Replace the content (stored HTML from the server). */
    setHtml(value) {
      applying = true;
      quill.setContents(value ? htmlToDelta(value) : new Delta().insert('\n'), 'silent');
      quill.history.clear();
      applying = false;
      dirty = false;
      textarea.value = html();
      updateCounter();
      offerDraft();
    },
    clear() {
      api.setHtml('');
    },
    focus() {
      quill.focus();
    },
    forgetDraft,
  };

  editors.set(textarea, api);
  updateCounter();
  return api;
}
