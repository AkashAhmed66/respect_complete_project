/**
 * "Who receives it" for a super admin in the platform view: everyone, or chosen factories each with some (or all) of its
 * departments. It keeps two hidden fields current:
 *   #audience     JSON for the server: {"mode":"all"} or {"mode":"targets","targets":[{"factory_id":3,"departments":[...]}]}
 *                 (no departments = every department of that factory)
 *   #departments  a short summary while the choice is valid, empty otherwise, so the page's existing "required" check
 *                 keeps working unchanged
 */

'use strict';

const escapeHtml = value => String(value).replace(/[&<>"']/g, ch => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[ch]);

/**
 * @param {HTMLElement} root  the [data-ce-audience] element; its data-picker holds [{ id, name, departments: [] }]
 */
export function initAudiencePicker(root) {
  if (!root) return null;
  const factories = JSON.parse(root.dataset.picker || '[]');
  const byId = new Map(factories.map(factory => [factory.id, factory]));

  // factory id -> { all: boolean, picked: Set<string> }
  let chosen = new Map();
  let mode = 'targets';
  let query = '';
  const open = new Set();

  const hidden = root.querySelector('#audience');
  const summaryField = root.querySelector('#departments');
  const summary = root.querySelector('[data-ap-summary]');
  const list = root.querySelector('[data-ap-list]');
  const targetsBox = root.querySelector('[data-ap-targets]');
  const search = root.querySelector('[data-ap-search]');
  const allSwitch = root.querySelector('[data-ap-all-factories]');
  const emit = element => element && element.dispatchEvent(new Event('input', { bubbles: true }));

  const departmentsOf = id => (byId.get(id) ? byId.get(id).departments : []);

  function countText() {
    if (mode === 'all') return 'Everyone in every factory will receive it.';
    if (chosen.size === 0) return 'No factory chosen yet.';
    let departments = 0;
    chosen.forEach((entry, id) => (departments += entry.all ? departmentsOf(id).length : entry.picked.size));
    const factoriesText = `${chosen.size} ${chosen.size === 1 ? 'factory' : 'factories'}`;
    return departments ? `${factoriesText} · ${departments} ${departments === 1 ? 'department' : 'departments'}` : factoriesText;
  }

  /** The audience in the server's format. */
  function value() {
    if (mode === 'all') return { mode: 'all' };
    return {
      mode: 'targets',
      targets: [...chosen.entries()].map(([id, entry]) => ({ factory_id: id, departments: entry.all ? [] : [...entry.picked] })),
    };
  }

  function publish() {
    const valid = mode === 'all' || chosen.size > 0;
    hidden.value = JSON.stringify(value());
    summaryField.value = valid ? countText() : '';
    summary.textContent = countText();
    emit(summaryField);
  }

  function row(factory) {
    const entry = chosen.get(factory.id);
    const picked = Boolean(entry);
    const total = factory.departments.length;
    const state = !picked ? '' : entry.all ? (total ? 'All departments' : 'Every worker') : `${entry.picked.size} of ${total}`;
    const isOpen = open.has(factory.id) && total > 0;

    const chips = factory.departments
      .map(name => {
        const on = picked && (entry.all || entry.picked.has(name));
        return `<button type="button" class="ap-chip${on ? ' is-on' : ''}" data-ap-dept="${escapeHtml(name)}" aria-pressed="${on}"><i class="ri-check-line" aria-hidden="true"></i>${escapeHtml(name)}</button>`;
      })
      .join('');

    return `
      <div class="ap-factory${picked ? ' is-picked' : ''}" data-ap-factory="${factory.id}">
        <div class="ap-head">
          <label class="ap-pick">
            <input type="checkbox" class="form-check-input" data-ap-toggle ${picked ? 'checked' : ''}>
            <span class="ap-name">${escapeHtml(factory.name)}</span>
          </label>
          <span class="ap-state">${escapeHtml(state)}</span>
          ${total ? `<button type="button" class="ap-expand" data-ap-expand aria-expanded="${isOpen}" aria-label="Departments of ${escapeHtml(factory.name)}"><i class="ri-arrow-down-s-line" aria-hidden="true"></i></button>` : '<span class="ap-nodept">no departments</span>'}
        </div>
        ${
          isOpen
            ? `<div class="ap-body">
                <div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" role="switch" data-ap-whole ${picked && entry.all ? 'checked' : ''}><label class="form-check-label">All departments of this factory</label></div>
                <div class="ap-chips">${chips}</div>
              </div>`
            : ''
        }
      </div>`;
  }

  function render() {
    root.querySelectorAll('[name="ap-mode"]').forEach(radio => (radio.checked = radio.value === mode));
    targetsBox.hidden = mode !== 'targets';
    if (allSwitch) {
      allSwitch.checked = factories.length > 0 && chosen.size === factories.length && [...chosen.values()].every(entry => entry.all);
    }
    const term = query.trim().toLowerCase();
    const shown = factories.filter(factory => !term || factory.name.toLowerCase().includes(term));
    list.innerHTML = shown.length ? shown.map(row).join('') : '<div class="ce-empty"><i class="ri-building-line"></i><div><div class="fw-medium">No factory matches</div></div></div>';
    publish();
  }

  root.addEventListener('change', event => {
    const target = event.target;
    if (target.name === 'ap-mode') {
      mode = target.value;
      render();
      return;
    }
    if (target === allSwitch) {
      chosen = target.checked ? new Map(factories.map(factory => [factory.id, { all: true, picked: new Set() }])) : new Map();
      render();
      return;
    }
    const factoryEl = target.closest('[data-ap-factory]');
    if (!factoryEl) return;
    const id = Number(factoryEl.dataset.apFactory);
    if (target.matches('[data-ap-toggle]')) {
      if (target.checked) chosen.set(id, { all: true, picked: new Set() });
      else chosen.delete(id);
      render();
    } else if (target.matches('[data-ap-whole]')) {
      const entry = chosen.get(id) || { all: true, picked: new Set() };
      if (target.checked) {
        entry.all = true;
        entry.picked = new Set();
      } else {
        entry.all = false;
        entry.picked = new Set(departmentsOf(id));
      }
      chosen.set(id, entry);
      render();
    }
  });

  root.addEventListener('click', event => {
    const expand = event.target.closest('[data-ap-expand]');
    const chip = event.target.closest('[data-ap-dept]');
    const factoryEl = event.target.closest('[data-ap-factory]');
    if (!factoryEl) return;
    const id = Number(factoryEl.dataset.apFactory);

    if (expand) {
      open.has(id) ? open.delete(id) : open.add(id);
      render();
    } else if (chip) {
      const name = chip.dataset.apDept;
      let entry = chosen.get(id);
      if (!entry) entry = { all: false, picked: new Set() };
      // From "all", a click removes just that department; otherwise it toggles it.
      if (entry.all) {
        entry = { all: false, picked: new Set(departmentsOf(id).filter(other => other !== name)) };
      } else if (entry.picked.has(name)) {
        entry.picked.delete(name);
      } else {
        entry.picked.add(name);
      }
      // Every department picked is the same as "all"; none left means the factory is no longer chosen.
      if (entry.picked.size === departmentsOf(id).length && !entry.all) entry = { all: true, picked: new Set() };
      if (!entry.all && entry.picked.size === 0) chosen.delete(id);
      else chosen.set(id, entry);
      render();
    }
  });

  if (search) {
    search.addEventListener('input', () => {
      query = search.value;
      render();
    });
  }

  render();

  return {
    value,
    isValid: () => mode === 'all' || chosen.size > 0,
    /** A new item: nothing chosen yet. */
    reset() {
      chosen = new Map();
      mode = 'targets';
      query = '';
      if (search) search.value = '';
      open.clear();
      render();
    },
    /** An existing item: its saved audience ({ mode, targets }). */
    set(audience) {
      chosen = new Map();
      open.clear();
      mode = audience && audience.mode === 'all' ? 'all' : 'targets';
      ((audience && audience.targets) || []).forEach(target => {
        if (!byId.has(target.factory_id)) return;
        const names = (target.departments || []).filter(name => departmentsOf(target.factory_id).includes(name));
        chosen.set(target.factory_id, names.length ? { all: false, picked: new Set(names) } : { all: true, picked: new Set() });
      });
      render();
    },
  };
}
