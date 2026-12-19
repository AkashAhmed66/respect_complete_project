/**
 * The progress panel for Excel downloads and uploads that run in the background.
 *
 * Nothing heavy runs inside the click: the server records the job, answers at once (HTTP 202) and a queue worker does
 * the work. This script shows the job in a small panel at the bottom right of every dashboard page, polls its progress
 * and, when it is done, offers the file (downloads) or says what happened (uploads). The panel is rebuilt from the
 * server on every page load, so a job keeps showing after a refresh or a click to another page.
 *
 * Use it from page scripts:
 *   window.BackgroundTasks.start(url)                               a download (GET)
 *   window.BackgroundTasks.start(url, { method: 'POST', body })     an upload (FormData)
 * or declare it in the markup:
 *   <a href="..." data-bg-task>               a download link
 *   <form data-bg-upload action="...">        an upload form
 * and listen for `background-task:finished` on `document` (event.detail is the task) to refresh a table.
 */

'use strict';

(function () {
  if (window.BackgroundTasks) return;

  const BASE = (document.documentElement.getAttribute('data-base-url') || window.location.origin) + '/background-tasks';
  const CSRF = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
  const FAST = 1500; // ms between polls while something is running
  const SLOW = 4000; // after the first minute
  const WAITING_HINT_MS = 90 * 1000; // "still queued" hint

  /** id -> latest task data (server tasks plus local-only notices). */
  const tasks = new Map();
  /** id -> status last seen on this page, to tell "finished just now" from "was already finished". */
  const seen = new Map();
  let timer = null;
  let pollingSince = 0;
  let root = null;
  let collapsed = false;

  // ---------------------------------------------------------------- small helpers
  function el(tag, attrs = {}, ...children) {
    const node = document.createElement(tag);
    for (const [key, value] of Object.entries(attrs)) {
      if (value === null || value === undefined || value === false) continue;
      if (key === 'class') node.className = value;
      else if (key === 'text') node.textContent = value;
      else if (key.startsWith('on')) node.addEventListener(key.slice(2), value);
      else node.setAttribute(key, value === true ? '' : value);
    }
    for (const child of children.flat()) {
      if (child === null || child === undefined || child === false) continue;
      node.append(child.nodeType ? child : document.createTextNode(String(child)));
    }
    return node;
  }

  const isActive = task => task.status === 'queued' || task.status === 'processing';

  function request(url, options = {}) {
    const headers = {
      Accept: 'application/json',
      'X-Requested-With': 'XMLHttpRequest',
      'X-CSRF-TOKEN': CSRF(),
      ...(options.headers || {})
    };
    return fetch(url, { credentials: 'same-origin', ...options, headers }).then(async response => {
      let body = null;
      try {
        body = await response.json();
      } catch (e) {
        /* no json body */
      }
      if (!response.ok) {
        let message = body && body.message;
        if (body && body.errors) message = Object.values(body.errors).flat().join(' ');
        if (!message) {
          message =
            response.status === 419 || response.status === 401
              ? 'Your session has expired. Reload the page and sign in again.'
              : response.status === 403
                ? 'You do not have permission to do this.'
                : response.status === 413
                  ? 'The file is too large.'
                  : 'Something went wrong. Please try again in a moment.';
        }
        const error = new Error(message);
        error.status = response.status;
        throw error;
      }
      return body;
    });
  }

  // ---------------------------------------------------------------- styles and root
  function ensureRoot() {
    if (root) return root;

    document.head.append(
      el('style', {
        text: `
        .rx-tray{position:fixed;right:1rem;bottom:1rem;width:min(380px,calc(100vw - 2rem));z-index:1095;font-size:.875rem}
        .rx-tray-card{background:var(--bs-paper-bg,var(--bs-body-bg,#fff));color:var(--bs-body-color,#444);border:1px solid var(--bs-border-color,#e6e6e8);border-radius:.5rem;box-shadow:0 .5rem 1.5rem rgba(20,20,40,.18);overflow:hidden}
        .rx-tray-head{display:flex;align-items:center;justify-content:space-between;padding:.5rem .75rem;border-bottom:1px solid var(--bs-border-color,#e6e6e8);cursor:pointer;user-select:none;font-weight:600}
        .rx-tray-list{max-height:60vh;overflow:auto}
        .rx-task{padding:.65rem .75rem;border-bottom:1px solid var(--bs-border-color,#e6e6e8)}
        .rx-task:last-child{border-bottom:0}
        .rx-task-title{font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .rx-task-stage{color:var(--bs-secondary-color,#777);margin:.15rem 0 .4rem}
        .rx-task .progress{height:.45rem}
        .rx-task.is-queued .progress-bar{opacity:.45}
        .rx-task-x{border:0;background:transparent;color:inherit;opacity:.55;line-height:1;padding:.1rem .25rem;font-size:1.1rem}
        .rx-task-x:hover{opacity:1}
        .rx-task-note{margin-top:.4rem;font-size:.8rem;color:var(--bs-secondary-color,#777)}
        .rx-task-error{margin-top:.25rem;color:var(--bs-danger,#dc3545)}
        .rx-task-actions{margin-top:.5rem;display:flex;gap:.5rem;flex-wrap:wrap}
        @media (prefers-reduced-motion:reduce){.rx-task .progress-bar{animation:none!important}}
      `
      })
    );

    root = el('div', { class: 'rx-tray', 'aria-live': 'polite', hidden: true });
    document.body.append(root);
    return root;
  }

  // ---------------------------------------------------------------- rendering
  function taskNode(task) {
    const active = isActive(task);
    const failed = task.status === 'failed';
    const done = task.status === 'completed';
    const icon = task.type === 'import' ? 'ri-upload-2-line' : 'ri-download-2-line';
    const waited = task.status === 'queued' && task.created_at && Date.now() - Date.parse(task.created_at) > WAITING_HINT_MS;

    const barClass =
      'progress-bar ' + (failed ? 'bg-danger' : done ? 'bg-success' : 'progress-bar-striped progress-bar-animated');
    // A job that no worker has picked up yet shows a full, pale, moving bar: "waiting", not "0%".
    const width = task.status === 'queued' ? 100 : Math.max(task.progress || 0, active ? 3 : 0);

    const stage = failed
      ? 'Failed'
      : done
        ? task.result?.message || task.stage || 'Done'
        : task.status === 'queued'
          ? 'Waiting for a free worker…'
          : task.stage || 'Working…';

    const actions = [];
    if (done && task.download_url) {
      actions.push(
        el(
          'a',
          { class: 'btn btn-success btn-sm', href: task.download_url, download: task.file_name || true },
          el('i', { class: 'ri-download-2-line me-1' }),
          'Download'
        )
      );
    }
    if (failed && task.result?.errors?.length) {
      actions.push(
        el(
          'button',
          { type: 'button', class: 'btn btn-outline-danger btn-sm', onclick: () => showProblems(task) },
          `View ${task.result.error_total || task.result.errors.length} problem rows`
        )
      );
    }

    return el(
      'div',
      { class: 'rx-task is-' + task.status, 'data-task': task.id },
      el(
        'div',
        { class: 'd-flex align-items-start gap-2' },
        el('i', { class: icon + ' mt-1 ' + (failed ? 'text-danger' : done ? 'text-success' : 'text-primary') }),
        el('div', { class: 'flex-grow-1', style: 'min-width:0' }, el('div', { class: 'rx-task-title', title: task.title, text: task.title })),
        el('button', { type: 'button', class: 'rx-task-x', 'aria-label': 'Dismiss', title: 'Dismiss', onclick: () => dismiss(task), text: '×' })
      ),
      el('div', { class: 'rx-task-stage' + (failed ? ' text-danger' : ''), text: stage }),
      failed
        ? el('div', { class: 'rx-task-error', text: task.error || '' })
        : el(
            'div',
            { class: 'd-flex align-items-center gap-2' },
            el(
              'div',
              { class: 'progress flex-grow-1', role: 'progressbar', 'aria-valuemin': 0, 'aria-valuemax': 100, 'aria-valuenow': task.progress || 0 },
              el('div', { class: barClass, style: `width:${width}%` })
            ),
            el('span', { class: 'text-nowrap small', text: task.status === 'queued' ? 'Queued' : (task.progress || 0) + '%' })
          ),
      waited
        ? el('div', { class: 'rx-task-note', text: 'Still waiting. If this does not start soon, ask your administrator to check that the queue worker is running.' })
        : null,
      actions.length ? el('div', { class: 'rx-task-actions' }, actions) : null
    );
  }

  function render() {
    const list = [...tasks.values()].sort((a, b) => (b.created_at || '').localeCompare(a.created_at || ''));
    const host = ensureRoot();
    host.hidden = list.length === 0;
    if (!list.length) return;

    const running = list.filter(isActive).length;
    host.replaceChildren(
      el(
        'div',
        { class: 'rx-tray-card' },
        el(
          'div',
          { class: 'rx-tray-head', onclick: () => ((collapsed = !collapsed), render()) },
          el('span', { text: running ? `Working on ${running} file${running === 1 ? '' : 's'}…` : 'Downloads and uploads' }),
          el('i', { class: collapsed ? 'ri-arrow-up-s-line' : 'ri-arrow-down-s-line' })
        ),
        collapsed ? null : el('div', { class: 'rx-tray-list' }, list.map(taskNode))
      )
    );
  }

  /** A modal listing the rows of an uploaded file that need fixing. */
  function showProblems(task) {
    const rows = task.result?.errors || [];
    const total = task.result?.error_total || rows.length;
    const body = el(
      'div',
      { class: 'modal-body' },
      el('p', { class: 'mb-3', text: task.error || 'Import failed. No rows were imported.' }),
      el(
        'ul',
        { class: 'list-unstyled mb-0' },
        rows.map(row =>
          el(
            'li',
            { class: 'mb-3' },
            el('strong', { text: 'Row ' + row.row }),
            row.data ? el('div', { class: 'text-muted small text-break', text: row.data }) : null,
            el('ul', { class: 'mb-0 ps-4' }, (row.errors || []).map(message => el('li', { text: message })))
          )
        )
      ),
      total > rows.length ? el('p', { class: 'mt-3 mb-0 fw-medium', text: `…and ${total - rows.length} more rows with problems. Fix these first and upload again.` }) : null
    );
    const modal = el(
      'div',
      { class: 'modal fade', tabindex: '-1' },
      el(
        'div',
        { class: 'modal-dialog modal-dialog-scrollable modal-lg' },
        el(
          'div',
          { class: 'modal-content' },
          el(
            'div',
            { class: 'modal-header' },
            el('h5', { class: 'modal-title', text: task.title }),
            el('button', { type: 'button', class: 'btn-close', 'data-bs-dismiss': 'modal', 'aria-label': 'Close' })
          ),
          body,
          el('div', { class: 'modal-footer' }, el('button', { type: 'button', class: 'btn btn-secondary', 'data-bs-dismiss': 'modal', text: 'Close' }))
        )
      )
    );
    document.body.append(modal);
    modal.addEventListener('hidden.bs.modal', () => modal.remove());
    window.bootstrap.Modal.getOrCreateInstance(modal).show();
  }

  // ---------------------------------------------------------------- state and polling
  function apply(task) {
    const before = seen.get(task.id);
    tasks.set(task.id, task);
    seen.set(task.id, task.status);
    // A job we watched run has just finished: tell the page (a table can reload itself).
    if (before && (before === 'queued' || before === 'processing') && !isActive(task)) {
      document.dispatchEvent(new CustomEvent('background-task:finished', { detail: task }));
    }
  }

  function schedule() {
    clearTimeout(timer);
    timer = null;
    if (![...tasks.values()].some(task => isActive(task) && !task.local)) return;

    pollingSince = pollingSince || Date.now();
    timer = setTimeout(refresh, Date.now() - pollingSince > 60000 ? SLOW : FAST);
  }

  function refresh() {
    return request(BASE)
      .then(body => {
        const fromServer = new Map(body.tasks.map(task => [task.id, task]));
        for (const id of [...tasks.keys()]) {
          if (!fromServer.has(id) && !tasks.get(id).local) tasks.delete(id);
        }
        body.tasks.forEach(apply);
      })
      .catch(() => {
        /* a failed poll is retried by the next one */
      })
      .finally(() => {
        if (![...tasks.values()].some(isActive)) pollingSince = 0;
        render();
        schedule();
      });
  }

  function dismiss(task) {
    tasks.delete(task.id);
    seen.delete(task.id);
    render();
    if (!task.local) {
      request(`${BASE}/${encodeURIComponent(task.id)}/dismiss`, { method: 'POST' }).catch(() => {});
    }
  }

  /** A notice that only lives in this page (the request itself was refused). */
  function notice(title, message) {
    const id = 'local-' + Date.now();
    tasks.set(id, { id, local: true, type: 'export', title, status: 'failed', stage: 'Failed', error: message, progress: 0, created_at: new Date().toISOString() });
    render();
    setTimeout(() => dismiss({ id, local: true }), 15000);
  }

  // ---------------------------------------------------------------- public API
  /**
   * Starts a background download or upload. Resolves with the task once the server accepted it (it is then running in
   * the panel); rejects with an Error whose message is already shown in the panel.
   */
  function start(url, { method = 'GET', body = null, title = 'File' } = {}) {
    return request(url, { method, body })
      .then(response => {
        if (response && response.task) {
          pollingSince = 0;
          apply(response.task);
          collapsed = false;
          render();
          schedule();
        }
        return response.task;
      })
      .catch(error => {
        notice(title, error.message);
        throw error;
      });
  }

  window.BackgroundTasks = { start, refresh };

  // ---------------------------------------------------------------- markup hooks
  document.addEventListener('click', event => {
    const link = event.target.closest('a[data-bg-task]');
    if (!link || event.defaultPrevented) return;
    event.preventDefault();
    start(link.href, { title: link.textContent.trim() || 'Download' }).catch(() => {});
  });

  document.addEventListener('submit', event => {
    const form = event.target.closest('form[data-bg-upload]');
    if (!form) return;
    event.preventDefault();

    const file = form.querySelector('input[type="file"]');
    if (file && !file.files.length) return;
    const button = form.querySelector('[type="submit"]');
    button && (button.disabled = true);
    form.querySelector('.rx-upload-error')?.remove();

    start(form.action, { method: 'POST', body: new FormData(form), title: form.dataset.bgUpload || 'Upload' })
      .then(() => {
        form.reset();
        // The offcanvas that held the form closes: the panel takes over.
        const canvas = form.closest('.offcanvas');
        canvas && window.bootstrap?.Offcanvas.getInstance(canvas)?.hide();
      })
      .catch(error => {
        form.append(el('div', { class: 'alert alert-danger mt-4 mb-0 rx-upload-error', role: 'alert', text: error.message }));
      })
      .finally(() => button && (button.disabled = false));
  });

  // A page that was left while a file was in the making finds it again.
  const resume = () => {
    if (document.querySelector('meta[name="csrf-token"]') && document.querySelector('.layout-wrapper')) refresh();
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', resume);
  else resume();
})();
