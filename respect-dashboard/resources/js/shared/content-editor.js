/**
 * The content editor panel (x-content-editor.panel): department chips, the cover picture drop
 * zone, character counters, end-date shortcuts and the live phone preview.
 *
 * The page script keeps loading and saving the record; it calls `create()` when the panel opens
 * for a new item, `edit(record)` once an existing one is loaded, and `clear()` when it closes.
 */

import './content-editor.scss';
import { initRichEditor, richEditorOf, plainToHtml, htmlForDisplay } from './rich-text-editor';
import { initAudiencePicker } from './audience-picker';

// Departments are stored joined with a comma and seven spaces; the mobile API splits on it.
export const DEPARTMENT_SEPARATOR = ',       ';

const MAX_IMAGE_BYTES = 5 * 1024 * 1024;
const IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

const PLACEHOLDER = {
  title: 'Your title appears here',
  description: 'The full text appears here as workers read it.'
};

/** Text for the preview's placeholders and empty values. */
const valueOf = el => (el ? String(el.value ?? '').trim() : '');

/** YouTube video id of a link, or null (the app plays these inside its own player). */
export function youTubeId(link) {
  if (!link) return null;
  const match = String(link).match(
    /(?:youtube\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/|live\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/
  );
  return match ? match[1] : null;
}

/** Is the link one the app opens (http/https)? */
export const isWebLink = link => /^https?:\/\/\S+$/i.test(String(link || '').trim());

/** "12 Jan 2027" for a YYYY-MM-DD value. */
function formatDay(value) {
  const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(value || '');
  if (!match) return '';
  const date = new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3]));
  return date.toLocaleDateString(undefined, { day: 'numeric', month: 'short', year: 'numeric' });
}

/** YYYY-MM-DD for today plus `days`, in the browser's time zone. */
function dayFromToday(days) {
  const date = new Date();
  date.setDate(date.getDate() + days);
  const pad = n => String(n).padStart(2, '0');
  return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
}

function formatBytes(bytes) {
  if (bytes < 1024) return `${bytes} B`;
  if (bytes < 1024 * 1024) return `${Math.round(bytes / 1024)} KB`;
  return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

/** URL of a stored picture name (or an absolute URL as is). */
function storedImageUrl(name) {
  if (!name) return '';
  if (/^https?:\/\//i.test(name)) return name;
  const base = typeof baseUrl === 'string' ? baseUrl : '/';
  return `${base}images/${encodeURIComponent(name)}`;
}

/**
 * @param {object} options
 * @param {HTMLFormElement} options.form   the editor's form
 * @param {object} options.fields          preview roles -> element ids, e.g. { title: 'notice-title' }
 *   roles: title, description, author, link, category, endDate, image
 * @param {string} [options.noun]          "notice", used in the footer hint
 * @param {string} [options.action]        button text in the preview for quizzes and surveys
 */
export function initContentEditor({ form, fields = {}, noun = 'item', action = null, drafts = false }) {
  if (!form) return null;

  const panel = form.closest('.offcanvas');
  const module = form.dataset.ceModule;
  const defaultImage = form.dataset.ceDefaultImage || '';
  const defaultName = form.dataset.ceDefaultName || '';
  const publishLabel = form.dataset.cePublishLabel || 'Publish';
  const submit = form.querySelector('[type="submit"]');
  const footerHint = form.querySelector('[data-ce-footer-hint]');
  const field = role => (fields[role] ? document.getElementById(fields[role]) : null);
  const preview = name => form.querySelectorAll(`[data-ce-p="${name}"]`);
  const setText = (name, text) => preview(name).forEach(el => (el.textContent = text));

  let mode = 'create';
  let isDraft = false; // the item being edited is still a draft (quizzes and surveys only)
  let currentImage = ''; // URL of the saved picture while editing
  let usingDefault = true;
  let pickedUrl = ''; // object URL of a newly picked file

  /* ---------- Departments ---------- */

  const deptBox = form.querySelector('[data-ce-departments]');
  const deptField = form.querySelector('#departments');
  const deptChecks = () => Array.from(form.querySelectorAll('input[name="option"]'));
  const selectAll = form.querySelector('#selectAll');
  const deptCount = form.querySelector('[data-ce-dept-count]');

  function syncDepartments(revalidate = true) {
    const checks = deptChecks();
    const chosen = checks.filter(c => c.checked).map(c => c.value);
    if (deptField) {
      deptField.value = chosen.join(DEPARTMENT_SEPARATOR);
      if (revalidate) deptField.dispatchEvent(new Event('input', { bubbles: true }));
    }
    if (selectAll) {
      selectAll.checked = checks.length > 0 && chosen.length === checks.length;
      selectAll.indeterminate = chosen.length > 0 && chosen.length < checks.length;
    }
    if (deptCount) deptCount.textContent = audienceText(chosen.length, checks.length);
  }

  function audienceText(chosen, total) {
    if (!total) return '';
    if (chosen === 0) return 'No department selected yet.';
    if (chosen === total) return `All ${total} departments will receive it.`;
    return `${chosen} of ${total} departments will receive it.`;
  }

  if (deptBox) {
    deptBox.addEventListener('change', event => {
      if (event.target === selectAll) {
        deptChecks().forEach(c => (c.checked = selectAll.checked));
      }
      syncDepartments();
    });
    const search = deptBox.querySelector('[data-ce-dept-search]');
    if (search) {
      search.addEventListener('input', () => {
        const term = search.value.trim().toLowerCase();
        deptBox.querySelectorAll('[data-ce-dept-name]').forEach(label => {
          label.hidden = term !== '' && !label.dataset.ceDeptName.includes(term);
        });
      });
    }
  }

  /** Tick the departments of a saved record ("A,       B"). */
  function checkDepartments(departments) {
    const chosen = departments
      ? String(departments)
          .split(DEPARTMENT_SEPARATOR)
          .map(name => name.trim())
      : [];
    deptChecks().forEach(c => (c.checked = chosen.includes(c.value.trim())));
    syncDepartments(false);
  }

  /* ---------- Who receives it (a super admin in the platform view) ---------- */

  const audience = initAudiencePicker(form.querySelector('[data-ce-audience]'));
  const defaultAuthor = form.dataset.ceDefaultAuthor || '';
  // A super admin's items go out as the Super Admin, unless they write something else.
  const fillAuthor = () => {
    const input = field('author');
    if (defaultAuthor && input && !input.value.trim()) input.value = defaultAuthor;
  };

  /* ---------- Formatted text ---------- */

  // Text areas marked data-rich become the rich text editor; the textarea keeps holding its HTML.
  Array.from(form.querySelectorAll('textarea[data-rich]')).forEach(textarea =>
    initRichEditor(textarea, {
      placeholder: textarea.getAttribute('placeholder') || '',
      maxText: Number(textarea.dataset.richMax) || 4000
    })
  );
  const richOf = el => richEditorOf(el);

  /* ---------- Character counters and growing text areas ---------- */

  const counted = Array.from(form.querySelectorAll('[data-ce-count]'));
  function updateCounter(input) {
    const out = form.querySelector(`[data-ce-counter-for="${input.id}"]`);
    if (!out) return;
    const max = Number(input.getAttribute('maxlength')) || 0;
    const length = input.value.length;
    out.textContent = max ? `${length.toLocaleString()} / ${max.toLocaleString()}` : `${length}`;
    out.classList.toggle('text-warning', max > 0 && length >= max * 0.9);
  }
  function autoGrow(textarea) {
    textarea.style.height = 'auto';
    textarea.style.height = `${Math.min(textarea.scrollHeight + 2, 420)}px`;
  }
  counted.forEach(input => input.addEventListener('input', () => updateCounter(input)));
  const growing = Array.from(form.querySelectorAll('textarea[data-ce-grow]'));
  growing.forEach(t => t.addEventListener('input', () => autoGrow(t)));

  /* ---------- End date shortcuts ---------- */

  form.querySelectorAll('[data-ce-days]').forEach(button => {
    button.addEventListener('click', () => {
      const input = field('endDate');
      if (!input) return;
      input.value = dayFromToday(Number(button.dataset.ceDays));
      input.dispatchEvent(new Event('input', { bubbles: true }));
      input.dispatchEvent(new Event('change', { bubbles: true }));
    });
  });
  const endInput = field('endDate');
  if (endInput && endInput.type === 'date') {
    endInput.min = dayFromToday(0);
  }

  /* ---------- Cover picture ---------- */

  const imageBox = form.querySelector('[data-ce-image]');
  const imageInput = field('image');
  const drop = imageBox?.querySelector('[data-ce-drop]');
  const imageError = imageBox?.querySelector('[data-ce-image-error]');
  const imageHint = imageBox?.querySelector('[data-ce-image-hint]');

  function showImageError(message) {
    if (!imageError) return;
    imageError.textContent = message || '';
    imageError.hidden = !message;
  }

  function releasePicked() {
    if (pickedUrl) URL.revokeObjectURL(pickedUrl);
    pickedUrl = '';
  }

  function renderImageBox() {
    if (!drop) return;
    const file = imageInput?.files?.[0];
    const shown = file ? pickedUrl : usingDefault ? '' : currentImage;
    drop.classList.toggle('is-filled', Boolean(shown));
    const thumb = drop.querySelector('[data-ce-thumb]');
    if (thumb) thumb.src = shown || '';
    const name = drop.querySelector('[data-ce-file-name]');
    const meta = drop.querySelector('[data-ce-file-meta]');
    if (file) {
      name.textContent = file.name;
      meta.textContent = `${formatBytes(file.size)} · new picture, saved when you submit`;
    } else if (shown) {
      name.textContent = 'Current picture';
      meta.textContent = 'Kept unless you replace it';
    }
    const remove = drop.querySelector('[data-ce-remove]');
    // A saved picture can only be replaced (the server keeps it when no file is sent).
    if (remove) remove.hidden = !file;
    if (imageHint) {
      imageHint.textContent =
        mode === 'edit' && !file && !usingDefault
          ? 'Pick a new picture to replace the current one.'
          : 'No picture? The app shows its standard picture for this section.';
    }
  }

  function acceptFile(file) {
    showImageError('');
    if (!file || !imageInput) return;
    if (!IMAGE_TYPES.includes(file.type)) {
      showImageError('Choose a JPG, PNG, WEBP or GIF picture.');
      imageInput.value = '';
      return;
    }
    if (file.size > MAX_IMAGE_BYTES) {
      showImageError(`This picture is ${formatBytes(file.size)}. The limit is 5 MB.`);
      imageInput.value = '';
      return;
    }
    releasePicked();
    pickedUrl = URL.createObjectURL(file);
    renderImageBox();
    renderPreview();
  }

  if (imageInput && drop) {
    const browse = () => imageInput.click();
    drop.querySelector('[data-ce-browse]')?.addEventListener('click', browse);
    drop.querySelector('[data-ce-browse]')?.addEventListener('keydown', event => {
      if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        browse();
      }
    });
    drop.querySelector('[data-ce-replace]')?.addEventListener('click', browse);
    drop.querySelector('[data-ce-remove]')?.addEventListener('click', () => {
      imageInput.value = '';
      releasePicked();
      showImageError('');
      renderImageBox();
      renderPreview();
    });
    imageInput.addEventListener('change', () => {
      const file = imageInput.files?.[0];
      if (file) acceptFile(file);
      else {
        releasePicked();
        renderImageBox();
        renderPreview();
      }
    });
    ['dragenter', 'dragover'].forEach(type =>
      drop.addEventListener(type, event => {
        event.preventDefault();
        drop.classList.add('is-dragging');
      })
    );
    ['dragleave', 'drop'].forEach(type =>
      drop.addEventListener(type, event => {
        event.preventDefault();
        drop.classList.remove('is-dragging');
      })
    );
    drop.addEventListener('drop', event => {
      const file = event.dataTransfer?.files?.[0];
      if (!file) return;
      try {
        const transfer = new DataTransfer();
        transfer.items.add(file);
        imageInput.files = transfer.files;
      } catch (e) {
        showImageError('Your browser cannot take dropped files here; use browse instead.');
        return;
      }
      acceptFile(file);
    });
  }

  /* ---------- Live preview ---------- */

  function pictureUrl() {
    if (imageInput?.files?.[0] && pickedUrl) return pickedUrl;
    if (!usingDefault && currentImage) return currentImage;
    return defaultImage;
  }

  function renderPreview() {
    const title = valueOf(field('title'));
    const descriptionEl = field('description');
    const rich = richOf(descriptionEl);
    const description = rich ? rich.plain() : valueOf(descriptionEl);
    const author = valueOf(field('author'));
    const link = valueOf(field('link'));
    // Category: a <select>, or a group of radio cards (each with data-label).
    const categoryEl = field('category');
    let category = '';
    if (categoryEl?.tagName === 'SELECT') {
      category =
        categoryEl.value && categoryEl.selectedIndex >= 0
          ? categoryEl.options[categoryEl.selectedIndex].text.trim()
          : '';
    } else if (categoryEl) {
      category = categoryEl.querySelector('input:checked')?.dataset.label ?? '';
    }
    const endDate = formatDay(valueOf(field('endDate')));

    preview('title').forEach(el => {
      el.textContent = title || PLACEHOLDER.title;
      el.classList.toggle('is-placeholder', !title);
    });

    preview('description').forEach(el => {
      if (rich && description) {
        el.innerHTML = htmlForDisplay(rich.html());
      } else {
        el.textContent = description || PLACEHOLDER.description;
      }
      el.classList.toggle('is-placeholder', !description);
      el.hidden = !field('description');
    });

    // The list card's second line: the description, or for quizzes and surveys the end date.
    setText('summary', field('description') ? description.replace(/\s+/g, ' ') : endDate ? `Ends ${endDate}` : '');

    const metaParts = ['Today'];
    if (author) metaParts.push(author);
    setText('meta', metaParts.join(' · '));

    preview('category').forEach(el => {
      el.textContent = category;
      el.hidden = !category;
    });

    preview('ends').forEach(el => {
      el.hidden = !field('endDate');
      el.querySelector('span').textContent = endDate ? `Open until ${endDate}` : 'Pick an end date';
    });

    // Picture: a YouTube link shows the video in the app's header instead of the picture.
    const videoId = youTubeId(link);
    const picture = pictureUrl();
    preview('image').forEach(img => {
      img.src = videoId ? `https://img.youtube.com/vi/${videoId}/mqdefault.jpg` : picture;
    });
    preview('hero').forEach(img => {
      img.src = videoId ? `https://img.youtube.com/vi/${videoId}/hqdefault.jpg` : picture;
    });
    preview('play').forEach(el => (el.hidden = !videoId));

    preview('link').forEach(el => {
      const show = Boolean(link) && !videoId && isWebLink(link);
      el.hidden = !show;
      el.querySelector('small').textContent = link;
    });

    preview('action').forEach(el => {
      el.hidden = !action;
      el.textContent = action || '';
    });
  }

  form.addEventListener('input', renderPreview);
  form.addEventListener('change', renderPreview);

  // Which phone screen is shown
  const viewButtons = Array.from(form.querySelectorAll('[data-ce-view]'));
  function showView(view) {
    viewButtons.forEach(b => {
      const active = b.dataset.ceView === view;
      b.classList.toggle('active', active);
      b.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
    form.querySelectorAll('[data-ce-screen]').forEach(screen => {
      screen.hidden = screen.dataset.ceScreen !== view;
    });
  }
  viewButtons.forEach(b => b.addEventListener('click', () => showView(b.dataset.ceView)));
  const defaultView = module === 'quiz' || module === 'survey' ? 'list' : 'detail';

  /* ---------- Modes ---------- */

  /** What the footer says about notifying workers. */
  function hint(next) {
    if (drafts && (next === 'create' || isDraft)) {
      return `Saved as a draft: workers see nothing and are not notified until you add the questions and publish this ${noun}.`;
    }
    return next === 'edit'
      ? 'Changes show in the app straight away. Workers are not notified again.'
      : `Workers in the chosen departments get a notification when you publish this ${noun}.`;
  }

  function setMode(next) {
    mode = next;
    if (submit && !submit.disabled) {
      submit.innerHTML =
        next === 'edit'
          ? '<i class="ri-save-3-line me-1"></i>Save changes'
          : `<i class="ri-send-plane-line me-1"></i>${publishLabel}`;
    }
    if (footerHint) {
      footerHint.textContent = hint(next);
    }
  }

  function refreshAll() {
    counted.forEach(updateCounter);
    growing.forEach(autoGrow);
    syncDepartments(false);
    renderImageBox();
    renderPreview();
  }

  /** A new, empty item. */
  function create() {
    isDraft = false;
    richOf(field('description'))?.clear();
    audience?.reset();
    setTimeout(fillAuthor, 0);
    setMode('create');
    currentImage = '';
    usingDefault = true;
    releasePicked();
    if (imageInput) imageInput.value = '';
    showImageError('');
    showView(defaultView);
    // The page script clears its own fields first; this runs after it.
    setTimeout(refreshAll, 0);
  }

  /** An existing item, after the page script has filled the fields. */
  function edit(record = {}) {
    isDraft = Boolean(record.draft);
    setMode('edit');
    releasePicked();
    if (imageInput) imageInput.value = '';
    showImageError('');
    const stored = record.imageUrl || '';
    usingDefault = !stored || stored === defaultName;
    currentImage = usingDefault ? '' : storedImageUrl(stored);
    if ('departments' in record && !audience) checkDepartments(record.departments);
    if (audience) audience.set(record.audience);
    // Text written before formatting existed has no formatted copy yet: its paragraphs become the starting point.
    richOf(field('description'))?.setHtml(record.description_html || plainToHtml(record.description));
    showView(defaultView);
    refreshAll();
  }

  /** The panel closed: drop the picked file and reset the picture box. */
  function clear() {
    releasePicked();
    if (imageInput) imageInput.value = '';
    showImageError('');
    currentImage = '';
    usingDefault = true;
    setTimeout(refreshAll, 0);
  }

  // Reset to a new item whenever the panel opens without an edit in progress.
  panel?.addEventListener('hidden.bs.offcanvas', clear);

  showView(defaultView);
  setMode('create');
  refreshAll();

  return { create, edit, clear, refresh: refreshAll, checkDepartments, syncDepartments, audience };
}
