/**
 * System health page (App\Http\Controllers\Tools\SystemHealthController).
 *
 * The first figures come embedded in the page (window.systemHealth), so nothing waits for a request. After that:
 *  - every 15 seconds the live state (usage, service checks, counts) is fetched, while "Live updates" is on and the
 *    tab is visible;
 *  - every minute the last hour is fetched again for the small trend lines under each figure;
 *  - the usage charts follow the chosen range (1h, 24h, 7d, 30d);
 *  - the errors list and the failed jobs reload when their counts change, or when you act on them.
 */

'use strict';

import { escapeHtml as esc, confirmDelete } from './shared/dashboard';

const boot = window.systemHealth;
if (boot && typeof ApexCharts !== 'undefined') {
  start(boot);
}

function start(data) {
  const LIVE_EVERY = 15000;
  const SPARK_EVERY = 60000;
  const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

  const dark = typeof isDarkStyle !== 'undefined' && isDarkStyle;
  const theme = dark ? config.colors_dark : config.colors;
  const color = {
    primary: config.colors.primary,
    success: config.colors.success,
    warning: config.colors.warning,
    danger: config.colors.danger,
    info: config.colors.info,
    secondary: config.colors.secondary,
    heading: theme.headingColor,
    muted: theme.textMuted,
    border: theme.borderColor
  };
  const TONE = { ok: 'success', warn: 'warning', fail: 'danger', off: 'secondary' };
  const LABEL = { ok: 'Working', warn: 'Needs a look', fail: 'Failing', off: 'Not set up' };

  // Set per role: system.manage allows resolving errors and retrying or deleting failed jobs (the server checks too).
  const canManage = Boolean(data.canManage);
  const jobColumns = canManage ? 5 : 4;
  let live = data.live;
  let checkedAt = Date.now();
  let liveTimer = null;
  let sparkTimer = null;
  let refreshing = false;
  let range = '24h';
  let lastErrorCount = live.errors.open;
  let lastJobCount = live.failed_jobs;
  const sparks = {};
  let usageChart = null;
  let activityChart = null;

  // ---------------------------------------------------------------- helpers

  async function request(url, options = {}) {
    const response = await fetch(url, {
      credentials: 'same-origin',
      ...options,
      headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': csrf,
        ...(options.headers || {})
      }
    });
    if (!response.ok) {
      const messages = {
        401: 'You have been signed out. Reload the page and sign in.',
        403: 'You no longer have access to this page.',
        404: 'This entry no longer exists.',
        419: 'Your session has expired. Reload the page.'
      };
      throw new Error(messages[response.status] || 'The server answered ' + response.status + '.');
    }
    return response.json();
  }

  const post = (url, method = 'POST') => request(url, { method });

  function query(url, params) {
    const search = new URLSearchParams();
    Object.entries(params).forEach(([key, value]) => {
      if (value !== '' && value !== null && value !== undefined) search.set(key, value);
    });
    return url + (url.includes('?') ? '&' : '?') + search.toString();
  }

  function ago(iso) {
    if (!iso) return '—';
    const seconds = Math.max(0, Math.round((Date.now() - new Date(iso).getTime()) / 1000));
    if (seconds < 10) return 'just now';
    if (seconds < 60) return seconds + ' s ago';
    if (seconds < 3600) return Math.floor(seconds / 60) + ' min ago';
    if (seconds < 86400) return Math.floor(seconds / 3600) + ' h ago';
    const days = Math.floor(seconds / 86400);
    return days + (days === 1 ? ' day ago' : ' days ago');
  }

  const fullDate = iso =>
    iso
      ? new Date(iso).toLocaleString(undefined, {
          day: 'numeric',
          month: 'short',
          year: 'numeric',
          hour: '2-digit',
          minute: '2-digit'
        })
      : '';

  const time = iso => `<time datetime="${esc(iso || '')}" title="${esc(fullDate(iso))}">${esc(ago(iso))}</time>`;

  const pill = status =>
    `<span class="badge rounded-pill bg-label-${TONE[status] || 'secondary'}">${LABEL[status] || esc(status)}</span>`;

  function toast(icon, title) {
    if (typeof Swal === 'undefined') return;
    Swal.fire({
      toast: true,
      position: 'top-end',
      icon,
      title,
      timer: 2600,
      showConfirmButton: false,
      timerProgressBar: true
    });
  }

  function fail(title, error) {
    if (typeof Swal === 'undefined') return;
    Swal.fire({
      icon: 'error',
      title,
      text: error && error.message ? error.message : 'Try again in a moment.',
      customClass: { confirmButton: 'btn btn-primary' },
      buttonsStyling: false
    });
  }

  function ask(title, text, confirm) {
    return Swal.fire({
      title,
      text,
      icon: 'question',
      showCancelButton: true,
      confirmButtonText: confirm,
      cancelButtonText: 'Cancel',
      customClass: { confirmButton: 'btn btn-primary me-3', cancelButton: 'btn btn-label-secondary' },
      buttonsStyling: false
    }).then(result => Boolean(result.isConfirmed));
  }

  /** A table cell that also carries its column name, for the card layout on phones (resources/css/mobile.css). */
  const cell = (label, html, className = '') =>
    `<td data-label="${esc(label)}"${className ? ` class="${className}"` : ''}>${html}</td>`;

  function emptyRow(table, colspan, icon, title, text) {
    table.querySelector('tbody').innerHTML =
      `<tr class="rx-sh-empty-row"><td colspan="${colspan}" data-label=""><div class="rx-sh-empty">` +
      `<i class="${icon}" aria-hidden="true"></i><div class="fw-medium text-heading">${esc(title)}</div>` +
      `<div class="small text-body-secondary">${esc(text)}</div></div></td></tr>`;
  }

  // ---------------------------------------------------------------- status banner and figures

  function renderBanner() {
    const banner = document.getElementById('shBanner');
    banner.dataset.status = live.status;
    document.getElementById('shHeadline').textContent = live.headline;

    const problems = document.getElementById('shProblems');
    const tested = live.checks.filter(check => check.status !== 'off').length;
    if (live.problems.length === 0) {
      problems.textContent = `${tested} services tested and the server's usage is within normal limits.`;
    } else {
      problems.innerHTML =
        '<ul class="rx-sh-problems">' +
        live.problems
          .map(
            problem =>
              `<li data-status="${esc(problem.status)}"><i class="${problem.status === 'fail' ? 'ri-close-circle-fill' : 'ri-error-warning-fill'}" aria-hidden="true"></i><span>${esc(problem.text)}</span></li>`
          )
          .join('') +
        '</ul>';
    }

    const count = status => live.checks.filter(check => check.status === status).length;
    const tally = [
      ['ok', count('ok'), 'working'],
      ['warn', count('warn'), 'to look at'],
      ['fail', count('fail'), 'failing']
    ];
    document.getElementById('shTally').innerHTML = tally
      .map(
        ([status, number, label]) =>
          `<div class="rx-sh-tally-item" data-status="${status}"><span class="rx-sh-tally-number">${number}</span><span class="small">${label}</span></div>`
      )
      .join('');
  }

  function renderMeters() {
    const r = live.resources;
    const text = {
      cpu: r.cpu.value === null ? '—' : r.cpu.value + '%',
      memory: r.memory.value === null ? '—' : r.memory.value + '%',
      disk: r.disk.value === null ? '—' : r.disk.value + '%',
      load: r.load.value === null ? '—' : Number(r.load.value).toFixed(2),
      uptime: r.uptime.text
    };
    Object.keys(text).forEach(key => {
      const meter = document.getElementById('shMeter-' + key);
      if (!meter) return;
      meter.dataset.status = r[key].status;
      meter.querySelector('[data-field="value"]').textContent = text[key];
      let detail = r[key].detail;
      if (key === 'memory' && r.memory.swap_detail) detail += ' · ' + r.memory.swap_detail;
      meter.querySelector('[data-field="detail"]').textContent = detail;
      meter.querySelector('[data-field="detail"]').title = detail;
      const bar = meter.querySelector('[data-field="bar"]');
      if (bar) {
        const value = r[key].value || 0;
        bar.style.width = Math.min(100, value) + '%';
        bar.className = 'progress-bar bg-' + (r[key].status === 'off' ? 'secondary' : TONE[r[key].status]);
        bar.parentElement.setAttribute('aria-valuenow', String(value));
      }
    });
  }

  function renderChecks() {
    document.getElementById('shChecks').innerHTML = live.checks
      .map(check => {
        const facts = check.facts
          .map(([label, value]) => `<div><dt>${esc(label)}</dt><dd title="${esc(value)}">${esc(value)}</dd></div>`)
          .join('');
        return (
          `<div class="col-md-6 col-xxl-4"><div class="rx-sh-check" data-status="${esc(check.status)}">` +
          `<div class="d-flex align-items-start gap-3">` +
          `<span class="avatar avatar-sm flex-shrink-0"><span class="avatar-initial rounded bg-label-${TONE[check.status]}"><i class="${esc(check.icon)} ri-20px" aria-hidden="true"></i></span></span>` +
          `<div class="flex-grow-1 min-w-0"><div class="d-flex flex-wrap justify-content-between align-items-center gap-2">` +
          `<span class="fw-medium text-heading">${esc(check.label)}</span>${pill(check.status)}</div>` +
          `<div class="small mt-1 rx-sh-check-summary">${esc(check.summary)}</div></div></div>` +
          (facts ? `<dl class="rx-sh-facts">${facts}</dl>` : '') +
          `</div></div>`
        );
      })
      .join('');
  }

  function renderCounts() {
    const errorBadge = document.getElementById('shErrorCount');
    const open = live.errors.open || 0;
    errorBadge.hidden = open === 0;
    errorBadge.textContent = open + ' open';

    const jobBadge = document.getElementById('shJobCount');
    jobBadge.hidden = live.failed_jobs === 0;
    jobBadge.textContent = String(live.failed_jobs);
  }

  function renderChecked(error) {
    const label = document.getElementById('shChecked');
    if (error) {
      label.innerHTML = `<span class="text-danger"><i class="ri-wifi-off-line me-1" aria-hidden="true"></i>${esc(error)}</span>`;
      return;
    }
    const seconds = Math.round((Date.now() - checkedAt) / 1000);
    label.textContent = seconds < 3 ? 'Checked just now' : 'Checked ' + seconds + ' s ago';
  }

  function renderLive() {
    renderBanner();
    renderMeters();
    renderChecks();
    renderCounts();
    renderChecked();
  }

  async function refresh() {
    if (refreshing) return;
    refreshing = true;
    const button = document.getElementById('shRefresh');
    button.disabled = true;
    button.querySelector('i').classList.add('rx-sh-spin');
    try {
      live = await request(data.urls.live);
      checkedAt = Date.now();
      renderLive();
      if (live.errors.open !== lastErrorCount) {
        lastErrorCount = live.errors.open;
        loadErrors();
      }
      if (live.failed_jobs !== lastJobCount) {
        lastJobCount = live.failed_jobs;
        loadJobs();
      }
    } catch (error) {
      renderChecked('Could not refresh: ' + error.message);
    } finally {
      refreshing = false;
      button.disabled = false;
      button.querySelector('i').classList.remove('rx-sh-spin');
    }
  }

  function schedule() {
    clearInterval(liveTimer);
    clearInterval(sparkTimer);
    const on = document.getElementById('shLive').checked && document.visibilityState === 'visible';
    if (!on) return;
    liveTimer = setInterval(refresh, LIVE_EVERY);
    sparkTimer = setInterval(loadSparks, SPARK_EVERY);
  }

  // ---------------------------------------------------------------- charts

  function base(type, height) {
    return {
      chart: {
        type,
        height,
        background: 'transparent',
        toolbar: { show: false },
        zoom: { enabled: false },
        fontFamily: 'inherit',
        foreColor: color.muted,
        animations: { enabled: true, easing: 'easeinout', speed: 500 }
      },
      theme: { mode: dark ? 'dark' : 'light' },
      grid: { borderColor: color.border, strokeDashArray: 4, padding: { left: 8, right: 8 } },
      legend: {
        position: 'top',
        horizontalAlign: 'left',
        fontSize: '13px',
        labels: { colors: color.heading },
        markers: { width: 10, height: 10, radius: 10 },
        itemMargin: { horizontal: 10, vertical: 4 }
      },
      tooltip: { theme: dark ? 'dark' : 'light', x: { format: 'd MMM, HH:mm' } },
      dataLabels: { enabled: false },
      noData: { text: 'No samples yet', style: { color: color.muted } }
    };
  }

  const series = (points, key) => points.map(point => [point.t, point[key]]);

  function sparkline(key) {
    const el = document.querySelector(`[data-spark="${key}"]`);
    if (!el) return;
    const points = (data.spark.points || []).filter(point => point[key] !== null);
    const values = series(points, key);
    const tone = { cpu: color.primary, memory: color.info, disk: color.warning, load: color.success }[key];
    if (values.length < 2) {
      // A figure the system does not report (load on Windows) has no trend to wait for.
      el.innerHTML =
        live.resources[key] && live.resources[key].value === null
          ? ''
          : '<div class="rx-sh-spark-empty">Trend appears after a few minutes</div>';
      sparks[key]?.destroy();
      delete sparks[key];
      return;
    }
    if (sparks[key]) {
      sparks[key].updateSeries([{ name: key, data: values }]);
      return;
    }
    el.innerHTML = '';
    sparks[key] = new ApexCharts(el, {
      chart: { type: 'area', height: 46, sparkline: { enabled: true }, animations: { enabled: false } },
      series: [{ name: key, data: values }],
      stroke: { width: 2, curve: 'smooth' },
      colors: [tone],
      fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.35, opacityTo: 0.02, stops: [0, 95] } },
      xaxis: { type: 'datetime' },
      yaxis: key === 'load' ? { min: 0 } : { min: 0, max: 100 },
      tooltip: {
        theme: dark ? 'dark' : 'light',
        x: { format: 'HH:mm' },
        y: {
          formatter: value => (value === null ? '—' : key === 'load' ? value.toFixed(2) : value + '%'),
          title: { formatter: () => '' }
        },
        marker: { show: false }
      }
    });
    sparks[key].render();
  }

  function renderSparks() {
    ['cpu', 'memory', 'disk', 'load'].forEach(sparkline);
    const uptime = document.querySelector('[data-spark="uptime"]');
    if (uptime && !uptime.innerHTML) uptime.innerHTML = '<div class="rx-sh-spark-empty">&nbsp;</div>';
  }

  async function loadSparks() {
    try {
      data.spark = await request(query(data.urls.history, { range: '1h' }));
      renderSparks();
    } catch (error) {
      // The figures above still update; the trend lines catch up on the next minute.
    }
  }

  function chartEmpty(el, history) {
    const samples = history.peaks.samples;
    el.innerHTML =
      '<div class="rx-chart-empty"><i class="ri-line-chart-line" aria-hidden="true"></i><p>' +
      esc(
        samples > 0
          ? `Only ${samples} ${samples === 1 ? 'sample' : 'samples'} in this range so far. The chart fills in as one is recorded each minute.`
          : 'No samples yet. They are recorded every minute once the scheduler runs (php artisan schedule:run).'
      ) +
      '</p></div>';
  }

  function renderHistory(history) {
    const peaks = history.peaks;
    const parts = [];
    if (peaks.cpu !== null) parts.push(`Processor peak ${peaks.cpu}% (average ${peaks.cpu_avg}%)`);
    if (peaks.memory !== null) parts.push(`memory peak ${peaks.memory}%`);
    document.getElementById('shPeaks').textContent = parts.length
      ? parts.join(' · ')
      : 'Averages per ' + (history.bucket >= 3600 ? history.bucket / 3600 + ' h' : history.bucket / 60 + ' min');

    const usageEl = document.getElementById('shUsageChart');
    const activityEl = document.getElementById('shActivityChart');
    const points = history.points;
    const xaxis = {
      type: 'datetime',
      min: history.from,
      max: history.to,
      labels: { datetimeUTC: false, style: { colors: color.muted } },
      axisBorder: { show: false },
      axisTicks: { show: false },
      tooltip: { enabled: false }
    };

    if (points.length < 2) {
      usageChart?.destroy();
      activityChart?.destroy();
      usageChart = activityChart = null;
      chartEmpty(usageEl, history);
      chartEmpty(activityEl, history);
      return;
    }

    const usageSeries = [
      { name: 'Processor', data: series(points, 'cpu') },
      { name: 'Memory', data: series(points, 'memory') },
      { name: 'Disk', data: series(points, 'disk') }
    ];
    const activitySeries = [
      { name: 'Jobs waiting', type: 'column', data: series(points, 'queue') },
      { name: 'DB connections', type: 'line', data: series(points, 'db') }
    ];

    if (usageChart) {
      usageChart.updateOptions({ xaxis }, false, false);
      usageChart.updateSeries(usageSeries);
    } else {
      usageEl.innerHTML = '';
      usageChart = new ApexCharts(usageEl, {
        ...base('area', 300),
        series: usageSeries,
        colors: [color.primary, color.info, color.warning],
        stroke: { width: 2, curve: 'smooth' },
        fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.25, opacityTo: 0.02, stops: [0, 95] } },
        xaxis,
        yaxis: { min: 0, max: 100, tickAmount: 4, labels: { formatter: value => Math.round(value) + '%' } },
        tooltip: { ...base().tooltip, shared: true, y: { formatter: value => (value === null ? '—' : value + '%') } }
      });
      usageChart.render();
    }

    if (activityChart) {
      activityChart.updateOptions({ xaxis }, false, false);
      activityChart.updateSeries(activitySeries);
    } else {
      activityEl.innerHTML = '';
      activityChart = new ApexCharts(activityEl, {
        ...base('line', 300),
        series: activitySeries,
        colors: [color.warning, color.primary],
        stroke: { width: [0, 2], curve: 'smooth' },
        plotOptions: { bar: { columnWidth: '60%', borderRadius: 2 } },
        xaxis,
        yaxis: [
          { min: 0, forceNiceScale: true, labels: { formatter: value => Math.round(value) } },
          { opposite: true, min: 0, forceNiceScale: true, labels: { formatter: value => Math.round(value) } }
        ],
        tooltip: {
          ...base().tooltip,
          shared: true,
          y: { formatter: value => (value === null ? '—' : Math.round(value)) }
        }
      });
      activityChart.render();
    }
  }

  async function loadHistory(next) {
    const buttons = document.querySelectorAll('#shRange [data-range]');
    buttons.forEach(button => {
      const active = button.dataset.range === next;
      button.classList.toggle('active', active);
      button.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
    range = next;
    try {
      const history = await request(query(data.urls.history, { range: next }));
      if (range === next) renderHistory(history);
    } catch (error) {
      fail('Could not load the chart', error);
    }
  }

  // ---------------------------------------------------------------- errors

  const errorTable = document.getElementById('shErrorTable');
  const errorFilters = { status: 'open', app: '', q: '', page: 1 };
  let errorRequest = 0;

  async function loadErrors() {
    const ticket = ++errorRequest;
    try {
      const result = await request(query(data.urls.errors, errorFilters));
      if (ticket !== errorRequest) return;
      renderErrors(result);
    } catch (error) {
      emptyRow(errorTable, 6, 'ri-wifi-off-line', 'Could not load the errors', error.message);
    }
  }

  function renderErrors(result) {
    const filtered = errorFilters.q !== '' || errorFilters.app !== '';
    // d-none, not hidden: the template's button style would override the hidden attribute.
    document
      .getElementById('shResolveAll')
      ?.classList.toggle('d-none', errorFilters.status === 'resolved' || live.errors.open === 0);

    if (result.data.length === 0) {
      const titles = {
        open: filtered ? 'No open errors match' : 'No open errors',
        resolved: 'No resolved errors',
        all: filtered ? 'No errors match' : 'No errors recorded'
      };
      emptyRow(
        errorTable,
        6,
        errorFilters.status === 'open' && !filtered ? 'ri-shield-check-line' : 'ri-search-line',
        titles[errorFilters.status],
        filtered
          ? 'Try another search or show errors from both the dashboard and the API.'
          : 'Errors from the dashboard and the app API appear here as they happen.'
      );
      document.getElementById('shErrorPager').innerHTML = '';
      return;
    }

    errorTable.querySelector('tbody').innerHTML = result.data
      .map(row => {
        const level =
          row.level === 'critical' || row.level === 'alert' || row.level === 'emergency' ? 'danger' : 'warning';
        const error =
          `<div class="d-flex align-items-start gap-2 rx-sh-error">` +
          `<span class="rx-sh-level bg-${row.resolved ? 'secondary' : level}" aria-hidden="true"></span><div class="min-w-0">` +
          `<button type="button" class="rx-sh-error-title" data-error="${row.id}">${esc(row.type)}</button>` +
          `<div class="small text-body-secondary rx-sh-error-message">${esc(row.message)}</div>` +
          (row.where
            ? `<div class="small text-body-secondary rx-sh-mono text-truncate" title="${esc(row.where)}">${esc(row.where)}</div>`
            : '') +
          `</div></div>`;
        const app = `<span class="badge rounded-pill bg-label-${row.app === 'api' ? 'info' : 'primary'}">${row.app === 'api' ? 'App API' : 'Dashboard'}</span>`;
        const actions =
          `<div class="d-inline-flex gap-1">` +
          `<button type="button" class="btn btn-sm btn-icon btn-text-secondary rounded-pill" data-error="${row.id}" title="View details" aria-label="View details"><i class="ri-eye-line ri-20px"></i></button>` +
          (!canManage
            ? ''
            : row.resolved
              ? `<button type="button" class="btn btn-sm btn-icon btn-text-secondary rounded-pill" data-reopen="${row.id}" title="Reopen" aria-label="Reopen"><i class="ri-arrow-go-back-line ri-20px"></i></button>`
              : `<button type="button" class="btn btn-sm btn-icon btn-text-success rounded-pill" data-resolve="${row.id}" title="Mark resolved" aria-label="Mark resolved"><i class="ri-check-line ri-20px"></i></button>`) +
          `</div>`;
        return (
          `<tr${row.resolved ? ' class="rx-sh-resolved"' : ''}>` +
          cell('Error', error, 'rx-cell-primary') +
          cell('From', app) +
          cell('Count', `<span class="fw-medium">${Number(row.occurrences).toLocaleString()}</span>`, 'text-end') +
          cell('Last seen', time(row.last_seen)) +
          cell('First seen', time(row.first_seen)) +
          cell('Actions', actions, 'text-end rx-cell-actions') +
          `</tr>`
        );
      })
      .join('');

    const first = (result.page - 1) * result.per_page + 1;
    const last = first + result.data.length - 1;
    document.getElementById('shErrorPager').innerHTML =
      `<span class="small text-body-secondary">Showing ${first}–${last} of ${result.total.toLocaleString()}</span>` +
      (result.pages > 1
        ? `<div class="btn-group btn-group-sm" role="group" aria-label="Pages">` +
          `<button type="button" class="btn btn-outline-secondary" data-page="${result.page - 1}" ${result.page <= 1 ? 'disabled' : ''}><i class="ri-arrow-left-s-line" aria-hidden="true"></i> Newer</button>` +
          `<button type="button" class="btn btn-outline-secondary" disabled>Page ${result.page} of ${result.pages}</button>` +
          `<button type="button" class="btn btn-outline-secondary" data-page="${result.page + 1}" ${result.page >= result.pages ? 'disabled' : ''}>Older <i class="ri-arrow-right-s-line" aria-hidden="true"></i></button>` +
          `</div>`
        : '');
  }

  async function resolveError(id, reopen = false) {
    try {
      await post(`${data.urls.error}/${encodeURIComponent(id)}/${reopen ? 'reopen' : 'resolve'}`);
      toast('success', reopen ? 'Error reopened' : 'Marked resolved');
      lastErrorCount = null;
      refresh();
      loadErrors();
      return true;
    } catch (error) {
      fail(reopen ? 'Not reopened' : 'Not marked resolved', error);
      return false;
    }
  }

  const panel = document.getElementById('shErrorPanel');
  const panelBody = document.getElementById('shErrorBody');

  async function showError(id) {
    panelBody.innerHTML =
      '<div class="d-flex align-items-center gap-2 text-body-secondary"><span class="spinner-border spinner-border-sm" aria-hidden="true"></span>Loading…</div>';
    bootstrap.Offcanvas.getOrCreateInstance(panel).show();
    try {
      const e = await request(`${data.urls.error}/${encodeURIComponent(id)}`);
      const rows = [
        ['From', e.app === 'api' ? 'App API' : 'Dashboard'],
        ['Level', e.level],
        ['Where', e.file ? `${e.file}:${e.line}` : null],
        ['Address', e.url ? `${e.method ? e.method + ' ' : ''}${e.url}` : null],
        ['Signed in as', e.user],
        ['Request id', e.request_id],
        ['Happened', `${Number(e.occurrences).toLocaleString()} ${e.occurrences === 1 ? 'time' : 'times'}`],
        ['First seen', fullDate(e.first_seen)],
        ['Last seen', `${fullDate(e.last_seen)} (${ago(e.last_seen)})`],
        ['Resolved', e.resolved_at ? fullDate(e.resolved_at) : null]
      ].filter(([, value]) => value);
      document.getElementById('shErrorPanelTitle').textContent = e.type.split('\\').pop();
      panelBody.innerHTML =
        `<div class="rx-sh-mono small text-body-secondary mb-2">${esc(e.type)}</div>` +
        `<p class="text-heading mb-4 rx-sh-detail-message">${esc(e.message)}</p>` +
        `<dl class="rx-sh-facts rx-sh-facts-wide mb-4">${rows.map(([label, value]) => `<div><dt>${esc(label)}</dt><dd>${esc(value)}</dd></div>`).join('')}</dl>` +
        (e.trace
          ? `<h6 class="rx-sh-section">Stack trace</h6><pre class="rx-sh-trace" tabindex="0">${esc(e.trace)}</pre>`
          : '<p class="small text-body-secondary">No stack trace: this was a logged message, not an exception.</p>') +
        `<div class="d-flex flex-wrap gap-2 mt-4">` +
        (!canManage
          ? ''
          : e.resolved_at
            ? `<button type="button" class="btn btn-outline-secondary" data-panel-reopen="${e.id}"><i class="ri-arrow-go-back-line me-1" aria-hidden="true"></i>Reopen</button>`
            : `<button type="button" class="btn btn-success" data-panel-resolve="${e.id}"><i class="ri-check-line me-1" aria-hidden="true"></i>Mark resolved</button>`) +
        `<button type="button" class="btn btn-outline-primary" data-copy><i class="ri-file-copy-line me-1" aria-hidden="true"></i>Copy details</button>` +
        `</div>`;
      panelBody.querySelector('[data-copy]').addEventListener('click', () => {
        const text = [
          e.type,
          e.message,
          '',
          ...rows.map(([label, value]) => `${label}: ${value}`),
          '',
          e.trace || ''
        ].join('\n');
        navigator.clipboard?.writeText(text).then(
          () => toast('success', 'Copied'),
          () => toast('error', 'Could not copy')
        );
      });
    } catch (error) {
      panelBody.innerHTML = `<div class="alert alert-danger mb-0">${esc(error.message)}</div>`;
    }
  }

  panelBody.addEventListener('click', async event => {
    const resolve = event.target.closest('[data-panel-resolve]');
    const reopen = event.target.closest('[data-panel-reopen]');
    if (!resolve && !reopen) return;
    const id = (resolve || reopen).dataset.panelResolve || (resolve || reopen).dataset.panelReopen;
    if (await resolveError(id, Boolean(reopen))) showError(id);
  });

  errorTable.addEventListener('click', event => {
    const view = event.target.closest('[data-error]');
    const resolve = event.target.closest('[data-resolve]');
    const reopen = event.target.closest('[data-reopen]');
    if (view) showError(view.dataset.error);
    if (resolve) resolveError(resolve.dataset.resolve);
    if (reopen) resolveError(reopen.dataset.reopen, true);
  });

  document.getElementById('shErrorPager').addEventListener('click', event => {
    const button = event.target.closest('[data-page]');
    if (!button || button.disabled) return;
    errorFilters.page = Number(button.dataset.page);
    loadErrors();
    document.getElementById('shErrors').scrollIntoView({ behavior: 'smooth', block: 'start' });
  });

  document.getElementById('shErrorStatus').addEventListener('change', event => {
    errorFilters.status = event.target.value;
    errorFilters.page = 1;
    loadErrors();
  });
  document.getElementById('shErrorApp').addEventListener('change', event => {
    errorFilters.app = event.target.value;
    errorFilters.page = 1;
    loadErrors();
  });
  let searchTimer = null;
  document.getElementById('shErrorSearch').addEventListener('input', event => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
      errorFilters.q = event.target.value.trim();
      errorFilters.page = 1;
      loadErrors();
    }, 300);
  });
  document.getElementById('shErrorFilters').addEventListener('submit', event => event.preventDefault());

  document.getElementById('shResolveAll')?.addEventListener('click', async () => {
    const scope =
      errorFilters.app === 'api' ? ' from the app API' : errorFilters.app === 'dashboard' ? ' from the dashboard' : '';
    const confirmed = await ask(
      'Mark every open error' + scope + ' resolved?',
      'They leave the open list. Any of them that happens again comes straight back.',
      'Mark resolved'
    );
    if (!confirmed) return;
    try {
      const body = new FormData();
      body.set('app', errorFilters.app);
      const result = await request(data.urls.resolveAll, { method: 'POST', body });
      toast('success', `${result.resolved} marked resolved`);
      lastErrorCount = null;
      refresh();
      loadErrors();
    } catch (error) {
      fail('Not marked resolved', error);
    }
  });

  // ---------------------------------------------------------------- failed jobs

  const jobTable = document.getElementById('shJobTable');

  async function loadJobs() {
    try {
      const result = await request(data.urls.failedJobs);
      document.getElementById('shFlushJobs')?.classList.toggle('d-none', result.total === 0);
      if (result.data.length === 0) {
        emptyRow(
          jobTable,
          jobColumns,
          'ri-checkbox-circle-line',
          'No failed jobs',
          'Every Excel file and push finished, or was retried.'
        );
        return;
      }
      jobTable.querySelector('tbody').innerHTML = result.data
        .map(
          job =>
            `<tr>` +
            cell('Job', `<span class="fw-medium text-heading">${esc(job.job)}</span>`, 'rx-cell-primary') +
            cell('Queue', `<span class="badge rounded-pill bg-label-secondary">${esc(job.queue)}</span>`) +
            cell('Failed', time(job.failed_at)) +
            cell(
              'Error',
              `<span class="small text-body-secondary rx-sh-job-error" title="${esc(job.error)}">${esc(job.error)}</span>`
            ) +
            (!canManage
              ? ''
              : cell(
                  'Actions',
                  `<div class="d-inline-flex gap-1">` +
                    `<button type="button" class="btn btn-sm btn-icon btn-text-primary rounded-pill" data-retry="${esc(job.uuid)}" title="Retry" aria-label="Retry"><i class="ri-restart-line ri-20px"></i></button>` +
                    `<button type="button" class="btn btn-sm btn-icon btn-text-secondary rounded-pill" data-forget="${esc(job.uuid)}" title="Delete" aria-label="Delete"><i class="ri-delete-bin-7-line ri-20px"></i></button>` +
                    `</div>`,
                  'text-end rx-cell-actions'
                )) +
            `</tr>`
        )
        .join('');
      if (result.total > result.data.length) {
        jobTable
          .querySelector('tbody')
          .insertAdjacentHTML(
            'beforeend',
            `<tr><td colspan="${jobColumns}" class="small text-body-secondary text-center" data-label="">The newest ${result.data.length} of ${result.total.toLocaleString()} are shown.</td></tr>`
          );
      }
    } catch (error) {
      emptyRow(jobTable, jobColumns, 'ri-wifi-off-line', 'Could not load the failed jobs', error.message);
    }
  }

  jobTable.addEventListener('click', async event => {
    const retry = event.target.closest('[data-retry]');
    const forget = event.target.closest('[data-forget]');
    try {
      if (retry) {
        retry.disabled = true;
        await post(`${data.urls.jobs}/${encodeURIComponent(retry.dataset.retry)}/retry`);
        toast('success', 'Back on its queue');
      } else if (forget) {
        if (!(await confirmDelete('this failed job', 'It will not be retried.'))) return;
        await post(`${data.urls.jobs}/${encodeURIComponent(forget.dataset.forget)}`, 'DELETE');
        toast('success', 'Failed job deleted');
      } else {
        return;
      }
      lastJobCount = null;
      loadJobs();
      refresh();
    } catch (error) {
      if (retry) retry.disabled = false;
      fail(retry ? 'Not retried' : 'Not deleted', error);
    }
  });

  document.getElementById('shFlushJobs')?.addEventListener('click', async () => {
    if (!(await confirmDelete('every failed job', 'None of them will be retried.'))) return;
    try {
      const result = await post(data.urls.jobs + '/flush');
      toast('success', `${result.deleted} deleted`);
      lastJobCount = null;
      loadJobs();
      refresh();
    } catch (error) {
      fail('Not deleted', error);
    }
  });

  // ---------------------------------------------------------------- wiring

  document.getElementById('shRefresh').addEventListener('click', () => {
    refresh();
    loadSparks();
  });
  document.getElementById('shLive').addEventListener('change', schedule);
  document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'visible' && document.getElementById('shLive').checked) {
      refresh();
      loadSparks();
    }
    schedule();
  });
  document.getElementById('shRange').addEventListener('click', event => {
    const button = event.target.closest('[data-range]');
    if (button && button.dataset.range !== range) loadHistory(button.dataset.range);
  });
  setInterval(() => {
    if (!document.getElementById('shChecked').querySelector('.text-danger')) renderChecked();
  }, 1000);

  renderLive();
  renderSparks();
  renderHistory(data.history);
  loadErrors();
  loadJobs();
  schedule();
}
