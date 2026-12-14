'use strict';

(function () {
  $.get(`${baseUrl}get-graph-data`, function (data) {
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
  
    var user_count =  data.user_count  
    var male = data.male;
    var other = data.other;
    var female = data.female;
    var notice_seen = data.notice_seen;
    var tips_seen = data.tips_seen;
    var training_seen = data.training_seen;
    var survey_seen = data.survey_seen;
    var happy_seen = data.happy_seen;
    var ticket_count = data.ticket_count;
    var resolved_ticket =  data.resolved_ticket;  
    var happy_questions = data.happy_questions;
    var happy_question_response = data.happy_question_response;
    // Sessions line chart
    // --------------------------------------------------------------------
    const sessionsChartEl = document.querySelector('#sessions'),
      sessionsChartConfig = {
          series: [{
          name: 'Gender',
          data: [male, female, other]
        }],
                    chart: {
          height: 120,
          type: 'bar',
                  toolbar: {
          show: true,
          export: {
            csv: {
              filename: undefined
            },
            svg: {
              filename: undefined  
            },
            png: {
              filename: undefined
            }
          }
        }
        },
        plotOptions: {
          bar: {
            borderRadius: 10,
            dataLabels: {
              position: 'top', // top, center, bottom
            },
          }
        },
        dataLabels: {
          enabled: true,
          formatter: function (val) {
            return val;
          },
          offsetY: -20,
          style: {
            fontSize: '12px',
            colors: ["#304758"]
          }
        },
        xaxis: {
          categories: ["Male", "Female", "Other"],
          position: 'bottom',
          axisBorder: {
            show: false
          },
          axisTicks: {
            show: false
          },
          labels: {
            useHTML: true, // Enable HTML in labels
            formatter: function (val) {
              return val;
            },
          },
          crosshairs: {
            fill: {
              type: 'gradient',
              gradient: {
                colorFrom: '#D8E3F0',
                colorTo: '#BED1E6',
                stops: [0, 100],
                opacityFrom: 0.4,
                opacityTo: 0.5,
              }
            }
          },
          tooltip: {
            enabled: true,
          }
        },
        yaxis: {
          axisBorder: {
            show: false
          },
          axisTicks: {
            show: false,
          },
          labels: {
            show: false,
            formatter: function (val) {
              return (val/user_count)*100 + "%";
            }
          }
        
        },
        tooltip: {
          y: {
            formatter: function (value) {
              return (value/((male + female + other) > 0 ? (male + female + other) : 1)*100).toFixed(2) + "%";
            }
          }
        },
    };
    if (typeof sessionsChartEl !== undefined && sessionsChartEl !== null) {
      // Override the global ApexCharts export options for this chart
      sessionsChartConfig.chart.toolbar.export.custom = [{
        text: 'Download PNG',
        onclick: function(chart, options) {
          chart.dataURI().then(({imgURI, blob}) => {
            const link = document.createElement('a');
            link.href = imgURI;
            link.download = 'Gender_Equality_Analytics_Chart.png';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
          });
        }
      }, {
        text: 'Download SVG', 
        onclick: function(chart, options) {
          chart.dataURI({type: 'svg'}).then(({imgURI, blob}) => {
            const link = document.createElement('a');
            link.href = imgURI;
            link.download = 'Gender_Equality_Analytics_Chart.svg';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
          });
        }
      }];
      
      const sessionsChart = new ApexCharts(sessionsChartEl, sessionsChartConfig);
      sessionsChart.render();
    }
  
    // Total Transactions Bar Chart
    // --------------------------------------------------------------------
    const totalTransactionChartEl = document.querySelector('#totalTransactionChart'),
      totalTransactionChartConfig = {
        chart: {
          height: 218,
          stacked: true,
          type: 'bar',
          parentHeightOffset: 0,
          toolbar: {
            show: false
          }
        },
        tooltip: {
          y: {
            formatter: function (val) {
              return Math.abs(val);
            }
          }
        },
        legend: { show: false },
        dataLabels: { enabled: false },
        colors: [config.colors.primary, config.colors.success],
        grid: {
          borderColor,
          xaxis: { lines: { show: true } },
          yaxis: { lines: { show: true } },
          padding: {
            top: -5,
            bottom: -25
          }
        },
        states: {
          hover: { filter: { type: 'none' } },
          active: { filter: { type: 'none' } }
        },
        plotOptions: {
          bar: {
            borderRadius: 5,
            barHeight: '30%',
            horizontal: true,
            endingShape: 'flat',
            startingShape: 'rounded'
          }
        },
        xaxis: {
          position: 'top',
          axisTicks: { show: false },
          axisBorder: { show: false },
          categories: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
          labels: {
            style: {
              colors: labelColor,
              fontSize: '13px',
              fontFamily: 'Inter'
            },
            formatter: function (val) {
              return Math.abs(Math.round(val));
            }
          }
        },
        yaxis: { labels: { show: false } },
        series: [
          {
            name: 'Last Week',
            data: [83, 153, 213, 279, 213, 153, 83]
          },
          {
            name: 'This Week',
            data: [-84, -156, -216, -282, -216, -156, -84]
          }
        ]
      };
    if (typeof totalTransactionChartEl !== undefined && totalTransactionChartEl !== null) {
      const totalTransactionChart = new ApexCharts(totalTransactionChartEl, totalTransactionChartConfig);
      totalTransactionChart.render();
    }
  
    // Performance Radar Chart
    // --------------------------------------------------------------------
    const performanceChartEl = document.querySelector('#performanceChart'),
      performanceChartConfig = {
        chart: {
          height: 247,
          type: 'radar',
          toolbar: {
            show: false
          }
        },
        legend: {
          show: true,
          markers: { offsetX: -5, height: 10, width: 10 },
          itemMargin: { horizontal: 16 },
          fontFamily: 'Inter',
          fontSize: '15px',
          labels: {
            colors: bodyColor,
            useSeriesColors: false
          }
        },
        plotOptions: {
          radar: {
            polygons: {
              strokeColors: borderColor,
              connectorColors: borderColor
            }
          }
        },
        yaxis: {
          show: false
        },
        series: [
          {
            name: 'Income',
            data: [70, 90, 80, 95, 75, 90]
          },
          {
            name: 'Net Worth',
            data: [110, 72, 62, 65, 100, 75]
          }
        ],
        colors: [config.colors.warning, config.colors.primary],
        xaxis: {
          categories: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
          labels: {
            show: true,
            style: {
              colors: [labelColor, labelColor, labelColor, labelColor, labelColor, labelColor],
              fontSize: '15px',
              fontFamily: 'Inter'
            }
          }
        },
        fill: {
          opacity: [1, 0.9]
        },
        stroke: {
          show: false,
          width: 0
        },
        markers: {
          size: 0
        },
        grid: {
          show: false,
          padding: {
            top: 0,
            bottom: -10
          }
        },
        responsive: [
          {
            breakpoint: 1398,
            options: {
              chart: {
                height: 287
              }
            }
          },
          {
            breakpoint: 1200,
            options: {
              chart: {
                height: 393
              }
            }
          }
        ]
      };
    if (typeof performanceChartEl !== undefined && performanceChartEl !== null) {
      const performanceChart = new ApexCharts(performanceChartEl, performanceChartConfig);
      performanceChart.render();
    }
  
    // Total Revenue
    // --------------------------------------------------------------------
    const totalRevenueEl = document.querySelector('#totalRevenue'),
      totalRevenueConfig = {
        chart: {
          height: 115,
          type: 'bar',
          distributed: true,
          parentHeightOffset: 0,
          toolbar: {
            show: false
          }
        },
        grid: {
          padding: {
            top: -20,
            left: -14,
            right: 0,
            bottom: -15
          },
          yaxis: {
            lines: { show: false }
          }
        },
        series: [
          {
            name: 'Earning',
            data: [120, 200, 150, 120]
          },
          {
            name: 'Expense',
            data: [72, 120, 50, 65]
          }
        ],
        legend: {
          show: false
        },
        tooltip: {
          enabled: false
        },
        dataLabels: {
          enabled: false
        },
        colors: [config.colors.primary, config.colors.warning],
        plotOptions: {
          bar: {
            borderRadius: 6,
            columnWidth: '48%',
            startingShape: 'rounded'
          }
        },
        states: {
          hover: {
            filter: {
              // type: 'none'
            }
          },
          active: {
            filter: {
              type: 'none'
            }
          }
        },
        xaxis: {
          labels: {
            show: false
          },
          axisTicks: {
            show: false
          },
          axisBorder: {
            show: false
          }
        },
        yaxis: {
          labels: {
            show: false
          }
        },
        responsive: [
          {
            breakpoint: 834,
            options: {
              plotOptions: {
                bar: {
                  borderRadius: 4
                }
              }
            }
          },
          {
            breakpoint: 768,
            options: {
              plotOptions: {
                bar: {
                  borderRadius: 8
                }
              }
            }
          },
          {
            breakpoint: 426,
            options: {
              plotOptions: {
                bar: {
                  borderRadius: 10
                }
              }
            }
          }
        ]
      };
    if (typeof totalRevenueEl !== undefined && totalRevenueEl !== null) {
      const totalRevenue = new ApexCharts(totalRevenueEl, totalRevenueConfig);
      totalRevenue.render();
    }
  
    // Overview Chart
    // --------------------------------------------------------------------
    const overviewChartEl = document.querySelector('#overviewChart'),
    overviewChartConfig = {
      chart: {
        height: 300,
        type: 'radialBar',
        // Remove sparkline or set enabled to false if you want to show the legend
        sparkline: {
          enabled: false
        }
      },
      plotOptions: {
        radialBar: {
          hollow: {
            size: '55%'
          },
          dataLabels: {
            name: {
              show: false
            },
            value: {
              show: true,
              offsetY: 5,
              fontWeight: 500,
              fontSize: '1rem',
              fontFamily: 'Inter',
              color: headingColor
            }
          },
          track: {
            background: config.colors_label.secondary
          }
        }
      },
      states: {
        hover: {
          filter: {
            type: 'none'
          }
        },
        active: {
          filter: {
            type: 'none'
          }
        }
      },
      stroke: {
        lineCap: 'round'
      },
      colors: [config.colors.primary],
      grid: {
        padding: {
          bottom: -15
        }
      },
      series: [64],
      labels: ['Progress'],
      legend: {
        show: true,
        position: 'bottom',
        horizontalAlign: 'center',
        labels: {
          colors: headingColor
        },
        markers: {
          width: 10,
          height: 10,
          radius: 5
        }
      }
    };
    if (typeof overviewChartEl !== undefined && overviewChartEl !== null) {
      const overviewChart = new ApexCharts(overviewChartEl, overviewChartConfig);
      overviewChart.render();
    }
  
    var noticeatt = (notice_seen / user_count * 100).toFixed(2);
    var happy_att = (happy_seen / user_count * 100).toFixed(2);
    var seen_survey = (survey_seen / user_count * 100).toFixed(2);
    var unseen_survey = (100 - seen_survey).toFixed(2);


  const overviewChartAnouncement = document.querySelector('#overviewChartAnouncement');

  const overviewChartAnouncementConfig = {
    series: [notice_seen, user_count - notice_seen],
    chart: {
      width: 320,
      type: 'pie',
      toolbar: {
        show: true,
        export: {
          csv: {
            filename: undefined
          },
          svg: {
            filename: undefined
          },
          png: {
            filename: undefined
          }
        }
      }
    },
    labels: ['Read', 'Unread'],
    colors: ['#00E396', '#FF4560'], // Set colors based on theme
    legend: {
      position: 'bottom',
      labels: {
        colors: headingColor
      }
    },
    dataLabels: {
      enabled: true,
      formatter: function (val, opts) {
        return Math.round(user_count * val / 100); // Display the raw number instead of percentage
      }
    },
    tooltip: {
      x: {
        formatter: function (val, opts) {
          // Show full option text in tooltip
          return opts.w.globals.labels[opts.dataPointIndex];
        }
      },
      y: {
        formatter: function (val) {
          return val + ' responses (' + (val / user_count * 100).toFixed(2) + "%)"; 
        }
      }
    }
  };
  // Initialize chart
  if (typeof overviewChartAnouncement !== undefined && overviewChartAnouncement !== null) {
    // Override the export options for this chart
    overviewChartAnouncementConfig.chart.toolbar.export.custom = [{
      text: 'Download PNG',
      onclick: function(chart, options) {
        chart.dataURI().then(({imgURI, blob}) => {
          const link = document.createElement('a');
          link.href = imgURI;
          link.download = 'Notice_Analytics_Chart.png';
          document.body.appendChild(link);
          link.click();
          document.body.removeChild(link);
        });
      }
    }, {
      text: 'Download SVG',
      onclick: function(chart, options) {
        chart.dataURI({type: 'svg'}).then(({imgURI, blob}) => {
          const link = document.createElement('a');
          link.href = imgURI;
          link.download = 'Notice_Analytics_Chart.svg';
          document.body.appendChild(link);
          link.click();
          document.body.removeChild(link);
        });
      }
    }];
    
    const AnouncementOverviewChart = new ApexCharts(overviewChartAnouncement, overviewChartAnouncementConfig);
    AnouncementOverviewChart.render();
  }

  
    var tipseatt = (tips_seen / user_count * 100).toFixed(2);
    const overviewChartTips = document.querySelector('#overviewChartTips'),
    overviewChartTipsConfig = {
      chart: {
        height: 300,
        type: 'radialBar',
        // Remove sparkline or set enabled to false if you want to show the legend
        sparkline: {
          enabled: false
        },
        toolbar: {
          show: true,
          export: {
            csv: {
              filename: undefined
            },
            svg: {
              filename: undefined
            },
            png: {
              filename: undefined
            }
          }
        }
      },
      plotOptions: {
        radialBar: {
          hollow: {
            size: '55%'
          },
          dataLabels: {
            name: {
              show: false
            },
            value: {
              show: true,
              offsetY: 5,
              fontWeight: 500,
              fontSize: '1rem',
              fontFamily: 'Inter',
              color: headingColor
            }
          },
          track: {
            background: config.colors_label.secondary
          }
        }
      },
      states: {
        hover: {
          filter: {
            type: 'none'
          }
        },
        active: {
          filter: {
            type: 'none'
          }
        }
      },
      stroke: {
        lineCap: 'round'
      },
      colors: [config.colors.success],
      grid: {
        padding: {
          bottom: -15
        }
      },
      series: [tipseatt],
      labels: ['Learnt'],
      legend: {
        show: true,
        position: 'bottom',
        horizontalAlign: 'center',
        labels: {
          colors: headingColor
        },
        markers: {
          width: 10,
          height: 10,
          radius: 5
        }
      }
    };
    
    if (typeof overviewChartTips !== undefined && overviewChartTips !== null) {
      // Override the export options for this chart
      overviewChartTipsConfig.chart.toolbar.export.custom = [{
        text: 'Download PNG',
        onclick: function(chart, options) {
          chart.dataURI().then(({imgURI, blob}) => {
            const link = document.createElement('a');
            link.href = imgURI;
            link.download = 'Tips_Analytics_Chart.png';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
          });
        }
      }, {
        text: 'Download SVG',
        onclick: function(chart, options) {
          chart.dataURI({type: 'svg'}).then(({imgURI, blob}) => {
            const link = document.createElement('a');
            link.href = imgURI;
            link.download = 'Tips_Analytics_Chart.svg';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
          });
        }
      }];
      
      const TipsOverviewChart = new ApexCharts(overviewChartTips, overviewChartTipsConfig);
      TipsOverviewChart.render();
    }
  
    
    const overviewChartQuiz = document.querySelector('#overviewChartQuiz'),
  
    overviewChartQuizConfig = {
      series: [survey_seen, user_count - seen_survey],
      chart: {
      width: 320,
      type: 'pie',
      toolbar: {
        show: true,
        export: {
          csv: {
            filename: undefined
          },
          svg: {
            filename: undefined
          },
          png: {
            filename: undefined
          }
        }
      }
    },
    labels: ['Participated', 'Not Participated'],
    colors: ['#00E396', '#FF4560'], 
    legend: {
      position: 'bottom',
      labels: {
        colors: headingColor
      }
    },
    dataLabels: {
      enabled: true,
      formatter: function (val, opts) {
        return Math.round(user_count * val / 100); // Display the raw number instead of percentage
      }
    },
    tooltip: {
      x: {
        formatter: function (val, opts) {
          // Show full option text in tooltip
          return opts.w.globals.labels[opts.dataPointIndex];
        }
      },
      y: {
        formatter: function (val) {
          return val + ' responses (' + (val / user_count * 100).toFixed(2) + "%)"; 
        }
      }
    },
    responsive: [{
      breakpoint: 480,
      options: {
        chart: {
          width: 200
        },
        legend: {
          position: 'bottom',
          labels: {
            colors: headingColor
          }
        }
      }
    }]
    };
    if (typeof overviewChartQuiz !== undefined && overviewChartQuiz !== null) {
      // Override the export options for this chart
      overviewChartQuizConfig.chart.toolbar.export.custom = [{
        text: 'Download PNG',
        onclick: function(chart, options) {
          chart.dataURI().then(({imgURI, blob}) => {
            const link = document.createElement('a');
            link.href = imgURI;
            link.download = 'Quiz_Learn_Analytics_Chart.png';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
          });
        }
      }, {
        text: 'Download SVG',
        onclick: function(chart, options) {
          chart.dataURI({type: 'svg'}).then(({imgURI, blob}) => {
            const link = document.createElement('a');
            link.href = imgURI;
            link.download = 'Quiz_Learn_Analytics_Chart.svg';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
          });
        }
      }];
      
      const QuizOverviewChart = new ApexCharts(overviewChartQuiz, overviewChartQuizConfig);
      QuizOverviewChart.render();
    }
  
    const overviewChartSatisfactory = document.querySelector('#overviewChartSatisfactory'),
      overviewChartSatisfactoryConfig = {
        series: [happy_seen, user_count - happy_seen],
        chart: {
            width: 380,
            type: 'polarArea',
            toolbar: {
              show: true,
              export: {
                csv: {
                  filename: undefined
                },
                svg: {
                  filename: undefined
                },
                png: {
                  filename: undefined
                }
              }
            }
        },
        labels: ['Participated', 'Not Participated'],
        dataLabels: {
            enabled: true, 
            formatter: function (val) {
                return Math.round(val * user_count / 100); 
            },
            style: {
                colors: ["black"]
            }
        },
        stroke: {
            width: 1,
            colors: ['red', 'green'] 
        },
        yaxis: {
            show: false
        },
        legend: {
            position: 'bottom',
            labels: {
              colors: ['red', 'green'],  // Colors for the legend text
          }
        },
        tooltip: {
          x: {
            formatter: function (val, opts) {
              // Show full option text in tooltip
              return opts.w.globals.labels[opts.dataPointIndex];
            }
          },
          y: {
            formatter: function (val) {
              return val + ' responses (' + (val / user_count * 100).toFixed(2) + "%)"; 
            }
          }
        },
    };
    if (typeof overviewChartSatisfactory !== undefined && overviewChartSatisfactory !== null) {
      // Override the export options for this chart
      overviewChartSatisfactoryConfig.chart.toolbar.export.custom = [{
        text: 'Download PNG',
        onclick: function(chart, options) {
          chart.dataURI().then(({imgURI, blob}) => {
            const link = document.createElement('a');
            link.href = imgURI;
            link.download = 'Satisfactory_Survey_Analytics_Chart.png';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
          });
        }
      }, {
        text: 'Download SVG',
        onclick: function(chart, options) {
          chart.dataURI({type: 'svg'}).then(({imgURI, blob}) => {
            const link = document.createElement('a');
            link.href = imgURI;
            link.download = 'Satisfactory_Survey_Analytics_Chart.svg';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
          });
        }
      }];
      
      const SatisfactoryOverviewChart = new ApexCharts(overviewChartSatisfactory, overviewChartSatisfactoryConfig);
      SatisfactoryOverviewChart.render();
    }
  
    // Sales Country Bar Chart
    // --------------------------------------------------------------------
    const salesCountryChartEl = document.querySelector('#salesCountryChart'),
      salesCountryChartConfig = {
        chart: {
          type: 'bar',
          height: 300,
          parentHeightOffset: 0,
          toolbar: {
            show: false
          }
        },
        series: [
          {
            name: 'Sales',
            data: [17165, 13850, 12375]
          }
        ],
        plotOptions: {
          bar: {
            borderRadius: 10,
            barHeight: '60%',
            horizontal: true,
            distributed: true,
            startingShape: 'rounded',
            dataLabels: {
              position: 'bottom'
            }
          }
        },
        dataLabels: {
          enabled: true,
          textAnchor: 'start',
          offsetY: 8,
          offsetX: 11,
          style: {
            fontWeight: 500,
            fontSize: '0.9375rem',
            fontFamily: 'Inter'
          }
        },
        tooltip: {
          enabled: false
        },
        legend: {
          show: false
        },
        colors: [
          config.colors.primary,
          config.colors.success,
          config.colors.warning,
          config.colors.info,
          config.colors.danger
        ],
        grid: {
          strokeDashArray: 8,
          borderColor,
          xaxis: { lines: { show: true } },
          yaxis: { lines: { show: false } },
          padding: {
            top: -18,
            left: 21,
            right: 33,
            bottom: 10
          }
        },
        xaxis: {
          categories: ['US', 'IN', 'JA'],
          labels: {
            formatter: function (val) {
              return Number(val / 1000) + 'K';
            },
            style: {
              fontSize: '13px',
              colors: labelColor,
              fontFamily: 'Inter'
            }
          },
          axisBorder: {
            show: false
          },
          axisTicks: {
            show: false
          }
        },
        yaxis: {
          labels: {
            style: {
              fontWeight: 500,
              fontSize: '0.9375rem',
              colors: headingColor,
              fontFamily: 'Inter'
            }
          }
        },
        states: {
          hover: {
            filter: {
              type: 'none'
            }
          },
          active: {
            filter: {
              type: 'none'
            }
          }
        }
      };
    if (typeof salesCountryChartEl !== undefined && salesCountryChartEl !== null) {
      const salesCountryChart = new ApexCharts(salesCountryChartEl, salesCountryChartConfig);
      salesCountryChart.render();
    }
    const salesCountryChartElGrievances = document.querySelector('#salesCountryChartGrievances'),
    salesCountryChartConfigGrievances = {
      chart: {
        type: 'bar',
        height: 300,
        parentHeightOffset: 0,
        toolbar: {
          show: true,
          export: {
            csv: {
              filename: undefined
            },
            svg: {
              filename: undefined
            },
            png: {
              filename: undefined
            }
          }
        }
      },
      series: [
        {
          name: 'Grievancee',
          data: [ticket_count, ticket_count - resolved_ticket, resolved_ticket]
        }
      ],
      plotOptions: {
        bar: {
          borderRadius: 10,
          barHeight: '60%',
          horizontal: false,
          distributed: true,
          startingShape: 'rounded',
          dataLabels: {
            position: 'center'
          }
        }
      },
      dataLabels: {
        enabled: true,
        textAnchor: 'start',
        offsetY: 8,
        offsetX: 11,
        style: {
          fontWeight: 500,
          fontSize: '0.9375rem',
          fontFamily: 'Inter'
        },
        offsetY: 0,  // Vertically center the data label
        offsetX: 0,  // Horizontally center the data label
        textAnchor: 'middle' // Set anchor to middle for centering
      },
      tooltip: {
        x: {
          formatter: function (val, opts) {
            // Show full option text in tooltip
            return opts.w.globals.labels[opts.dataPointIndex];
          }
        },
        y: {
          formatter: function (val) {
            return val + ' grievances (' + (val / ticket_count * 100).toFixed(2) + "%)"; 
          }
        }
      },
      colors: [
        '#515753', 
        '#ffee00', 
        '#2bff00' 
      ],
      xaxis: {
        categories: ['Total', 'Open', 'Closed'],
        labels: {
          formatter: function (val) {
            return "";
          },
          style: {
            fontSize: '13px',
            colors: [
              '#515753', 
              '#ffee00', 
              '#2bff00'  
            ],
            fontFamily: 'Inter'
          }
        }
      },
      yaxis: {
        categories: ['Total', 'Open', 'Closed'],
        labels: {
          formatter: function (val) {
            return val;
          },
          style: {
            fontSize: '13px',
            colors: [
              headingColor
            ],
            fontFamily: 'Inter'
          }
        }
      },
      legend: {
        position: 'bottom',
        labels: {
          colors: headingColor
        }
      },
    };
    

  if (typeof salesCountryChartElGrievances !== undefined && salesCountryChartElGrievances !== null) {
    // Override the export options for this chart
    salesCountryChartConfigGrievances.chart.toolbar.export.custom = [{
      text: 'Download PNG',
      onclick: function(chart, options) {
        chart.dataURI().then(({imgURI, blob}) => {
          const link = document.createElement('a');
          link.href = imgURI;
          link.download = 'Grievances_Analytics_Chart.png';
          document.body.appendChild(link);
          link.click();
          document.body.removeChild(link);
        });
      }
    }, {
      text: 'Download SVG',
      onclick: function(chart, options) {
        chart.dataURI({type: 'svg'}).then(({imgURI, blob}) => {
          const link = document.createElement('a');
          link.href = imgURI;
          link.download = 'Grievances_Analytics_Chart.svg';
          document.body.appendChild(link);
          link.click();
          document.body.removeChild(link);
        });
      }
    }];
    
    const salesCountryChartGrievances = new ApexCharts(salesCountryChartElGrievances, salesCountryChartConfigGrievances);
    salesCountryChartGrievances.render();
  }
  
  var trainingatt = (training_seen / user_count * 100).toFixed(2);
  const salesCountryChartElTraining = document.querySelector('#salesCountryChartTraining'),
  salesCountryChartConfigTraining = {
    chart: {
      type: 'bar',
      height: 300,
      parentHeightOffset: 0,
              toolbar: {
          show: true,
          export: {
            csv: {
              filename: undefined
            },
            svg: {
              filename: undefined
            },
            png: {
              filename: undefined
            }
          }
        }
    },
    series: [
      {
        name: 'Training',
        data: [training_seen, user_count - training_seen]
      }
    ],
    plotOptions: {
      bar: {
        borderRadius: 10,
        barHeight: '60%',
        horizontal: true,
        distributed: true,
        startingShape: 'rounded',
        dataLabels: {
          position: 'center'
        }
      }
    },
    dataLabels: {
      enabled: true,
      textAnchor: 'start',
      offsetY: 8,
      offsetX: 11,
      style: {
        fontWeight: 5000,
        fontSize: '0.9375rem',
        fontFamily: 'Inter'
      }
    },
    tooltip: {
      x: {
        formatter: function (val, opts) {
          // Show full option text in tooltip
          return opts.w.globals.labels[opts.dataPointIndex];
        }
      },
      y: {
        formatter: function (val) {
          return val + ' responses (' + (val / user_count * 100).toFixed(2) + "%)"; 
        }
      }
    },
    colors: [
      config.colors.success,
      config.colors.danger,
      config.colors.warning,
      config.colors.primary,
      config.colors.info
    ],
    xaxis: {
      categories: ['Participated', 'Pending'],
      labels: {
        formatter: function (val) {
          return val;
        },
        style: {
          fontSize: '13px',
          colors: [headingColor],
          fontFamily: 'Inter'
        },
      },
    },
    yaxis: {
      categories: ['Participated', 'Pending'],
      labels: {
        formatter: function (val) {
          return "";
        },
        style: {
          fontSize: '13px',
          colors: headingColor,
          fontFamily: 'Inter'
        },
      },
    },
    legend: {
      position: 'bottom',
      labels: {
        colors: headingColor
      }
    },
  };
  
  if (typeof salesCountryChartElTraining !== undefined && salesCountryChartElTraining !== null) {
    // Override the export options for this chart
    salesCountryChartConfigTraining.chart.toolbar.export.custom = [{
      text: 'Download PNG',
      onclick: function(chart, options) {
        chart.dataURI().then(({imgURI, blob}) => {
          const link = document.createElement('a');
          link.href = imgURI;
          link.download = 'Training_Analytics_Chart.png';
          document.body.appendChild(link);
          link.click();
          document.body.removeChild(link);
        });
      }
    }, {
      text: 'Download SVG',
      onclick: function(chart, options) {
        chart.dataURI({type: 'svg'}).then(({imgURI, blob}) => {
          const link = document.createElement('a');
          link.href = imgURI;
          link.download = 'Training_Analytics_Chart.svg';
          document.body.appendChild(link);
          link.click();
          document.body.removeChild(link);
        });
      }
    }];
    
    const salesCountryChartTraining = new ApexCharts(salesCountryChartElTraining, salesCountryChartConfigTraining);
    salesCountryChartTraining.render();
  }
    // Weekly Sales Line Chart
    // --------------------------------------------------------------------
    const weeklySalesEl = document.querySelector('#weeklySalesChart'),
      weeklySalesConfig = {
        chart: {
          stacked: true,
          type: 'line',
          height: 261,
          parentHeightOffset: 0,
          toolbar: {
            show: false
          }
        },
        tooltip: { enabled: false },
        series: [
          {
            type: 'column',
            name: 'Earning',
            data: [90, 52, 67, 45, 75, 55, 48]
          },
          {
            type: 'column',
            name: 'Expense',
            data: [-53, -29, -67, -84, -60, -40, -77]
          },
          {
            type: 'line',
            name: 'Expense',
            data: [73, 20, 50, -20, 58, 15, 31]
          }
        ],
        plotOptions: {
          bar: {
            borderRadius: 8,
            columnWidth: '57%',
            endingShape: 'flat',
            startingShape: 'rounded'
          }
        },
        markers: {
          size: 4,
          strokeWidth: 3,
          fillOpacity: 1,
          strokeOpacity: 1,
          colors: [cardColor],
          strokeColors: config.colors.warning
        },
        stroke: {
          curve: 'smooth',
          width: [0, 0, 3],
          colors: [config.colors.warning]
        },
        dataLabels: {
          enabled: false
        },
        legend: {
          show: false
        },
        colors: [config.colors.primary, config.colors_label.primary],
        grid: {
          yaxis: { lines: { show: false } },
          padding: {
            top: -28,
            left: -6,
            right: -8,
            bottom: -5
          }
        },
        xaxis: {
          axisTicks: { show: false },
          axisBorder: { show: false },
          categories: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul'],
          labels: {
            style: {
              colors: labelColor,
              fontFamily: 'Inter',
              fontSize: '13px'
            }
          }
        },
        yaxis: {
          max: 100,
          min: -100,
          show: false
        },
        states: {
          hover: {
            filter: {
              type: 'none'
            }
          },
          active: {
            filter: {
              type: 'none'
            }
          }
        }
      };
    if (typeof weeklySalesEl !== undefined && weeklySalesEl !== null) {
      const weeklySales = new ApexCharts(weeklySalesEl, weeklySalesConfig);
      weeklySales.render();
    }
  
    happy_questions.map((question, index)=>{
      // Get the actual options from the question
      var options = [];
      var array = [];
      
      // Add options that exist (not null or empty)
      if (question.option1) {
        options.push(question.option1);
        array.push(0);
      }
      if (question.option2) {
        options.push(question.option2);
        array.push(0);
      }
      if (question.option3) {
        options.push(question.option3);
        array.push(0);
      }
      if (question.option4) {
        options.push(question.option4);
        array.push(0);
      }
      if (question.option5) {
        options.push(question.option5);
        array.push(0);
      }
      
      // Count responses for each option
      happy_question_response.map((response)=>{
        console.log('id',  question.id)
        if(response.question_id == question.id){
          // Adjust index based on available options
          var optionIndex = response.answer - 1;
          if (optionIndex < array.length) {
            array[optionIndex]++;
          }
        }
      })
      
      // Generate colors based on number of options
      var colors = ['#03f557', '#78f503', '#edf503', '#f5ba03', '#f51503'];
      var chartColors = colors.slice(0, array.length);
      
      if(index % 2){
        const visitsByDayChartEl = document.querySelector('#visitsByDayChart'+question.id),
        visitsByDayChartConfig = {
          chart: {
            type: 'bar',
            height: 300,
            parentHeightOffset: 0,
            toolbar: {
              show: true,
              export: {
                csv: {
                  filename: undefined
                },
                svg: {
                  filename: undefined
                },
                png: {
                  filename: undefined
                }
              }
            }
          },
          series: [
            {
              name: 'Response Count',
              data: array
            }
          ],
          plotOptions: {
            bar: {
              borderRadius: 10,
              barHeight: '60%',
              horizontal: false,
              distributed: true,
              startingShape: 'rounded',
              dataLabels: {
                position: 'center'
              }
            }
          },
          dataLabels: {
            enabled: true,
            textAnchor: 'start',
            offsetY: 8,
            offsetX: 11,
            style: {
              fontWeight: 5000,
              fontSize: '0.9375rem',
              fontFamily: 'Inter'
            }
          },
          tooltip: {
            x: {
              formatter: function (val, opts) {
                // Show full option text in tooltip
                return opts.w.globals.labels[opts.dataPointIndex];
              }
            },
            y: {
              formatter: function (val) {
                return val + ' responses (' + (val / user_count * 100).toFixed(2) + "%)"; 
              }
            }
          },
          colors: chartColors,
          xaxis: {
            categories: options,
            labels: {
              show: false
            },
          },
          yaxis: {
            categories: options,
            labels: {
              show: false
            },
          },
          legend: {
            position: 'bottom',
            labels: {
              colors: headingColor,
            }
          },
        };
        // Override the export options for this chart
        visitsByDayChartConfig.chart.toolbar.export.custom = [{
          text: 'Download PNG',
          onclick: function(chart, options) {
            chart.dataURI().then(({imgURI, blob}) => {
              const link = document.createElement('a');
              link.href = imgURI;
              link.download = 'Satisfactory_Survey_Question_' + question.id + '_Chart.png';
              document.body.appendChild(link);
              link.click();
              document.body.removeChild(link);
            });
          }
        }, {
          text: 'Download SVG',
          onclick: function(chart, options) {
            chart.dataURI({type: 'svg'}).then(({imgURI, blob}) => {
              const link = document.createElement('a');
              link.href = imgURI;
              link.download = 'Satisfactory_Survey_Question_' + question.id + '_Chart.svg';
              document.body.appendChild(link);
              link.click();
              document.body.removeChild(link);
            });
          }
        }];
        
        if (typeof visitsByDayChartEl !== undefined && visitsByDayChartEl !== null) {
          const visitsByDayChart = new ApexCharts(visitsByDayChartEl, visitsByDayChartConfig);
          visitsByDayChart.render();
        }
      }else{
        const visitsByDayChartEl = document.querySelector('#visitsByDayChart'+question.id),
        visitsByDayChartConfig = {
          chart: {
            type: 'bar',
            height: 300,
            parentHeightOffset: 0,
            toolbar: {
              show: true,
              export: {
                csv: {
                  filename: undefined
                },
                svg: {
                  filename: undefined
                },
                png: {
                  filename: undefined
                }
              }
            }
          },
          series: [
            {
              name: 'Response Count',
              data: array
            }
          ],
          plotOptions: {
            bar: {
              borderRadius: 10,
              barHeight: '60%',
              horizontal: true,
              distributed: true,
              startingShape: 'rounded',
              dataLabels: {
                position: 'center'
              }
            }
          },
          dataLabels: {
            enabled: true,
            textAnchor: 'start',
            offsetY: 8,
            offsetX: 11,
            style: {
              fontWeight: 5000,
              fontSize: '0.9375rem',
              fontFamily: 'Inter'
            }
          },
          tooltip: {
            x: {
              formatter: function (val, opts) {
                // Show full option text in tooltip
                return opts.w.globals.labels[opts.dataPointIndex];
              }
            },
            y: {
              formatter: function (val) {
                return val + ' responses (' + (val / user_count * 100).toFixed(2) + "%)"; 
              }
            }
          },
          colors: chartColors,
          xaxis: {
            categories: options,
            labels: {
              show: false
            },
          },
          yaxis: {
            categories: options,
            labels: {
              show: false
            },
          },
          legend: {
            position: 'bottom',
            labels: {
              colors: headingColor,
            }
          },
        };
        // Override the export options for this chart
        visitsByDayChartConfig.chart.toolbar.export.custom = [{
          text: 'Download PNG',
          onclick: function(chart, options) {
            chart.dataURI().then(({imgURI, blob}) => {
              const link = document.createElement('a');
              link.href = imgURI;
              link.download = 'Satisfactory_Survey_Question_' + question.id + '_Chart.png';
              document.body.appendChild(link);
              link.click();
              document.body.removeChild(link);
            });
          }
        }, {
          text: 'Download SVG',
          onclick: function(chart, options) {
            chart.dataURI({type: 'svg'}).then(({imgURI, blob}) => {
              const link = document.createElement('a');
              link.href = imgURI;
              link.download = 'Satisfactory_Survey_Question_' + question.id + '_Chart.svg';
              document.body.appendChild(link);
              link.click();
              document.body.removeChild(link);
            });
          }
        }];
        
        if (typeof visitsByDayChartEl !== undefined && visitsByDayChartEl !== null) {
          const visitsByDayChart = new ApexCharts(visitsByDayChartEl, visitsByDayChartConfig);
          visitsByDayChart.render();
        }
      }
    })
  });
  
})();
