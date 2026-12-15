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

  // Grievances raised and resolved per month.
  if (options.showGrievances) {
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

    // Resolved versus still open, with the total in the middle.
    draw(
      'chart-status',
      () => ({
        ...base('donut', 320),
        series: [data.resolved_ticket, data.open_ticket],
        labels: ['Resolved', 'Open'],
        colors: [color.success, color.warning],
        stroke: { show: true, width: 3, colors: [dark ? theme.cardColor : '#fff'] },
        plotOptions: {
          pie: {
            donut: {
              size: '74%',
              labels: {
                show: true,
                name: { offsetY: 18, color: color.muted },
                value: { offsetY: -14, fontSize: '28px', fontWeight: 600, color: color.heading, formatter: value => whole(value) },
                total: { show: true, label: 'Grievances', color: color.muted, formatter: () => whole(data.ticket_count) }
              }
            }
          }
        },
        legend: { ...base().legend, position: 'bottom' }
      }),
      data.ticket_count > 0,
      'No grievances raised yet'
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

  // Share of workers who opened the latest item of each kind: concentric rings, average in the middle.
  const rings = [
    ['Notice', data.notice_seen, color.primary],
    ['Tips', data.tips_seen, color.info],
    ['Training', data.training_seen, color.warning],
    ['Quiz', data.survey_seen, color.danger],
    ['Survey', data.happy_seen, color.success]
  ];
  const ringValues = rings.map(([, seen]) => pct(seen, workers));
  draw(
    'chart-engagement',
    () => ({
      ...base('radialBar', 340),
      series: ringValues,
      labels: rings.map(([name]) => name),
      colors: rings.map(([, , tone]) => tone),
      plotOptions: {
        radialBar: {
          offsetY: 0,
          startAngle: -140,
          endAngle: 140,
          hollow: { size: '30%' },
          track: { background: color.border, opacity: 0.35, margin: 6 },
          dataLabels: {
            name: { fontSize: '14px', color: color.muted, offsetY: 22 },
            value: { fontSize: '30px', fontWeight: 600, color: color.heading, offsetY: -14, formatter: value => value + '%' },
            total: {
              show: true,
              label: 'Average',
              color: color.muted,
              formatter: () => Math.round(sum(ringValues) / ringValues.length) + '%'
            }
          }
        }
      },
      stroke: { lineCap: 'round' },
      legend: {
        ...base().legend,
        show: true,
        position: 'right',
        horizontalAlign: 'center',
        formatter: (name, opts) => name + ' · ' + ringValues[opts.seriesIndex] + '%'
      },
      responsive: [{ breakpoint: 576, options: { legend: { position: 'bottom' } } }]
    }),
    workers > 0 && rings.some(([, seen]) => seen > 0),
    'Engagement appears once workers open the latest notice, tip, training, quiz or survey'
  );

  // Workers by gender.
  const genders = [
    ['Men', data.male, color.primary],
    ['Women', data.female, color.danger],
    ['Other / not set', data.other, color.warning]
  ].filter(([, count]) => count > 0);
  draw(
    'chart-gender',
    () => ({
      ...base('donut', 320),
      series: genders.map(([, count]) => count),
      labels: genders.map(([name]) => name),
      colors: genders.map(([, , tone]) => tone),
      stroke: { show: true, width: 3, colors: [dark ? theme.cardColor : '#fff'] },
      plotOptions: {
        pie: {
          donut: {
            size: '74%',
            labels: {
              show: true,
              name: { offsetY: 18, color: color.muted },
              value: { offsetY: -14, fontSize: '28px', fontWeight: 600, color: color.heading, formatter: value => whole(value) },
              total: { show: true, label: 'Workers', color: color.muted, formatter: () => whole(workers) }
            }
          }
        }
      },
      legend: { ...base().legend, position: 'bottom' }
    }),
    genders.length > 0,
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
      plotOptions: { bar: { borderRadius: 8, borderRadiusApplication: 'end', columnWidth: '52%' } },
      stroke: { show: true, width: 4, colors: ['transparent'] },
      xaxis: { categories: factories.map(factory => esc(factory.name)), axisBorder: { show: false }, axisTicks: { show: false } },
      yaxis: { min: 0, forceNiceScale: true, decimalsInFloat: 0, labels: { formatter: value => Math.round(value) } },
      legend: { ...base().legend, position: 'top', horizontalAlign: 'right' }
    }),
    factories.length > 0,
    'No factories yet'
  );
})();
