/**
 * Analytics dashboard charts. The figures are embedded in the page (window.dashboardData, built by
 * App\Services\Analytics\FactoryStats); nothing here talks to the server.
 */
'use strict';

(function () {
  const data = window.dashboardData;
  const options = window.dashboardOptions || {};
  if (!data || typeof ApexCharts === 'undefined') return;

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
  // A lighter partner for each colour, used as the far end of a gradient.
  const light = {
    [color.primary]: '#9ea3ff',
    [color.info]: '#7fe3ff',
    [color.warning]: '#ffd37a',
    [color.danger]: '#ff9a9a',
    [color.success]: '#b4f27a'
  };

  /** Chart text that came from users (topics, factory names) is escaped: Apex writes some of it as HTML. */
  const esc = value =>
    String(value).replace(/[&<>"']/g, ch => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[ch]);
  const pct = (part, whole) => (whole > 0 ? Math.min(100, Math.round((part / whole) * 100)) : 0);
  const sum = values => values.reduce((total, value) => total + value, 0);
  const whole = value => Number(value).toLocaleString();

  /** Shared look: no toolbar, transparent background, theme-aware text, soft dashed grid. */
  function base(type, height) {
    return {
      chart: {
        type,
        height,
        background: 'transparent',
        toolbar: { show: false },
        fontFamily: 'inherit',
        foreColor: color.muted,
        animations: { enabled: true, easing: 'easeinout', speed: 700 }
      },
      theme: { mode: dark ? 'dark' : 'light' },
      grid: { borderColor: color.border, strokeDashArray: 4, padding: { left: 8, right: 8 } },
      legend: {
        fontSize: '13px',
        labels: { colors: color.heading },
        markers: { width: 10, height: 10, radius: 10 },
        itemMargin: { horizontal: 10, vertical: 4 }
      },
      tooltip: { theme: dark ? 'dark' : 'light' },
      dataLabels: { enabled: false },
      stroke: { show: false }
    };
  }

  function emptyState(el, message) {
    el.innerHTML =
      '<div class="rx-chart-empty"><i class="ri-bar-chart-2-line" aria-hidden="true"></i><p>' + esc(message) + '</p></div>';
  }

  function draw(id, build, hasData, emptyMessage) {
    const el = document.getElementById(id);
    if (!el) return;
    if (!hasData) {
      emptyState(el, emptyMessage);
      return;
    }
    new ApexCharts(el, build()).render();
  }

  const workers = data.user_count;
  const donutSlices = { show: true, width: 3, colors: [dark ? theme.cardColor : '#fff'] };

  /** Donut with the total in the middle. */
  function donut(id, { labels, series, colors, totalLabel, total }, hasData, emptyMessage) {
    draw(
      id,
      () => ({
        ...base('donut', 280),
        series,
        labels,
        colors,
        stroke: donutSlices,
        plotOptions: {
          pie: {
            donut: {
              size: '74%',
              labels: {
                show: true,
                name: { offsetY: 18, color: color.muted },
                value: { offsetY: -14, fontSize: '28px', fontWeight: 600, color: color.heading, formatter: value => whole(value) },
                total: { show: true, label: totalLabel, color: color.muted, formatter: () => whole(total) }
              }
            }
          }
        },
        legend: { ...base().legend, position: 'bottom' }
      }),
      hasData,
      emptyMessage
    );
  }

  /**
   * One engagement card: a gradient ring with the share in the middle, and a line saying how many workers it is
   * and which item it refers to.
   */
  function gauge({ id, seen, tone, verb, noun, latest }) {
    const el = document.getElementById(id);
    if (!el) return;
    if (!latest) {
      emptyState(el, 'No ' + noun + ' published yet');
      return;
    }
    const value = pct(seen, workers);
    const chart = document.createElement('div');
    const meta = document.createElement('div');
    meta.className = 'rx-gauge-meta';
    const count = document.createElement('strong');
    count.textContent = whole(seen) + ' of ' + whole(workers) + ' workers ' + verb;
    const title = document.createElement('span');
    title.textContent = latest;
    meta.append(count, title);
    el.replaceChildren(chart, meta);

    new ApexCharts(chart, {
      ...base('radialBar', 250),
      series: [value],
      labels: [verb.charAt(0).toUpperCase() + verb.slice(1)],
      colors: [tone],
      fill: { type: 'gradient', gradient: { shade: 'light', type: 'horizontal', gradientToColors: [light[tone]], stops: [0, 100] } },
      stroke: { lineCap: 'round' },
      plotOptions: {
        radialBar: {
          hollow: { size: '64%' },
          track: { background: color.border, opacity: 0.45, strokeWidth: '100%' },
          dataLabels: {
            name: { offsetY: 24, fontSize: '13px', color: color.muted },
            value: { offsetY: -14, fontSize: '32px', fontWeight: 600, color: color.heading, formatter: v => v + '%' }
          }
        }
      }
    }).render();
  }

  const latest = data.latest || {};
  gauge({ id: 'chart-notice', seen: data.notice_seen, tone: color.primary, verb: 'read', noun: 'notice', latest: latest.notice });
  gauge({ id: 'chart-tips', seen: data.tips_seen, tone: color.info, verb: 'learnt', noun: 'tip', latest: latest.tips });
  gauge({ id: 'chart-quiz', seen: data.survey_seen, tone: color.warning, verb: 'took it', noun: 'quiz', latest: latest.quiz });
  gauge({ id: 'chart-training', seen: data.training_seen, tone: color.danger, verb: 'attended', noun: 'training', latest: latest.training });
  gauge({ id: 'chart-survey', seen: data.happy_seen, tone: color.success, verb: 'answered', noun: 'survey', latest: latest.survey });

  if (options.showGrievances) {
    // Resolved versus still open.
    donut(
      'chart-grievances',
      {
        labels: ['Resolved', 'Open'],
        series: [data.resolved_ticket, data.open_ticket],
        colors: [color.success, color.warning],
        totalLabel: 'Grievances',
        total: data.ticket_count
      },
      data.ticket_count > 0,
      'No grievances raised yet'
    );

    // Grievances raised and resolved per month.
    const t = data.trend;
    draw(
      'chart-trend',
      () => ({
        ...base('area', 320),
        series: [
          { name: 'Raised', data: t.opened },
          { name: 'Resolved', data: t.resolved }
        ],
        colors: [color.primary, color.success],
        stroke: { show: true, curve: 'smooth', width: 3 },
        fill: { type: 'gradient', gradient: { shade: 'light', type: 'vertical', opacityFrom: 0.35, opacityTo: 0.02, stops: [0, 95, 100] } },
        markers: { size: 0, hover: { size: 6 } },
        xaxis: { categories: t.labels, axisBorder: { show: false }, axisTicks: { show: false } },
        yaxis: { min: 0, forceNiceScale: true, decimalsInFloat: 0, labels: { formatter: value => Math.round(value) } },
        legend: { ...base().legend, position: 'top', horizontalAlign: 'right' },
        tooltip: { theme: dark ? 'dark' : 'light', shared: true, intersect: false }
      }),
      sum(t.opened) + sum(t.resolved) > 0,
      'No grievances in the last 6 months'
    );

    // Most common topics.
    const topics = Object.entries(data.topics);
    draw(
      'chart-topics',
      () => ({
        ...base('bar', 320),
        series: [{ name: 'Grievances', data: topics.map(([, total]) => total) }],
        colors: [color.primary],
        plotOptions: { bar: { horizontal: true, borderRadius: 8, borderRadiusApplication: 'end', barHeight: '52%' } },
        fill: { type: 'gradient', gradient: { shade: 'light', type: 'horizontal', gradientToColors: [color.info], stops: [0, 100] } },
        dataLabels: { enabled: true, style: { fontWeight: 600 }, offsetX: 4 },
        xaxis: { categories: topics.map(([name]) => esc(name)), labels: { show: false }, axisBorder: { show: false }, axisTicks: { show: false } },
        yaxis: { labels: { style: { colors: color.heading, fontSize: '13px' }, maxWidth: 220 } },
        grid: { show: false, padding: { left: 0, right: 16 } },
        legend: { show: false }
      }),
      topics.length > 0,
      'No grievances raised yet'
    );
  }

  // Workers by gender. All three are always listed so a gap is visible too.
  const genders = [
    ['Men', data.male, color.primary],
    ['Women', data.female, color.danger],
    ['Other', data.other, color.warning]
  ];
  donut(
    'chart-gender',
    {
      labels: genders.map(([name]) => name),
      series: genders.map(([, count]) => count),
      colors: genders.map(([, , tone]) => tone),
      totalLabel: 'Workers',
      total: workers
    },
    sum(genders.map(([, count]) => count)) > 0,
    'No workers added yet'
  );

  // Content published, by kind.
  const content = Object.entries(data.content);
  draw(
    'chart-content',
    () => ({
      ...base('bar', 320),
      series: [{ name: 'Published', data: content.map(([, total]) => total) }],
      colors: [color.primary, color.info, color.warning, color.danger, color.success],
      plotOptions: { bar: { distributed: true, borderRadius: 8, borderRadiusApplication: 'end', columnWidth: '46%' } },
      dataLabels: { enabled: true, offsetY: -22, style: { fontSize: '13px', fontWeight: 600, colors: [color.heading] } },
      xaxis: { categories: content.map(([name]) => name), axisBorder: { show: false }, axisTicks: { show: false } },
      yaxis: { min: 0, forceNiceScale: true, decimalsInFloat: 0, labels: { formatter: value => Math.round(value) } },
      legend: { show: false }
    }),
    sum(content.map(([, total]) => total)) > 0,
    'Nothing published yet'
  );

  // Platform view: how the factories compare.
  const factories = data.factories || [];
  draw(
    'chart-factories',
    () => ({
      ...base('bar', 340),
      series: [
        { name: 'Workers', data: factories.map(factory => factory.workers) },
        { name: 'Open grievances', data: factories.map(factory => factory.open) }
      ],
      colors: [color.primary, color.warning],
      plotOptions: { bar: { borderRadius: 8, borderRadiusApplication: 'end', columnWidth: '40%' } },
      stroke: { show: true, width: 4, colors: ['transparent'] },
      xaxis: { categories: factories.map(factory => esc(factory.name)), axisBorder: { show: false }, axisTicks: { show: false } },
      yaxis: { min: 0, forceNiceScale: true, decimalsInFloat: 0, labels: { formatter: value => Math.round(value) } },
      legend: { ...base().legend, position: 'top', horizontalAlign: 'right' }
    }),
    factories.length > 0,
    'No factories yet'
  );
})();
