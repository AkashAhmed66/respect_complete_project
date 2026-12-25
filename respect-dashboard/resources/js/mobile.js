/**
 * Phones and tablets: what the dashboard changes on small screens (the look is in resources/css/mobile.css).
 *
 * Loaded on every page after the theme script and before the page's own script, so it can prepare the tables
 * before the page creates them.
 *
 *  - Lists (DataTables) never hide columns. DataTables' Responsive extension used to hide every column that did
 *    not fit, which on a phone or tablet left rows of bare checkboxes. Below 992px each row is shown as a card
 *    instead ("Title: Fire drill", "Date: 3 Dec" ...); wider screens get the whole table, which scrolls sideways
 *    when it is too wide, with the actions column pinned to the right so edit and delete stay in reach.
 *  - A list's filters fold behind a "Filters" button on phones, with a count of the filters in use.
 */

'use strict';

const CARDS = window.matchMedia('(max-width: 991.98px)');
const PHONE = window.matchMedia('(max-width: 767.98px)');

const SERIAL = /^(sl|s\/l|#|no\.?|serial|id)$/i;
const ACTIONS = /^(actions?|open)$/i;

/**
 * Each cell gets its column's heading, which the card layout shows in front of the value. The first real column
 * becomes the card's title, the serial-number column is left out, and the actions go to the card's foot.
 */
function labelCells(table) {
  const heads = Array.from(table.querySelectorAll('thead th'));
  const headings = heads.map(th => th.textContent.replace(/\s+/g, ' ').trim());
  const isActions = index =>
    heads[index] && (heads[index].hasAttribute('data-rx-actions') || ACTIONS.test(headings[index]));
  const isSerial = index => SERIAL.test(headings[index] || '');
  const primary = headings.findIndex((heading, index) => heading !== '' && !isSerial(index) && !isActions(index));
  heads.forEach((th, index) => th.classList.toggle('rx-cell-actions', Boolean(isActions(index))));

  // Row menus are placed against the screen, so the list's sideways scrolling cannot cut them off.
  table
    .querySelectorAll('tbody [data-bs-toggle="dropdown"]:not([data-bs-popper-config])')
    .forEach(toggle => toggle.setAttribute('data-bs-popper-config', '{"strategy":"fixed"}'));

  table.querySelectorAll('tbody tr').forEach(row => {
    Array.from(row.children).forEach((cell, index) => {
      if (cell.classList.contains('dataTables_empty')) {
        cell.setAttribute('data-label', '');
        return;
      }
      cell.setAttribute('data-label', headings[index] || '');
      cell.classList.toggle('rx-cell-serial', isSerial(index));
      cell.classList.toggle('rx-cell-actions', Boolean(isActions(index)));
      cell.classList.toggle('rx-cell-primary', index === primary);
    });
  });
}

function prepareTables() {
  if (!window.jQuery) return;
  const $ = window.jQuery;

  // Bound on each table (not the document) so it runs before Responsive's own document-wide handler.
  document.querySelectorAll('table').forEach(table => {
    $(table).on('preInit.dt', (event, settings) => {
      if (event.namespace !== 'dt' || !settings || settings.nTable !== table) return;
      settings.oInit.responsive = false;
      table.classList.remove('dt-responsive', 'responsive');
      table.classList.add('rx-cards');
    });
  });

  $(document).on('draw.dt', (event, settings) => {
    if (settings && settings.nTable && settings.nTable.classList.contains('rx-cards')) labelCells(settings.nTable);
  });
}

/** Plain tables marked data-rx-cards (not DataTables) get the same labels once. */
function prepareStaticTables() {
  document.querySelectorAll('table[data-rx-cards]').forEach(table => {
    table.classList.add('rx-cards');
    labelCells(table);
  });
}

/** "Search Filter" headers with a filter form: on phones the form folds behind a Filters button. */
function foldFilters() {
  document.querySelectorAll('.card-header').forEach(header => {
    const title = header.querySelector(':scope > .card-title');
    const form = header.querySelector(':scope > form.rx-filter-bar');
    if (!title) return;
    if (!form) {
      // A "Search Filter" heading with no filters under it only takes room on a small screen.
      if (/search filter/i.test(title.textContent)) header.classList.add('rx-filter-empty');
      return;
    }

    header.classList.add('rx-filter-header');
    if (!form.id) form.id = 'rx-filters-' + Math.random().toString(36).slice(2, 8);

    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'rx-filter-toggle';
    button.setAttribute('aria-expanded', 'false');
    button.setAttribute('aria-controls', form.id);
    button.innerHTML =
      '<span class="rx-filter-toggle-label"><i class="ri-filter-3-line" aria-hidden="true"></i>Filters' +
      '<span class="badge rounded-pill bg-primary rx-filter-count" hidden></span></span>' +
      '<i class="ri-arrow-down-s-line rx-filter-chevron" aria-hidden="true"></i>';
    title.after(button);

    button.addEventListener('click', () => {
      const open = !header.classList.contains('is-open');
      header.classList.toggle('is-open', open);
      button.setAttribute('aria-expanded', open ? 'true' : 'false');
    });

    const count = button.querySelector('.rx-filter-count');
    const update = () => {
      const used = Array.from(form.elements).filter(
        field =>
          field.name &&
          field.type !== 'hidden' &&
          field.type !== 'button' &&
          field.type !== 'submit' &&
          field.type !== 'reset' &&
          String(field.value || '').trim() !== ''
      ).length;
      count.textContent = used;
      count.hidden = used === 0;
    };
    form.addEventListener('input', update);
    form.addEventListener('change', update);
    form.addEventListener('reset', () => setTimeout(update));
    update();
  });
}

/**
 * A row's actions cell is a stacking context of its own (it is pinned to the edge of a wide list), so a menu opened
 * in it cannot rise above the cells of the rows below. While the menu is open the cell is lifted above them
 * (rx-menu-open, see mobile.css); it drops back when the menu closes.
 */
function liftOpenMenus() {
  const cell = event => event.target.closest && event.target.closest('td, th');
  document.addEventListener('show.bs.dropdown', event => cell(event)?.classList.add('rx-menu-open'));
  document.addEventListener('hidden.bs.dropdown', event => cell(event)?.classList.remove('rx-menu-open'));
}
liftOpenMenus();

prepareTables();

const ready = () => {
  prepareStaticTables();
  foldFilters();
};
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', ready);
else ready();

// Charts and tables that measured themselves on one side of a breakpoint redraw when the screen is turned.
[CARDS, PHONE].forEach(query => query.addEventListener('change', () => window.dispatchEvent(new Event('resize'))));
