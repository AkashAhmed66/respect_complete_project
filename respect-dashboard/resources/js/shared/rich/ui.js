/**
 * Small pieces of interface the editor uses: question dialogs, the table editor, pop-up menus, the emoji picker and
 * the saved texts ("templates"). Dialogs are SweetAlert2 (already on every page that has the editor).
 */

'use strict';

import { escapeHtml } from './convert';

/**
 * Swal.fire for the editor's dialogs. The editor lives in a side panel whose focus trap (Bootstrap) pulls focus back
 * into the panel whenever it moves to the dialog, which is outside it: the second text box could never be typed in.
 * While a dialog is open, focus moving inside the dialog is no longer reported to the trap.
 */
function fire(options) {
  const keep = event => {
    if (event.target && event.target.closest && event.target.closest('.swal2-container')) event.stopImmediatePropagation();
  };
  document.addEventListener('focusin', keep, true);
  return Swal.fire(options).finally(() => document.removeEventListener('focusin', keep, true));
}

const buttons = {
  confirmButton: 'btn btn-primary me-3',
  cancelButton: 'btn btn-label-secondary',
};

/**
 * A small form in a dialog. Resolves with { name: value } (a file field gives the File), or null when cancelled.
 * fields: [{ name, label, type?: 'text'|'url'|'file', placeholder?, value?, help?, accept?, required?, validate?(value) }]
 */
export async function ask({ title, text = '', fields, confirmText = 'OK' }) {
  const html =
    (text ? `<p class="rx-ask-text">${escapeHtml(text)}</p>` : '') +
    '<div class="rx-ask">' +
    fields
      .map(
        field => `<label class="rx-ask-field"><span>${escapeHtml(field.label)}${field.required ? ' <b class="text-danger">*</b>' : ''}</span>
          <input class="form-control" name="${field.name}" type="${field.type || 'text'}" ${field.accept ? `accept="${field.accept}"` : ''}
            ${field.placeholder ? `placeholder="${escapeHtml(field.placeholder)}"` : ''} ${field.value && field.type !== 'file' ? `value="${escapeHtml(field.value)}"` : ''}>
          ${field.help ? `<small>${escapeHtml(field.help)}</small>` : ''}</label>`
      )
      .join('') +
    '</div>';

  const result = await fire({
    title,
    html,
    showCancelButton: true,
    confirmButtonText: confirmText,
    cancelButtonText: 'Cancel',
    customClass: buttons,
    buttonsStyling: false,
    focusConfirm: false,
    didOpen: popup => popup.querySelector('input')?.focus(),
    preConfirm: () => {
      const popup = Swal.getPopup();
      const values = {};
      for (const field of fields) {
        const input = popup.querySelector(`[name="${field.name}"]`);
        const value = field.type === 'file' ? input.files[0] || null : input.value.trim();
        const problem = field.required && !value ? `${field.label} is required.` : field.validate ? field.validate(value) : '';
        if (problem) {
          Swal.showValidationMessage(problem);
          return false;
        }
        values[field.name] = value;
      }
      return values;
    },
  });
  return result.isConfirmed ? result.value : null;
}

export async function confirmAction({ title, text, confirmText = 'Yes' }) {
  const result = await fire({ title, text, icon: 'question', showCancelButton: true, confirmButtonText: confirmText, cancelButtonText: 'Cancel', customClass: buttons, buttonsStyling: false });
  return result.isConfirmed;
}

/** The table editor: a grid of text boxes with add/remove for rows and columns. Resolves { rows, header } or null. */
export async function editTable(initial, limits = { rows: 30, columns: 6 }) {
  const state = {
    rows: initial && initial.rows && initial.rows.length ? initial.rows.map(row => [...row]) : [['', ''], ['', '']],
    header: initial ? !!initial.header : true,
  };

  const root = document.createElement('div');
  root.className = 'rx-tableeditor';

  const draw = () => {
    const columns = state.rows[0].length;
    root.innerHTML =
      `<div class="rx-tableeditor-grid" style="--cols:${columns}">` +
      state.rows
        .map(
          (row, r) =>
            row
              .map(
                (cell, c) =>
                  `<input type="text" class="form-control form-control-sm ${state.header && r === 0 ? 'is-header' : ''}" data-r="${r}" data-c="${c}" value="${escapeHtml(cell)}" maxlength="300" aria-label="Row ${r + 1}, column ${c + 1}">`
              )
              .join('') + `<button type="button" class="rx-tableeditor-x" data-drop-row="${r}" title="Remove this row" aria-label="Remove row ${r + 1}"${state.rows.length <= 1 ? ' disabled' : ''}>×</button>`
        )
        .join('') +
      state.rows[0].map((cell, c) => `<button type="button" class="rx-tableeditor-x" data-drop-col="${c}" title="Remove this column" aria-label="Remove column ${c + 1}"${columns <= 1 ? ' disabled' : ''}>×</button>`).join('') +
      '</div>' +
      '<div class="rx-tableeditor-bar">' +
      `<button type="button" class="btn btn-sm btn-label-primary" data-add-row${state.rows.length >= limits.rows ? ' disabled' : ''}>+ Row</button>` +
      `<button type="button" class="btn btn-sm btn-label-primary" data-add-col${columns >= limits.columns ? ' disabled' : ''}>+ Column</button>` +
      `<label class="form-check ms-auto mb-0"><input type="checkbox" class="form-check-input" data-header ${state.header ? 'checked' : ''}><span class="form-check-label">First row is a heading</span></label>` +
      '</div>' +
      `<small class="rx-tableeditor-note">Up to ${limits.rows} rows and ${limits.columns} columns. Cells hold plain text.</small>`;
  };

  const read = () => root.querySelectorAll('input[data-r]').forEach(input => (state.rows[input.dataset.r][input.dataset.c] = input.value));

  root.addEventListener('click', event => {
    const target = event.target.closest('button');
    if (!target) return;
    read();
    if (target.hasAttribute('data-add-row')) state.rows.push(state.rows[0].map(() => ''));
    else if (target.hasAttribute('data-add-col')) state.rows.forEach(row => row.push(''));
    else if (target.hasAttribute('data-drop-row')) state.rows.splice(Number(target.dataset.dropRow), 1);
    else if (target.hasAttribute('data-drop-col')) state.rows.forEach(row => row.splice(Number(target.dataset.dropCol), 1));
    else return;
    draw();
  });
  root.addEventListener('change', event => {
    if (event.target.matches('[data-header]')) {
      read();
      state.header = event.target.checked;
      draw();
    }
  });

  draw();
  const result = await fire({
    title: initial ? 'Edit table' : 'Insert table',
    html: root,
    width: 640,
    showCancelButton: true,
    confirmButtonText: initial ? 'Save table' : 'Insert table',
    cancelButtonText: 'Cancel',
    customClass: buttons,
    buttonsStyling: false,
    focusConfirm: false,
    preConfirm: () => {
      read();
      const rows = state.rows.map(row => row.map(cell => cell.trim()));
      if (!rows.some(row => row.some(Boolean))) {
        Swal.showValidationMessage('Write something in at least one cell.');
        return false;
      }
      return { rows, header: state.header };
    },
  });
  return result.isConfirmed ? result.value : null;
}

/* ---------- Pop-up menus ---------- */

let openMenu = null;

export function closeMenus() {
  if (openMenu) {
    openMenu.remove();
    openMenu.anchor.setAttribute('aria-expanded', 'false');
    document.removeEventListener('mousedown', openMenu.outside, true);
    document.removeEventListener('keydown', openMenu.keys, true);
    openMenu = null;
  }
}

/** Opens a pop-up under `anchor` inside `host`. `build(menu)` fills it; returns the element. */
export function popover(host, anchor, className, build) {
  const wasOpen = openMenu && openMenu.anchor === anchor;
  closeMenus();
  if (wasOpen) return null;

  const menu = document.createElement('div');
  menu.className = `rx-popover ${className}`;
  menu.setAttribute('role', 'menu');
  build(menu);
  host.appendChild(menu);

  const hostBox = host.getBoundingClientRect();
  const box = anchor.getBoundingClientRect();
  menu.style.top = `${box.bottom - hostBox.top + 4}px`;
  menu.style.left = `${Math.max(4, Math.min(box.left - hostBox.left, hostBox.width - menu.offsetWidth - 4))}px`;
  anchor.setAttribute('aria-expanded', 'true');

  const outside = event => {
    if (!menu.contains(event.target) && !anchor.contains(event.target)) closeMenus();
  };
  const keys = event => {
    if (event.key === 'Escape') {
      event.stopPropagation();
      closeMenus();
      anchor.focus();
    }
  };
  document.addEventListener('mousedown', outside, true);
  document.addEventListener('keydown', keys, true);
  openMenu = Object.assign(menu, { anchor, outside, keys });
  menu.querySelector('button')?.focus();
  return menu;
}

/** A list of actions: [{ icon, label, run } | { heading } | { separator: true }]. */
export function menuItems(menu, items) {
  items.forEach(item => {
    if (item.separator) {
      menu.insertAdjacentHTML('beforeend', '<div class="rx-popover-sep" role="separator"></div>');
    } else if (item.heading) {
      menu.insertAdjacentHTML('beforeend', `<div class="rx-popover-heading">${escapeHtml(item.heading)}</div>`);
    } else {
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'rx-popover-item';
      button.setAttribute('role', 'menuitem');
      button.innerHTML = `${item.icon ? `<i class="${item.icon}" aria-hidden="true"></i>` : '<i aria-hidden="true"></i>'}<span>${escapeHtml(item.label)}</span>${item.note ? `<small>${escapeHtml(item.note)}</small>` : ''}`;
      button.addEventListener('click', () => {
        closeMenus();
        item.run();
      });
      menu.appendChild(button);
    }
  });
}

/* ---------- Emoji ---------- */

const EMOJI = {
  Faces: '😀 😃 😄 😁 😆 😅 😂 🤣 🙂 😉 😊 😇 🥰 😍 😘 😋 😎 🤓 🤗 🤔 😐 😴 😷 🤒 🤕 😢 😭 😡 😱 🥳 😬 🙏',
  'Hands and people': '👍 👎 👏 🙌 🤝 💪 ✌️ 👌 🤞 👋 ✋ ☝️ 👉 👈 👷 👩‍🏭 👨‍🏭 🧑‍🔧 🧑‍⚕️ 👪 🚶 🏃',
  'Work and safety': '⚠️ 🚧 🚨 ⛑️ 🧤 🥽 🦺 🔥 🧯 ⛔ 🚫 ✅ ❌ ❗ ❓ 📢 📣 🔔 📌 📍 📋 📝 🗓️ 📅 ⏰ ⌛ 🕐 🏭 🔧 🛠️ ⚙️ 📦 🚚 🚑 🏥 💊 💉 🩺',
  'Money and time': '💰 💵 💳 🏦 📈 📉 🧾 🎁 🎉 🎊 🏆 🥇 ⭐ 🌟 ✨ 🎯 📚 🎓 💡 🔒 🔑 📞 📱 ✉️ 📧',
  Nature: '☀️ 🌤️ ⛅ 🌧️ ⛈️ ❄️ 🌈 🌊 🌱 🌳 🌸 🍎 🍌 🥗 🍚 🍞 ☕ 🥤 💧 🏠 🚌 🚗 🚲 ✈️',
  Symbols: '❤️ 🧡 💛 💚 💙 💜 🖤 ➕ ➖ ➡️ ⬅️ ⬆️ ⬇️ ☑️ ✔️ ✖️ © ® ™ № ° € £ ¥ ₹ ৳',
};

export function emojiMenu(menu, onPick) {
  menu.classList.add('rx-emoji');
  Object.entries(EMOJI).forEach(([group, list]) => {
    menu.insertAdjacentHTML('beforeend', `<div class="rx-popover-heading">${group}</div>`);
    const grid = document.createElement('div');
    grid.className = 'rx-emoji-grid';
    list.split(' ').forEach(emoji => {
      const button = document.createElement('button');
      button.type = 'button';
      button.textContent = emoji;
      button.setAttribute('aria-label', emoji);
      button.addEventListener('click', () => onPick(emoji));
      grid.appendChild(button);
    });
    menu.appendChild(grid);
  });
}

/* ---------- Templates: starting texts, and the ones people save ---------- */

const callout = (kind, text) => `<div data-callout="${kind}">${text}</div>`;

export const BUILT_IN_TEMPLATES = {
  notice: [
    {
      name: 'Holiday announcement',
      html: '<h2>Holiday notice</h2><p>The factory will be closed on <strong>[date]</strong> for <strong>[occasion]</strong>. Normal work resumes on <strong>[date]</strong>.</p>' + callout('info', 'Please plan your shifts and travel in advance.'),
    },
    {
      name: 'Safety reminder',
      html: '<h2>Safety reminder</h2>' + callout('warning', 'Safety comes first. Please read this carefully.') + '<ul data-check="1"><li>Wear your protective equipment at all times</li><li>Keep walkways and exits clear</li><li>Report any danger to your supervisor at once</li></ul>',
    },
    {
      name: 'Meeting invitation',
      html: '<h2>Meeting invitation</h2><p>All workers of <strong>[department]</strong> are invited to a meeting.</p><table><tr><td>When</td><td>[date and time]</td></tr><tr><td>Where</td><td>[place]</td></tr><tr><td>About</td><td>[topic]</td></tr></table>',
    },
    {
      name: 'Policy update',
      html: '<h2>Policy update</h2><p>From <strong>[date]</strong> the following changes apply:</p><ol><li>[First change]</li><li>[Second change]</li></ol><p>Please speak to your supervisor if you have questions.</p>',
    },
  ],
  tip: [
    { name: 'Health tip', html: '<h2>Stay healthy</h2><p>[Short advice in simple words.]</p><ul><li>[Step one]</li><li>[Step two]</li></ul>' + callout('tip', '[One thing to remember.]') },
    { name: 'Money tip', html: '<h2>Save a little every month</h2><p>[Why it helps.]</p><ol><li>[Step one]</li><li>[Step two]</li></ol>' },
  ],
  training: [
    {
      name: 'Training session',
      html: '<h2>Training session</h2><p>[What workers will learn.]</p><table><tr><td>Date</td><td>[date]</td></tr><tr><td>Time</td><td>[time]</td></tr><tr><td>Place</td><td>[place]</td></tr></table><h3>Please bring</h3><ul data-check="1"><li>[Item]</li></ul>',
    },
  ],
  grievance: [
    {
      name: 'Incident details',
      html: '<p><strong>What happened:</strong> </p><p><strong>When:</strong> </p><p><strong>Where:</strong> </p><p><strong>Who was involved:</strong> </p><p><strong>Witnesses:</strong> </p>',
    },
  ],
};

const STORE = 'rx.rich.templates';

export function savedTemplates(kind) {
  try {
    const all = JSON.parse(localStorage.getItem(STORE) || '[]');
    return Array.isArray(all) ? all.filter(item => item && item.kind === kind) : [];
  } catch {
    return [];
  }
}

export function saveTemplate(kind, name, html) {
  try {
    const all = JSON.parse(localStorage.getItem(STORE) || '[]');
    const next = [{ id: Date.now().toString(36), kind, name, html }, ...(Array.isArray(all) ? all : [])].slice(0, 40);
    localStorage.setItem(STORE, JSON.stringify(next));
    return true;
  } catch {
    return false;
  }
}

export function deleteTemplate(id) {
  try {
    const all = JSON.parse(localStorage.getItem(STORE) || '[]');
    localStorage.setItem(STORE, JSON.stringify(all.filter(item => item.id !== id)));
  } catch {
    /* nothing to delete */
  }
}
