/**
 * Questions of one quiz (Quiz & Learn): list, add, edit and delete.
 */

'use strict';

import { exportAllRows } from './datatable-export-all';
import {
  escapeHtml,
  urlPart,
  canManage,
  setupAjax,
  notifySuccess,
  notifyError,
  confirmDelete,
  setBusy,
  exportCellText
} from './shared/dashboard';

$(function () {
  const dt_user_table = $('.datatables-users'),
    offCanvasForm = $('#offcanvasAddUser'),
    form = document.getElementById('addNewQuestionForm'),
    manage = canManage(dt_user_table);
  let dt_user;

  setupAjax();

  // Plain text cell: escaped, '-' when empty.
  const text = data => (data === null || data === undefined || data === '' ? '-' : escapeHtml(data));

  const exportButton = (extend, label, icon) => ({
    extend: extend,
    action: exportAllRows,
    title: 'Quiz Questions',
    text: `<i class="${icon} me-1"></i>${label}`,
    className: 'dropdown-item',
    exportOptions: {
      columns: [1, 2, 3, 4, 5, 6, 7],
      format: { body: inner => exportCellText(inner) }
    }
  });

  const buttons = [
    {
      extend: 'collection',
      className: 'btn btn-outline-secondary dropdown-toggle waves-effect waves-light',
      text: '<i class="ri-upload-2-line ri-16px me-2"></i><span class="d-none d-sm-inline-block">Export </span>',
      buttons: [
        exportButton('csv', 'Csv', 'ri-file-text-line'),
        exportButton('excel', 'Excel', 'ri-file-excel-line'),
        exportButton('pdf', 'Pdf', 'ri-file-pdf-line')
      ]
    }
  ];
  if (manage) {
    buttons.push({
      text: '<i class="ri-add-line ri-16px me-0 me-sm-2 align-baseline"></i><span class="d-none d-sm-inline-block">Add New Question</span>',
      className: 'add-new btn btn-primary waves-effect waves-light',
      attr: {
        'data-bs-toggle': 'offcanvas',
        'data-bs-target': '#offcanvasAddUser'
      }
    });
  }

  // Questions datatable
  if (dt_user_table.length) {
    const surveyId = dt_user_table.attr('data-survey-id') || $('#survey_id').val();
    dt_user = dt_user_table.DataTable({
      processing: true,
      serverSide: true,
      ajax: {
        url: baseUrl + 'question-list/' + urlPart(surveyId)
      },
      columns: [
        // columns according to JSON
        { data: 'sl' },
        { data: 'questions' },
        { data: 'option1' },
        { data: 'option2' },
        { data: 'option3' },
        { data: 'option4' },
        { data: 'surveyId' },
        { data: 'answer' },
        { data: 'Actions' }
      ],

      columnDefs: [
        { defaultContent: '-', targets: '_all' },
        {
          // Serial number
          targets: 0,
          searchable: false,
          orderable: false,
          render: text
        },
        {
          targets: [1, 2, 3, 4, 5],
          render: text
        },
        {
          // Not sortable on the server
          targets: [6, 7],
          orderable: false,
          render: text
        },
        {
          // Actions
          targets: -1,
          title: 'Actions',
          searchable: false,
          orderable: false,
          visible: manage,
          render: function (data, type, full) {
            if (!manage) return '';
            const id = escapeHtml(full.id);
            return (
              '<div class="d-flex align-items-center gap-50">' +
              `<button class="btn btn-sm btn-icon edit-record btn-text-secondary rounded-pill waves-effect" data-id="${id}" data-bs-toggle="offcanvas" data-bs-target="#offcanvasAddUser" title="Edit"><i class="ri-edit-box-line ri-20px"></i></button>` +
              `<button class="btn btn-sm btn-icon delete-record btn-text-secondary rounded-pill waves-effect" data-id="${id}" title="Delete"><i class="ri-delete-bin-7-line ri-20px"></i></button>` +
              '</div>'
            );
          }
        }
      ],
      // Server default: newest first
      order: [],
      dom:
        '<"card-header d-flex rounded-0 flex-wrap align-items-center justify-content-between gap-3 py-3"' +
        '<"dt-search flex-grow-1"f>' +
        '<"dt-action-buttons d-flex flex-wrap align-items-center justify-content-md-end gap-2"lB>' +
        '>t' +
        '<"row mx-1"' +
        '<"col-sm-12 col-md-6"i>' +
        '<"col-sm-12 col-md-6"p>' +
        '>',
      pageLength: 20,
      lengthMenu: [7, 10, 20, 50, 70, 100], //for length of menu
      language: {
        sLengthMenu: '_MENU_',
        search: '',
        searchPlaceholder: 'Search',
        info: 'Displaying _START_ to _END_ of _TOTAL_ entries'
      },
      // Buttons with Dropdown
      buttons: buttons,
      // For responsive popup
      responsive: {
        details: {
          display: $.fn.dataTable.Responsive.display.modal({
            header: function (row) {
              const data = row.data();
              return 'Details of ' + escapeHtml(data.questions);
            }
          }),
          type: 'column',
          renderer: function (api, rowIdx, columns) {
            const data = $.map(columns, function (col) {
              return col.title !== '' // ? Do not show row in modal popup if title is blank (for check box)
                ? '<tr data-dt-row="' +
                    col.rowIndex +
                    '" data-dt-column="' +
                    col.columnIndex +
                    '">' +
                    '<td>' +
                    col.title +
                    ':' +
                    '</td> ' +
                    '<td>' +
                    col.data +
                    '</td>' +
                    '</tr>'
                : '';
            }).join('');

            return data ? $('<table class="table"/><tbody />').append(data) : false;
          }
        }
      }
    });
  }

  // Delete Record
  $(document).on('click', '.delete-record', function () {
    const data_id = $(this).data('id'),
      dtrModal = $('.dtr-bs-modal.show');

    // hide responsive modal in small screen
    if (dtrModal.length) {
      dtrModal.modal('hide');
    }

    confirmDelete('this question').then(function (confirmed) {
      if (!confirmed) return;
      $.ajax({
        type: 'DELETE',
        url: `${baseUrl}question-list/${urlPart(data_id)}`,
        success: function () {
          dt_user.draw(false);
          notifySuccess('Question deleted');
        },
        error: function (xhr) {
          notifyError('Not deleted', xhr);
        }
      });
    });
  });

  // edit record
  $(document).on('click', '.edit-record', function () {
    if (!form) return;
    const data_id = $(this).data('id'),
      dtrModal = $('.dtr-bs-modal.show');

    // hide responsive modal in small screen
    if (dtrModal.length) {
      dtrModal.modal('hide');
    }

    // changing the title of offcanvas
    $('#offcanvasAddUserLabel').text('Edit Question');

    // get data
    $.get(`${baseUrl}question-list/${urlPart(data_id)}/edit`)
      .done(function (data) {
        $('#data_id').val(data.id);
        $('#add-question').val(data.questions);
        $('#add-option1').val(data.option1);
        $('#add-option2').val(data.option2);
        $('#add-option3').val(data.option3);
        $('#add-option4').val(data.option4);
        $('#add-answer').val(data.answer);
      })
      .fail(function (xhr) {
        offCanvasForm.offcanvas('hide');
        notifyError('Could not load the question', xhr);
      });
  });

  // changing the title
  $('.add-new').on('click', function () {
    $('#data_id').val(-1); //reseting input field
    $('#offcanvasAddUserLabel').text('Add Question');
  });

  // The form only exists for users who may change quizzes.
  if (form) {
    const fv = FormValidation.formValidation(form, {
      fields: {
        question: {
          validators: {
            notEmpty: {
              message: 'Please enter the question'
            }
          }
        },
        option1: {
          validators: {
            notEmpty: {
              message: 'Please enter option 1'
            }
          }
        },
        option2: {
          validators: {
            notEmpty: {
              message: 'Please enter option 2'
            }
          }
        },
        answer: {
          validators: {
            notEmpty: {
              message: 'Please enter the correct option'
            },
            between: {
              min: 1,
              max: 4,
              message: 'The correct option is a number from 1 to 4'
            }
          }
        }
      },
      plugins: {
        trigger: new FormValidation.plugins.Trigger(),
        bootstrap5: new FormValidation.plugins.Bootstrap5({
          // Use this for enabling/changing valid/invalid class
          eleValidClass: '',
          rowSelector: function () {
            return '.mb-5';
          }
        }),
        submitButton: new FormValidation.plugins.SubmitButton(),
        autoFocus: new FormValidation.plugins.AutoFocus()
      }
    }).on('core.form.valid', function () {
      setBusy(form, true);
      $.ajax({
        data: $(form).serialize(),
        url: `${baseUrl}question-list`,
        type: 'POST',
        success: function (status) {
          dt_user.draw();
          offCanvasForm.offcanvas('hide');
          notifySuccess(String(status).toLowerCase() === 'created' ? 'Question added' : 'Question saved', '');
        },
        error: function (xhr) {
          notifyError('Not saved', xhr);
        },
        complete: function () {
          setBusy(form, false);
        }
      });
    });

    // clearing form data when offcanvas hidden
    offCanvasForm.on('hidden.bs.offcanvas', function () {
      fv.resetForm(true);
      // Optional options are not validated, so resetForm leaves them alone.
      $('#add-option3, #add-option4').val('');
    });
  }
});
