'use strict';

/** part / whole, or 0 when there is nothing to divide by. */
function ratio(part, whole) {
  return whole > 0 ? part / whole : 0;
}

(function () {
  (function (data) {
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
              return (ratio(val, user_count)) * 100 + "%";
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

  
    var noticeatt = (ratio(notice_seen, user_count) * 100).toFixed(2);
    var happy_att = (ratio(happy_seen, user_count) * 100).toFixed(2);
    var seen_survey = (ratio(survey_seen, user_count) * 100).toFixed(2);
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
          return val + ' responses (' + (ratio(val, user_count) * 100).toFixed(2) + "%)"; 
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

  
    var tipseatt = (ratio(tips_seen, user_count) * 100).toFixed(2);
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
      series: [survey_seen, user_count - survey_seen],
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
          return val + ' responses (' + (ratio(val, user_count) * 100).toFixed(2) + "%)"; 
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
              return val + ' responses (' + (ratio(val, user_count) * 100).toFixed(2) + "%)"; 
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
            return val + ' grievances (' + (ratio(val, ticket_count) * 100).toFixed(2) + "%)"; 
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
  
  var trainingatt = (ratio(training_seen, user_count) * 100).toFixed(2);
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
          return val + ' responses (' + (ratio(val, user_count) * 100).toFixed(2) + "%)"; 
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
  })(window.dashboardData || {});

})();
