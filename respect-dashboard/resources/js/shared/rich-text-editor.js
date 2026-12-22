/**
 * The rich text editor of the dashboard (Quill, bundled with the app: free, no account, no key, nothing loaded from
 * the internet).
 *
 *   const editor = initRichEditor(textarea, { placeholder, maxText: 4000 })
 *
 * The <textarea> stays in the form, hidden, and always holds the editor's HTML (empty when the editor is empty), so
 * the form's existing validation and submit code read it unchanged. The server cleans that HTML (App\Support\Text\
 * RichText); what the editor offers is exactly what the mobile app can show.
 */

'use strict';

import Quill from 'quill';
import 'quill/dist/quill.snow.css';
import './rich-text.scss';

const editors = new WeakMap();

/** The editor of a textarea, once initRichEditor ran on it. */
export function richEditorOf(textarea) {
  return textarea ? editors.get(textarea) || null : null;
}

/** HTML for text that was written before formatting existed: its paragraphs and line breaks. */
export function plainToHtml(text) {
  const clean = String(text ?? '')
    .replace(/\r\n?/g, '\n')
    .trim();
  if (!clean) return '';
  const escape = value => value.replace(/[&<>"']/g, ch => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[ch]);
  return clean
    .split(/\n{2,}/)
    .map(paragraph => `<p>${escape(paragraph).replace(/\n/g, '<br>')}</p>`)
    .join('');
}

const FORMATS = ['header', 'bold', 'italic', 'underline', 'strike', 'color', 'background', 'list', 'align', 'blockquote', 'link'];

const button = (cls, label, extra = '') =>
  `<button type="button" class="${cls}" aria-label="${label}" title="${label}" ${extra}></button>`;

function toolbarHtml() {
  return `
    <span class="ql-formats">
      <select class="ql-header" aria-label="Text style" title="Text style">
        <option value="" selected>Normal</option>
        <option value="2">Heading</option>
        <option value="3">Subheading</option>
      </select>
    </span>
    <span class="ql-formats">
      ${button('ql-bold', 'Bold (Ctrl+B)')}
      ${button('ql-italic', 'Italic (Ctrl+I)')}
      ${button('ql-underline', 'Underline (Ctrl+U)')}
      ${button('ql-strike', 'Strike-through')}
    </span>
    <span class="ql-formats">
      <select class="ql-color" aria-label="Text colour" title="Text colour"></select>
      <select class="ql-background" aria-label="Highlight colour" title="Highlight colour"></select>
    </span>
    <span class="ql-formats">
      ${button('ql-list', 'Numbered list', 'value="ordered"')}
      ${button('ql-list', 'Bulleted list', 'value="bullet"')}
      ${button('ql-blockquote', 'Quote')}
    </span>
    <span class="ql-formats">
      <select class="ql-align" aria-label="Alignment" title="Alignment">
        <option selected></option>
        <option value="center"></option>
        <option value="right"></option>
        <option value="justify"></option>
      </select>
    </span>
    <span class="ql-formats">
      ${button('ql-link', 'Link (Ctrl+K)')}
      ${button('ql-clean', 'Clear formatting')}
    </span>
    <span class="ql-formats rx-editor-history">
      <button type="button" class="rx-editor-undo" aria-label="Undo (Ctrl+Z)" title="Undo (Ctrl+Z)"><i class="ri-arrow-go-back-line" aria-hidden="true"></i></button>
      <button type="button" class="rx-editor-redo" aria-label="Redo (Ctrl+Shift+Z)" title="Redo (Ctrl+Shift+Z)"><i class="ri-arrow-go-forward-line" aria-hidden="true"></i></button>
    </span>`;
}

/**
 * @param {HTMLTextAreaElement} textarea
 * @param {{ placeholder?: string, maxText?: number, minHeight?: number }} [options]
 */
export function initRichEditor(textarea, { placeholder = '', maxText = 4000, minHeight = 200 } = {}) {
  if (!textarea) return null;
  const existing = editors.get(textarea);
  if (existing) return existing;

  const form = textarea.closest('form');
  const counter = form ? form.querySelector(`[data-ce-counter-for="${textarea.id}"]`) : null;
  const label = textarea.id ? document.querySelector(`label[for="${textarea.id}"]`) : null;

  const wrapper = document.createElement('div');
  wrapper.className = 'rx-editor';
  wrapper.innerHTML = `<div class="rx-editor-toolbar" role="toolbar" aria-label="Text formatting">${toolbarHtml()}</div><div class="rx-editor-body"></div>`;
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
      history: { delay: 600, maxStack: 100, userOnly: true }
    }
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

  wrapper.querySelector('.rx-editor-undo').addEventListener('click', () => quill.history.undo());
  wrapper.querySelector('.rx-editor-redo').addEventListener('click', () => quill.history.redo());

  const plain = () => quill.getText().replace(/\u00a0/g, ' ').trim();
  const isEmpty = () => plain() === '' && !quill.getContents().ops.some(op => op.insert && typeof op.insert === 'object');
  const html = () => (isEmpty() ? '' : quill.getSemanticHTML().replace(/&nbsp;/g, ' ').trim());

  let applying = false;

  function sync() {
    if (applying) return;
    // The text is capped like a maxlength: whatever goes past it (typing, pasting) is removed again.
    const length = quill.getLength() - 1;
    if (maxText && length > maxText) {
      applying = true;
      quill.deleteText(maxText, length, 'user');
      applying = false;
    }
    textarea.value = html();
    updateCounter();
    textarea.dispatchEvent(new Event('input', { bubbles: true }));
  }

  function updateCounter() {
    if (!counter) return;
    const length = Math.max(0, quill.getLength() - 1);
    counter.textContent = maxText ? `${length.toLocaleString()} / ${maxText.toLocaleString()}` : `${length}`;
    counter.classList.toggle('text-warning', maxText > 0 && length >= maxText * 0.9);
  }

  quill.on('text-change', sync);
  quill.on('selection-change', range => wrapper.classList.toggle('is-focused', Boolean(range)));

  const api = {
    quill,
    /** Safe-to-send HTML of what is written ('' when empty). */
    html,
    /** What is written, without formatting. */
    plain,
    isEmpty,
    /** Replace the content (HTML from the server, already cleaned there). */
    setHtml(value) {
      applying = true;
      quill.setContents(value ? quill.clipboard.convert({ html: value }) : [], 'silent');
      quill.history.clear();
      applying = false;
      textarea.value = html();
      updateCounter();
    },
    clear() {
      api.setHtml('');
    },
    focus() {
      quill.focus();
    }
  };

  editors.set(textarea, api);
  updateCounter();
  return api;
}
