/**
 * Satisfaction survey report: the "answers over time" chart. Everything else on the page is rendered by the server
 * (App\Services\Analytics\SurveyReport), so the page, the Excel workbook and the PDF show the same numbers.
 */

'use strict';

(function () {
  const element = document.getElementById('sr-timeline');
  if (!element || typeof ApexCharts === 'undefined') return;

  let days = [];
  try {
    days = JSON.parse(element.dataset.timeline || '[]');
  } catch (e) {
    days = [];
  }
  if (!days.length) return;

  const theme = typeof isDarkStyle !== 'undefined' && isDarkStyle ? config.colors_dark : config.colors;
  const textColor = theme.textMuted;
  const borderColor = theme.borderColor;
  let running = 0;
  const totals = days.map(day => (running += Number(day.respondents) || 0));

  new ApexCharts(element, {
    chart: { type: 'line', height: 300, parentHeightOffset: 0, toolbar: { show: false }, zoom: { enabled: false } },
    series: [
      { name: 'New respondents', type: 'column', data: days.map(day => Number(day.respondents) || 0) },
      { name: 'Total so far', type: 'area', data: totals }
    ],
    colors: [config.colors.primary, config.colors.success],
    stroke: { width: [0, 3], curve: 'smooth' },
    fill: { type: ['solid', 'gradient'], gradient: { shadeIntensity: 0.6, opacityFrom: 0.35, opacityTo: 0.05 } },
    plotOptions: { bar: { columnWidth: '45%', borderRadius: 4 } },
    dataLabels: { enabled: false },
    xaxis: {
      categories: days.map(day => day.date),
      type: 'datetime',
      labels: { style: { colors: textColor } },
      axisBorder: { show: false },
      axisTicks: { show: false }
    },
    yaxis: [
      {
        title: { text: 'New', style: { color: textColor } },
        labels: { style: { colors: textColor }, formatter: v => Math.round(v) }
      },
      {
        opposite: true,
        title: { text: 'Total', style: { color: textColor } },
        labels: { style: { colors: textColor }, formatter: v => Math.round(v) }
      }
    ],
    grid: { borderColor: borderColor, strokeDashArray: 6 },
    legend: { position: 'top', horizontalAlign: 'left', labels: { colors: textColor } },
    tooltip: { shared: true, intersect: false, x: { format: 'd MMM yyyy' } }
  }).render();
})();
