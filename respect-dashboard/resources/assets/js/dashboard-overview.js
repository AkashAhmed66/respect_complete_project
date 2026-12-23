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
   * One engagement card. Each kind has its own chart, all fed by the same two numbers (workers who did it, workers who
   * have not yet); under the chart a line says how many workers that is and which item it refers to. In the platform
   * view the figures add up every factory's latest item, against the workers of the factories that have one.
   */
  function engagement({ id, kind, seen, verb, noun, latest, chart }) {
    const el = document.getElementById(id);
    if (!el) return;
    if (!latest) {
      emptyState(el, 'No ' + noun + ' published' + (data.platform ? ' in any factory' : '') + ' yet');
      return;
    }
    const people = (data.reach_base || {})[kind] ?? workers;
    if (people === 0) {
      emptyState(el, 'No workers added yet');
      return;
    }
    const figures = { seen, pending: Math.max(0, people - seen), value: pct(seen, people) };
    const mount = document.createElement('div');
    const meta = document.createElement('div');
    meta.className = 'rx-gauge-meta';
    const count = document.createElement('strong');
    count.textContent = whole(seen) + ' of ' + whole(people) + ' workers ' + verb;
    const title = document.createElement('span');
    title.textContent = latest;
    meta.append(count, title);
    el.replaceChildren(mount, meta);
    new ApexCharts(mount, chart(figures)).render();
  }

  const track = { background: color.border, opacity: 0.45, strokeWidth: '100%' };
  const gradient = tone => ({
    type: 'gradient',
    gradient: { shade: 'light', type: 'horizontal', gradientToColors: [light[tone]], stops: [0, 100] }
  });
  const bigPercent = (offsetY, size) => ({
    offsetY,
    fontSize: size,
    fontWeight: 600,
    color: color.heading,
    formatter: v => v + '%'
  });

  const latest = data.latest || {};

  // Notice: a gradient ring.
  engagement({
    id: 'chart-notice',
    kind: 'notice',
    seen: data.notice_seen,
    verb: 'read',
    noun: 'notice',
    latest: latest.notice,
    chart: ({ value }) => ({
      ...base('radialBar', 250),
      series: [value],
      labels: ['Read'],
      colors: [color.primary],
      fill: gradient(color.primary),
      stroke: { lineCap: 'round' },
      plotOptions: {
        radialBar: {
          hollow: { size: '64%' },
          track,
          dataLabels: { name: { offsetY: 24, fontSize: '13px', color: color.muted }, value: bigPercent(-14, '32px') }
        }
      }
    })
  });

  // Tips: one 100% bar, learnt against not yet.
  engagement({
    id: 'chart-tips',
    kind: 'tips',
    seen: data.tips_seen,
    verb: 'learnt',
    noun: 'tip',
    latest: latest.tips,
    chart: ({ seen, pending, value }) => ({
      ...base('bar', 250),
      chart: { ...base('bar', 250).chart, stacked: true, stackType: '100%' },
      series: [
        { name: 'Learnt', data: [seen] },
        { name: 'Not yet', data: [pending] }
      ],
      colors: [color.info, color.border],
      title: { text: value + '%', align: 'center', margin: 0, offsetY: 28, style: { fontSize: '32px', fontWeight: 600, color: color.heading } },
      subtitle: { text: 'learnt', align: 'center', offsetY: 66, style: { fontSize: '13px', color: color.muted } },
      plotOptions: { bar: { horizontal: true, barHeight: '30%', borderRadius: 14, borderRadiusApplication: 'around', borderRadiusWhenStacked: 'all' } },
      stroke: { show: true, width: 3, colors: [dark ? theme.cardColor : '#fff'] },
      xaxis: { categories: [''], labels: { show: false }, axisBorder: { show: false }, axisTicks: { show: false } },
      yaxis: { show: false },
      grid: { show: false, padding: { top: 24 } },
      legend: { ...base().legend, position: 'bottom' },
      tooltip: { theme: dark ? 'dark' : 'light', y: { formatter: v => whole(v) + ' workers' } }
    })
  });

  // Quiz & learn: a half-circle speedometer.
  engagement({
    id: 'chart-quiz',
    kind: 'quiz',
    seen: data.survey_seen,
    verb: 'took it',
    noun: 'quiz',
    latest: latest.quiz,
    chart: ({ value }) => ({
      ...base('radialBar', 250),
      series: [value],
      labels: ['Took it'],
      colors: [color.warning],
      fill: gradient(color.warning),
      stroke: { lineCap: 'round' },
      grid: { padding: { top: 0, bottom: 0, left: 0, right: 0 } },
      plotOptions: {
        radialBar: {
          startAngle: -90,
          endAngle: 90,
          offsetY: 70,
          hollow: { size: '56%' },
          track: { ...track, margin: 0 },
          dataLabels: { name: { offsetY: 6, fontSize: '13px', color: color.muted }, value: bigPercent(-26, '32px') }
        }
      }
    })
  });

  // Training: two rounded columns, attended against pending.
  engagement({
    id: 'chart-training',
    kind: 'training',
    seen: data.training_seen,
    verb: 'attended',
    noun: 'training',
    latest: latest.training,
    chart: ({ seen, pending }) => ({
      ...base('bar', 250),
      series: [{ name: 'Workers', data: [seen, pending] }],
      colors: [color.danger, light[color.danger]],
      plotOptions: { bar: { distributed: true, borderRadius: 12, borderRadiusApplication: 'end', columnWidth: '44%', dataLabels: { position: 'top' } } },
      fill: { type: 'gradient', gradient: { shade: 'light', type: 'vertical', opacityFrom: 1, opacityTo: 0.75 } },
      dataLabels: { enabled: true, offsetY: -22, style: { fontSize: '14px', fontWeight: 600, colors: [color.heading] } },
      xaxis: { categories: ['Attended', 'Pending'], axisBorder: { show: false }, axisTicks: { show: false } },
      yaxis: { show: false, min: 0, tickAmount: 3 },
      legend: { show: false },
      grid: { ...base().grid, padding: { top: 24, left: 8, right: 8 }, xaxis: { lines: { show: false } } }
    })
  });

  // Survey: two tiles sized by how many answered and how many have not.
  engagement({
    id: 'chart-survey',
    kind: 'survey',
    seen: data.happy_seen,
    verb: 'answered',
    noun: 'survey',
    latest: latest.survey,
    chart: ({ seen, pending }) => {
      const tiles = [{ x: 'Answered', y: seen }, { x: 'Not yet', y: pending }].filter(tile => tile.y > 0);
      return {
      ...base('treemap', 250),
      series: [{ data: tiles }],
      colors: tiles.map(tile => (tile.x === 'Answered' ? color.success : color.secondary)),
      plotOptions: { treemap: { distributed: true, enableShades: false, borderRadius: 10 } },
      stroke: { show: true, width: 4, colors: [dark ? theme.cardColor : '#fff'] },
      dataLabels: { enabled: true, style: { fontSize: '15px', fontWeight: 600 }, formatter: (text, opts) => text + ': ' + whole(opts.value) },
      legend: { show: false },
      tooltip: { theme: dark ? 'dark' : 'light', y: { formatter: v => whole(v) + ' workers' } }
      };
    }
  });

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
        yaxis: { labels: { style: { colors: color.heading, fontSize: '13px' }, maxWidth: window.innerWidth < 576 ? 120 : 220 } },
        grid: { show: false, padding: { left: 16, right: 16 } },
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
