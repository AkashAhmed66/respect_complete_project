'use strict';

(function () {
  let cardColor, labelColor, headingColor, borderColor, bodyColor;

  if (isDarkStyle) {
    cardColor = config.colors_dark.cardColor;
    labelColor = config.colors_dark.textMuted;
    headingColor = config.colors_dark.headingColor;
    borderColor = config.colors_dark.borderColor;
    bodyColor = config.colors_dark.bodyColor;
  } else {
    cardColor = config.colors.cardColor;
    labelColor = config.colors.textMuted;
    headingColor = config.colors.headingColor;
    borderColor = config.colors.borderColor;
    bodyColor = config.colors.bodyColor;
  }

  const surveyId = window.location.pathname.split('/').pop();
  
  $.get(`${baseUrl}survey-report-data/${surveyId}`, function (data) {
    const { happy_questions, happy_question_response, user_count } = data;
    const chartsContainer = document.getElementById('charts-container');

    happy_questions.map((question, index) => {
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
      questionTitle.textContent = (index + 1) + '. ' + question.questions;
      headerContent.appendChild(questionTitle);
      cardHeader.appendChild(headerContent);
      
      const cardBody = document.createElement('div');
      cardBody.className = 'card-body';
      const chartDiv = document.createElement('div');
      const chartId = `chartForQuestion${question.id}`;
      chartDiv.id = chartId;
      cardBody.appendChild(chartDiv);

      card.appendChild(cardHeader);
      card.appendChild(cardBody);
      col.appendChild(card);
      chartsContainer.appendChild(col);

      // Chart generation logic starts here
      var options = [];
      var array = [];
      
      if (question.option1) { options.push(question.option1); array.push(0); }
      if (question.option2) { options.push(question.option2); array.push(0); }
      if (question.option3) { options.push(question.option3); array.push(0); }
      if (question.option4) { options.push(question.option4); array.push(0); }
      if (question.option5) { options.push(question.option5); array.push(0); }
      
      happy_question_response.forEach(response => {
        if(response.question_id == question.id){
          var optionIndex = response.answer - 1;
          if (optionIndex >= 0 && optionIndex < array.length) {
            array[optionIndex]++;
          }
        }
      });
      
      var colors = ['#4CAF50', '#9ee81eff', '#FFEB3B', '#FF9800', '#F44336 '];
      var chartColors = colors.slice(0, array.length);
      
      const chartConfig = {
        chart: {
          type: 'bar',
          height: 300,
          parentHeightOffset: 0,
          toolbar: { show: true }
        },
        series: [{ name: 'Response Count', data: array }],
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
            fontWeight: 5000,
            fontSize: '0.9375rem',
            fontFamily: 'Inter'
          }
        },
        tooltip: {
          y: {
            formatter: function (val) {
              return val + ' responses (' + (val / user_count * 100).toFixed(2) + '%)';
            }
          }
        },
        colors: chartColors,
        xaxis: {
          categories: options,
          labels: { show: false }
        },
        yaxis: {
          labels: { show: false }
        },
        legend: {
          position: 'bottom',
          labels: { colors: headingColor }
        },
      };

      const chart = new ApexCharts(document.querySelector(`#${chartId}`), chartConfig);
      chart.render();
    });
  });
})(); 