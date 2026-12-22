/**
 * "Send a grievance" (super admin): choose a factory and department, tick the workers, write it. One request opens a
 * grievance with each chosen worker (POST ticket-list/send).
 */

'use strict';

import { initRichEditor, richEditorOf } from './shared/rich-text-editor';
import { escapeHtml, errorMessage, notifySuccess, notifyError } from './shared/dashboard';

export function initGrievanceSend({ onSent }) {
  const form = document.getElementById('sendGrievanceForm');
  if (!form) return null;

  const panel = document.getElementById('offcanvasSend');
  const factories = JSON.parse(form.dataset.factories || '[]');
  const current = form.dataset.current ? Number(form.dataset.current) : null;
  const factorySelect = form.querySelector('#send-factory');
  const departmentSelect = form.querySelector('#send-department');
  const search = form.querySelector('#send-search');
  const list = form.querySelector('#send-list');
  const count = form.querySelector('[data-send-count]');
  const shownButton = form.querySelector('#send-select-shown');
  const clearButton = form.querySelector('#send-clear');
  const submit = form.querySelector('#send-submit');
  const workersError = form.querySelector('#send-workers-error');
  const formError = form.querySelector('#send-error');
  const details = initRichEditor(form.querySelector('#send-details'), { placeholder: 'What the worker needs to know or do.', maxText: 4000, minHeight: 140, kind: 'grievance' });

  const chosen = new Map(); // id -> name
  let shown = [];
  let total = 0;
  let limit = 200;
  let timer = null;
  let request = 0;

  const factoryId = () => (current || Number(factorySelect.value) || null);

  function say(element, message) {
    element.hidden = !message;
    element.textContent = message || '';
  }

  function summary() {
    const picked = chosen.size;
    count.textContent = factoryId()
      ? `${picked} chosen · ${total.toLocaleString()} ${total === 1 ? 'worker' : 'workers'} match${total > limit ? ` (showing the first ${limit}; search to narrow down)` : ''}`
      : 'Choose a factory first.';
    submit.innerHTML = `<i class="ri-send-plane-line me-1"></i>${picked ? `Send to ${picked} ${picked === 1 ? 'worker' : 'workers'}` : 'Send grievance'}`;
  }

  function draw() {
    if (!factoryId()) {
      list.innerHTML = '';
    } else if (!shown.length) {
      list.innerHTML = '<div class="send-empty">No worker matches.</div>';
    } else {
      list.innerHTML = shown
        .map(
          worker => `<label class="send-row"><input type="checkbox" class="form-check-input" value="${worker.id}" ${chosen.has(worker.id) ? 'checked' : ''}>
            <span class="send-name">${escapeHtml(worker.name)}</span>
            <span class="send-meta">${escapeHtml([worker.company_id, worker.department].filter(Boolean).join(' · '))}</span></label>`
        )
        .join('');
    }
    const enabled = Boolean(factoryId());
    [search, shownButton, clearButton].forEach(element => (element.disabled = !enabled));
    summary();
  }

  async function load() {
    if (!factoryId()) {
      shown = [];
      total = 0;
      draw();
      return;
    }
    const mine = ++request;
    const params = new URLSearchParams({ factory_id: factoryId() });
    if (departmentSelect.value) params.set('department', departmentSelect.value);
    if (search.value.trim()) params.set('q', search.value.trim());
    try {
      const response = await fetch(`${baseUrl}grievance-recipients?${params}`, { headers: { Accept: 'application/json' } });
      const json = await response.json();
      if (mine !== request) return;
      shown = json.workers || [];
      total = json.total || 0;
      limit = json.limit || 200;
    } catch {
      if (mine !== request) return;
      shown = [];
      total = 0;
    }
    draw();
  }

  function fillDepartments() {
    const factory = factories.find(item => item.id === factoryId());
    departmentSelect.innerHTML = '<option value="">All departments</option>' + (factory ? factory.departments.map(name => `<option value="${escapeHtml(name)}">${escapeHtml(name)}</option>`).join('') : '');
    departmentSelect.disabled = !factory;
  }

  factorySelect.addEventListener('change', () => {
    chosen.clear();
    search.value = '';
    fillDepartments();
    load();
  });
  departmentSelect.addEventListener('change', load);
  search.addEventListener('input', () => {
    clearTimeout(timer);
    timer = setTimeout(load, 300);
  });
  list.addEventListener('change', event => {
    const box = event.target;
    const worker = shown.find(item => String(item.id) === box.value);
    if (!worker) return;
    box.checked ? chosen.set(worker.id, worker.name) : chosen.delete(worker.id);
    say(workersError, '');
    summary();
  });
  shownButton.addEventListener('click', () => {
    shown.forEach(worker => chosen.set(worker.id, worker.name));
    say(workersError, '');
    draw();
  });
  clearButton.addEventListener('click', () => {
    chosen.clear();
    draw();
  });

  function reset() {
    form.reset();
    chosen.clear();
    shown = [];
    total = 0;
    details?.clear();
    say(workersError, '');
    say(formError, '');
    fillDepartments();
    load();
  }

  form.addEventListener('submit', async event => {
    event.preventDefault();
    say(formError, '');
    if (!chosen.size) return say(workersError, 'Choose at least one worker.');
    if (!form.querySelector('#send-topic').value) return say(formError, 'Choose a topic.');
    if (!form.querySelector('#send-title').value.trim()) return say(formError, 'Write a title.');
    if (details.isEmpty()) return say(formError, 'Write the details.');

    const data = new FormData();
    data.append('factory_id', factoryId());
    chosen.forEach((name, id) => data.append('user_ids[]', id));
    data.append('topic', form.querySelector('#send-topic').value);
    data.append('title', form.querySelector('#send-title').value.trim());
    data.append('details', details.html());
    const file = form.querySelector('#send-image').files[0];
    if (file) data.append('image', file);

    submit.disabled = true;
    try {
      const response = await fetch(`${baseUrl}ticket-list/send`, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, Accept: 'application/json' },
        body: data,
      });
      const json = await response.json().catch(() => ({}));
      if (!response.ok) {
        return say(formError, errorMessage({ status: response.status, responseJSON: json }, 'The grievance could not be sent.'));
      }
      bootstrap.Offcanvas.getOrCreateInstance(panel).hide();
      notifySuccess('Grievance sent', `It was opened with ${json.created} ${json.created === 1 ? 'worker' : 'workers'}. They will see it in their app.`);
      reset();
      if (onSent) onSent();
    } catch (error) {
      notifyError('Not sent', 'The grievance could not be sent. Check your connection and try again.');
    } finally {
      submit.disabled = false;
    }
  });

  panel.addEventListener('shown.bs.offcanvas', () => {
    if (!shown.length) load();
  });

  fillDepartments();

  return {
    open() {
      bootstrap.Offcanvas.getOrCreateInstance(panel).show();
    },
  };
}
