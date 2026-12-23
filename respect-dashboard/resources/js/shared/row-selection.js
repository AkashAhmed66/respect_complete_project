/**
 * Tick rows in a server-side DataTable and delete them together.
 *
 *   dt = selectableDataTable($table, config, { enabled, noun, plural, url })
 *
 * What it adds to a table:
 *  - a checkbox column on the far left (a "select all on this page" box in its header), shown only when `enabled`
 *    (the person may delete here), so the page's own column numbers in `config` stay as they are written: the helper
 *    shifts them by one;
 *  - a floating bar that slides up from the bottom only while something is ticked: "3 selected", Clear and Delete;
 *  - the delete itself: one confirmation, one request (`url`, POST `ids[]`), a summary of what was removed.
 *
 * Ticks live on the current page only: changing the page, the search or a filter clears them, so nobody deletes rows
 * they can no longer see. A redraw of the same page (after a save, say) keeps the ticks of rows still shown.
 *
 * options.code: 'factory' | 'brand' asks for the 4-digit code mailed to the signed-in user first (one code for the
 * whole selection, see DeletionConfirmation::forMany).
 */

'use strict';

import { escapeHtml, confirmDelete, notifySuccess, notifyError, askDeletionCode } from './dashboard';

const SELECT_CLASS = 'rx-select-col';

const shiftTarget = target => {
  if (typeof target === 'number') return target >= 0 ? target + 1 : target;
  if (Array.isArray(target)) return target.map(shiftTarget);
  return target; // '_all', class names, selectors
};

/** Copy of the config with one more column in front and every column number moved over by one. */
function shiftConfig(config) {
  const next = { ...config };

  const selectColumn = {
    data: null,
    // Left empty on purpose: Responsive's detail popup skips columns without a title. The header box is added after init.
    title: '',
    className: `${SELECT_CLASS} all text-center`,
    orderable: false,
    searchable: false,
    defaultContent: '',
    render: (data, type, full) =>
      type === 'display' && full && full.id !== undefined && full.id !== null
        ? `<input type="checkbox" class="form-check-input rx-select-row" value="${escapeHtml(full.id)}" aria-label="Select this row"${full.locked ? ' disabled title="Sent by the Super Admin"' : ''}>`
        : ''
  };
  next.columns = [selectColumn, ...(config.columns || [])];

  if (config.columnDefs) {
    next.columnDefs = config.columnDefs.map(def => ({ ...def, targets: shiftTarget(def.targets) }));
  }
  if (Array.isArray(config.order)) {
    next.order = config.order.map(([index, direction]) => [shiftTarget(index), direction]);
  }

  // Exports list columns by number; the checkbox column is never part of a file.
  const seen = new WeakSet();
  const shiftExports = node => {
    if (!node || typeof node !== 'object' || seen.has(node)) return;
    seen.add(node);
    if (node.exportOptions && typeof node.exportOptions === 'object' && !seen.has(node.exportOptions)) {
      seen.add(node.exportOptions);
      const columns = node.exportOptions.columns;
      node.exportOptions.columns = Array.isArray(columns)
        ? columns.map(shiftTarget)
        : columns || `:visible:not(.${SELECT_CLASS})`;
    }
    (Array.isArray(node) ? node : [node.buttons, node.exportOptions]).forEach(child => {
      if (Array.isArray(child)) child.forEach(shiftExports);
    });
    if (Array.isArray(node.buttons)) node.buttons.forEach(shiftExports);
  };
  if (Array.isArray(config.buttons)) {
    next.buttons = config.buttons;
    config.buttons.forEach(shiftExports);
  }

  // Responsive's "+" control column keeps working when it is not the first one any more.
  const control = (next.columnDefs || []).find(def => /\bcontrol\b/.test(def.className || ''));
  if (control && config.responsive && config.responsive.details) {
    const target = [].concat(control.targets).find(value => typeof value === 'number');
    if (target !== undefined) {
      next.responsive = { ...config.responsive, details: { ...config.responsive.details, target } };
    }
  }

  return next;
}

let bar = null;

/** The one floating bar of the page. */
function selectionBar() {
  if (bar) return bar;
  const element = document.createElement('div');
  element.className = 'rx-selection-bar';
  element.setAttribute('role', 'region');
  element.setAttribute('aria-label', 'Selected rows');
  element.setAttribute('aria-hidden', 'true');
  element.innerHTML =
    '<span class="rx-selection-count" aria-live="polite"></span>' +
    '<button type="button" class="btn btn-sm btn-text-secondary rx-selection-clear" tabindex="-1">Clear</button>' +
    '<button type="button" class="btn btn-sm btn-danger rx-selection-delete" tabindex="-1">' +
    '<i class="ri-delete-bin-7-line me-1" aria-hidden="true"></i><span class="rx-selection-delete-label">Delete</span></button>';
  document.body.appendChild(element);
  bar = element;
  return bar;
}

/** Centre the bar under the page content (not under the sidebar). */
function placeBar(element) {
  const page = document.querySelector('.layout-page') || document.body;
  const rect = page.getBoundingClientRect();
  element.style.left = `${Math.round(rect.left + rect.width / 2)}px`;
}

export function selectableDataTable($table, config, options = {}) {
  const settings = { noun: 'row', plural: 'rows', url: '', code: null, warning: 'This cannot be undone.', ...options };

  if (!settings.enabled || !settings.url) {
    return $table.DataTable(config);
  }

  // A <thead> written in Blade needs the extra header cell, or DataTables rejects the table.
  $table.find('thead tr').each(function () {
    $(this).prepend(`<th class="${SELECT_CLASS}"></th>`);
  });

  const dt = $table.DataTable(shiftConfig(config));
  $(dt.column(0).header()).html(
    '<input type="checkbox" class="form-check-input rx-select-all" aria-label="Select every row on this page">'
  );
  attach(dt, $table, settings);
  return dt;
}

function attach(dt, $table, settings) {
  const element = selectionBar();
  const selected = new Set();
  let lastTicked = null;
  let busy = false;

  const body = () => $(dt.table().body());
  const rowBoxes = () => body().find('input.rx-select-row');
  const header = () => $(dt.table().header()).find('input.rx-select-all');
  const noun = count => (count === 1 ? settings.noun : settings.plural);

  function paint() {
    const boxes = rowBoxes();
    boxes.each(function () {
      const on = selected.has(this.value);
      this.checked = on;
      $(this).closest('tr').toggleClass('rx-row-selected', on);
    });

    const ticked = boxes.filter(':checked').length;
    header().each(function () {
      this.checked = boxes.length > 0 && ticked === boxes.length;
      this.indeterminate = ticked > 0 && ticked < boxes.length;
      this.disabled = boxes.length === 0;
    });

    const count = selected.size;
    const visible = count > 0;
    element.querySelector('.rx-selection-count').textContent = `${count} ${noun(count)} selected`;
    element.classList.toggle('is-visible', visible);
    // Room under the table so the bar never hides the pager.
    document.body.classList.toggle('rx-has-selection', visible);
    element.setAttribute('aria-hidden', visible ? 'false' : 'true');
    element.querySelectorAll('button').forEach(button => {
      button.tabIndex = visible ? 0 : -1;
    });
    if (visible) placeBar(element);
  }

  function setSelected(id, on) {
    if (on) selected.add(String(id));
    else selected.delete(String(id));
  }

  function clear() {
    selected.clear();
    lastTicked = null;
    paint();
  }

  // A tick on one row (Shift + click ticks or clears everything between it and the previous tick).
  $table.on('click', 'input.rx-select-row', function (event) {
    const boxes = rowBoxes().toArray();
    const index = boxes.indexOf(this);
    if (event.shiftKey && lastTicked !== null && lastTicked !== index) {
      const [from, to] = [Math.min(index, lastTicked), Math.max(index, lastTicked)];
      boxes.slice(from, to + 1).forEach(box => setSelected(box.value, this.checked));
    } else {
      setSelected(this.value, this.checked);
    }
    lastTicked = index;
    paint();
  });

  // The box in the header: every row of this page.
  $(dt.table().header()).on('click', 'input.rx-select-all', function () {
    rowBoxes().each(function () {
      setSelected(this.value, !!$(dt.table().header()).find('input.rx-select-all').prop('checked'));
    });
    lastTicked = null;
    paint();
  });

  // A new page of rows: keep the ticks of rows that are still shown, drop the rest.
  dt.on('draw.dt', function () {
    const shown = new Set(rowBoxes().toArray().map(box => box.value));
    [...selected].forEach(id => {
      if (!shown.has(id)) selected.delete(id);
    });
    lastTicked = null;
    paint();

    // Deleted the last rows of the last page: step back instead of showing an empty page.
    const info = dt.page.info();
    if (info.recordsDisplay > 0 && dt.rows({ page: 'current' }).count() === 0 && info.page > 0) {
      dt.page('previous').draw('page');
    }
  });

  element.querySelector('.rx-selection-clear').addEventListener('click', clear);
  document.addEventListener('keydown', event => {
    const typing = /^(input|textarea|select)$/i.test((event.target && event.target.tagName) || '');
    if (event.key === 'Escape' && selected.size && !typing && !document.querySelector('.modal.show, .swal2-container')) {
      clear();
    }
  });
  window.addEventListener('resize', () => selected.size && placeBar(element));

  const deleteButton = element.querySelector('.rx-selection-delete');
  deleteButton.addEventListener('click', async () => {
    if (busy || !selected.size) return;
    const ids = [...selected];
    const count = ids.length;

    const confirmed = await confirmDelete(`${count} ${noun(count)}`, settings.warning);
    if (!confirmed) return;

    setBusy(true);
    try {
      const payload = { ids };
      if (settings.code) {
        payload.code = await codeFor(ids);
        if (payload.code === null) return;
      }

      const result = await $.ajax({
        type: 'POST',
        url: settings.url,
        data: payload,
        headers: { Accept: 'application/json' }
      });
      selected.clear();
      dt.draw(false);
      report(result, count);
    } catch (xhr) {
      notifyError('Not deleted', xhr);
    } finally {
      setBusy(false);
    }
  });

  /** One code mailed for exactly this selection. Resolves null when the person cancels. */
  async function codeFor(ids) {
    const sent = await $.ajax({
      type: 'POST',
      url: `${window.baseUrl}confirm-delete`,
      data: { type: settings.code, ids },
      headers: { Accept: 'application/json' }
    });
    return askDeletionCode(sent.email);
  }

  function report(result, asked) {
    const deleted = Number(result && result.deleted) || 0;
    const left = asked - deleted;
    if (left <= 0) {
      notifySuccess(`${deleted} ${noun(deleted)} deleted`);
      return;
    }
    Swal.fire({
      icon: deleted ? 'warning' : 'error',
      title: deleted ? `${deleted} of ${asked} deleted` : 'Nothing was deleted',
      text: `${left} ${noun(left)} could not be deleted: already removed, not yours to delete, or your own account.`,
      customClass: { confirmButton: 'btn btn-primary' },
      buttonsStyling: false
    });
  }

  function setBusy(on) {
    busy = on;
    deleteButton.disabled = on;
    element.querySelector('.rx-selection-delete-label').textContent = on ? 'Deleting…' : 'Delete';
  }

}

/**
 * `selectable($table, options).DataTable(config)` reads like the usual `$table.DataTable(config)`, so a page opts in
 * by changing only the start of its call.
 */
export function selectable($table, options) {
  return { DataTable: config => selectableDataTable($table, config, options) };
}
