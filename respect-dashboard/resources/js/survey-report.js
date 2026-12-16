/**
 * Satisfaction survey report: one chart per question with the number of answers per option.
 */

'use strict';

import { escapeHtml, urlPart, notifyError } from './shared/dashboard';

// Colour per option number (1 = best ... 5 = worst on the standard question set; options 6-10,
// which a question may add, get neutral colours).
const OPTION_COLORS = [
  '#4CAF50',
  '#9EE81E',
  '#FFEB3B',
  '#FF9800',
  '#F44336',
  '#2196F3',
  '#9C27B0',
  '#00BCD4',
  '#795548',
  '#607D8B'
];
const OPTION_KEYS = OPTION_COLORS.map((color, index) => 'option' + (index + 1));

(function () {
  const headingColor = isDarkStyle ? config.colors_dark.headingColor : config.colors.headingColor;

  const chartsContainer = document.getElementById('charts-container');
  if (!chartsContainer) return;

  const surveyId = chartsContainer.dataset.surveyId || window.location.pathname.split('/').filter(Boolean).pop();

  function showMessage(message) {
    const col = document.createElement('div');
    col.className = 'col-12';
    const alert = document.createElement('div');
    alert.className = 'alert alert-info mb-0';
    alert.textContent = message;
    col.appendChild(alert);
    chartsContainer.appendChild(col);
  }

  $.get(`${baseUrl}survey-report-data/${urlPart(surveyId)}`)
    .done(function (data) {
      const questions = Array.isArray(data.happy_questions) ? data.happy_questions : [];
      const responses = Array.isArray(data.happy_question_response) ? data.happy_question_response : [];
      const userCount = Number(data.user_count) || 0;

      if (!questions.length) {
        showMessage('This survey has no questions yet.');
        return;
      }

      questions.forEach((question, index) => {
        const col = document.createElement('div');
        col.className = 'col-12 col-xxl-6 col-md-6';

        const card = document.createElement('div');
        card.className = 'card h-100';

        const cardHeader = document.createElement('div');
        cardHeader.className = 'card-header';
        const headerContent = document.createElement('div');
        headerContent.className = 'd-flex justify-content-between';
        const questionTitle = document.createElement('h5');
        questionTitle.className = 'mb-1';
        questionTitle.textContent = index + 1 + '. ' + (question.questions ?? '');
        headerContent.appendChild(questionTitle);
        cardHeader.appendChild(headerContent);

        const cardBody = document.createElement('div');
        cardBody.className = 'card-body';
        const chartDiv = document.createElement('div');
        cardBody.appendChild(chartDiv);

        card.appendChild(cardHeader);
        card.appendChild(cardBody);
        col.appendChild(card);
        chartsContainer.appendChild(col);

        // Answers are 1-based option numbers (answer 3 = option3). Count by option number
        // so an empty option in the middle does not shift the others.
        const countsByOption = OPTION_KEYS.map(() => 0);
        responses.forEach(response => {
          if (Number(response.question_id) !== Number(question.id)) return;
          const answer = Number(response.answer);
          if (Number.isInteger(answer) && answer >= 1 && answer <= OPTION_KEYS.length) {
            countsByOption[answer - 1]++;
          }
        });

        // Only the options this question has; ApexCharts renders labels as HTML, so escape them.
        const labels = [];
        const counts = [];
        const colors = [];
        OPTION_KEYS.forEach((key, i) => {
          if (question[key] === null || question[key] === undefined || question[key] === '') return;
          labels.push(escapeHtml(question[key]));
          counts.push(countsByOption[i]);
          colors.push(OPTION_COLORS[i]);
        });

        const chartConfig = {
          chart: {
            type: 'bar',
            height: 300,
            parentHeightOffset: 0,
            toolbar: { show: true }
          },
          series: [{ name: 'Response Count', data: counts }],
          plotOptions: {
            bar: {
              borderRadius: 10,
              barHeight: '60%',
              horizontal: index % 2 !== 0,
              distributed: true,
              startingShape: 'rounded',
              dataLabels: { position: 'center' }
            }
          },
          dataLabels: {
            enabled: true,
            style: {
              fontWeight: 500,
              fontSize: '0.9375rem',
              fontFamily: 'Inter'
            }
          },
          tooltip: {
            y: {
              formatter: function (val) {
                const percent = userCount > 0 ? (val / userCount) * 100 : 0;
                return val + ' responses (' + percent.toFixed(2) + '%)';
              }
            }
          },
          colors: colors,
          xaxis: {
            categories: labels,
            labels: { show: false }
          },
          yaxis: {
            labels: { show: false }
          },
          legend: {
            position: 'bottom',
            labels: { colors: headingColor }
          }
        };

        new ApexCharts(chartDiv, chartConfig).render();
      });
    })
    .fail(function (xhr) {
      showMessage('The report could not be loaded.');
      notifyError('Report not loaded', xhr);
    });
})();
