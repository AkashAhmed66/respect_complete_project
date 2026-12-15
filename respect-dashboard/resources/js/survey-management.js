/**
 * Quiz & Learn (quizzes, stored as "surveys"): list, add, edit and delete.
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

// Departments are stored joined with a comma and seven spaces; the mobile API splits on it.
const DEPARTMENT_SEPARATOR = ',       ';

$(function () {
  const dt_user_table = $('.datatables-users'),
    questionView = baseUrl + 'question-management-other',
    offCanvasForm = $('#offcanvasAddUser'),
    form = document.getElementById('addNewSurveyForm'),
    manage = canManage(dt_user_table);
  let dt_user;

  setupAjax();

  // Plain text cell: escaped, '-' when empty.
  const text = data => (data === null || data === undefined || data === '' ? '-' : escapeHtml(data));

  // Attendee spreadsheet; every path segment is encoded (the title is user text).
  const attendeesUrl = full =>
    baseUrl +
    'download-summary/' +
    [full.id, 'quiz', 'Quiz & Learn Summary on ' + (full.title ?? ''), 'Quiz_Summary']
      .map(part => urlPart(String(part).replace(/[\\/]/g, '-')))
      .join('/');

  const exportButton = (extend, label, icon) => ({
    extend: extend,
    action: exportAllRows,
    title: 'Quiz & Learn',
    text: `<i class="${icon} me-1"></i>${label}`,
    className: 'dropdown-item',
    exportOptions: {
      columns: [1, 2, 3, 4, 5],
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
      text: '<i class="ri-add-line ri-16px me-0 me-sm-2 align-baseline"></i><span class="d-none d-sm-inline-block">Add New Quiz &amp; Learn</span>',
      className: 'add-new btn btn-primary waves-effect waves-light',
      attr: {
        'data-bs-toggle': 'offcanvas',
        'data-bs-target': '#offcanvasAddUser'
      }
    });
  }

  // Quizzes datatable
  if (dt_user_table.length) {
    dt_user = dt_user_table.DataTable({
      processing: true,
      serverSide: true,
      ajax: {
        url: baseUrl + 'survey-list'
      },
      columns: [
        // columns according to JSON
        { data: 'sl' },
        { data: 'title' },
        { data: 'departments' },
        { data: 'date' },
        { data: 'endDate' },
        { data: 'author' },
        { data: 'action' }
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
          // Actions
          targets: -1,
          title: 'Actions',
          searchable: false,
          orderable: false,
          render: function (data, type, full) {
            const id = escapeHtml(full.id);
            let html = '<div class="d-flex align-items-center gap-50">';
            if (manage) {
              html +=
                `<button class="btn btn-sm btn-icon edit-record btn-text-secondary rounded-pill waves-effect" data-id="${id}" data-bs-toggle="offcanvas" data-bs-target="#offcanvasAddUser" title="Edit"><i class="ri-edit-box-line ri-20px"></i></button>` +
                `<button class="btn btn-sm btn-icon delete-record btn-text-secondary rounded-pill waves-effect" data-id="${id}" title="Delete"><i class="ri-delete-bin-7-line ri-20px"></i></button>`;
            }
            html +=
              '<button class="btn btn-sm btn-icon btn-text-secondary rounded-pill waves-effect dropdown-toggle hide-arrow" data-bs-toggle="dropdown"><i class="ri-more-2-line ri-20px"></i></button>' +
              '<div class="dropdown-menu dropdown-menu-end m-0">' +
              `<a href="${escapeHtml(questionView + '/' + urlPart(full.id))}" class="dropdown-item"><i class="ri-questionnaire-line me-2"></i>${manage ? 'Add Questions' : 'Questions'}</a>` +
              `<a href="${escapeHtml(attendeesUrl(full))}" class="dropdown-item"><i class="ri-download-line me-2"></i>Attendees</a>` +
              '</div>' +
              '</div>';
            return html;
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
              return 'Details of ' + escapeHtml(data.title);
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

  // Department checkboxes -> the read-only "departments" field
  function updateDepartments() {
    const field = document.getElementById('departments');
    if (!field) return;
    const selected = [];
    document.querySelectorAll('input[name="option"]:checked').forEach(checkbox => selected.push(checkbox.value));
    field.value = selected.join(DEPARTMENT_SEPARATOR);
  }

  function checkDepartments(departments) {
    const chosen = departments ? String(departments).split(DEPARTMENT_SEPARATOR).map(name => name.trim()) : [];
    const selectAll = document.getElementById('selectAll');
    if (selectAll) selectAll.checked = false;
    document.querySelectorAll('input[name="option"]').forEach(checkbox => {
      checkbox.checked = chosen.includes(checkbox.value.trim());
    });
    updateDepartments();
  }

  // Delete Record
  $(document).on('click', '.delete-record', function () {
    const data_id = $(this).data('id'),
      dtrModal = $('.dtr-bs-modal.show');

    // hide responsive modal in small screen
    if (dtrModal.length) {
      dtrModal.modal('hide');
    }

    confirmDelete('this quiz', 'Its questions are deleted too. This cannot be undone.').then(function (confirmed) {
      if (!confirmed) return;
      $.ajax({
        type: 'DELETE',
        url: `${baseUrl}survey-list/${urlPart(data_id)}`,
        success: function () {
          dt_user.draw(false);
          notifySuccess('Quiz deleted');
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
    $('#offcanvasAddUserLabel').text('Edit Quiz & Learn');

    // get data
    $.get(`${baseUrl}survey-list/${urlPart(data_id)}/edit`)
      .done(function (data) {
        $('#data_id').val(data.id);
        $('#add-title').val(data.title);
        $('#add-endDate').val(data.endDate ?? '');
        $('#add-author').val(data.author);
        $('#add-image').val('');
        checkDepartments(data.departments);
      })
      .fail(function (xhr) {
        offCanvasForm.offcanvas('hide');
        notifyError('Could not load the quiz', xhr);
      });
  });

  // changing the title
  $('.add-new').on('click', function () {
    $('#data_id').val(-1); //reseting input field
    $('#offcanvasAddUserLabel').text('Add Quiz & Learn');
    document.querySelectorAll('input[type="checkbox"]').forEach(checkbox => {
      checkbox.checked = false;
    });
    $('#add-title').val('');
    $('#add-endDate').val('');
    $('#add-author').val('');
    $('#add-image').val('');
    $('#departments').val('');
  });

  // The form only exists for users who may publish quizzes.
  if (form) {
    const fv = FormValidation.formValidation(form, {
      fields: {
        title: {
          validators: {
            notEmpty: {
              message: 'Please enter a title'
            }
          }
        },
        endDate: {
          validators: {
            notEmpty: {
              message: 'Please enter the end date'
            }
          }
        },
        departments: {
          validators: {
            notEmpty: {
              message: 'Please select at least one department'
            }
          }
        },
        author: {
          validators: {
            notEmpty: {
              message: 'Please enter the authority'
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
      const formData = new FormData();

      const file = document.getElementById('add-image').files[0];
      if (file) {
        formData.append('image', file);
      }

      formData.append('title', $('#add-title').val());
      formData.append('id', $('#data_id').val());
      formData.append('endDate', $('#add-endDate').val());
      formData.append('author', $('#add-author').val());
      formData.append('departments', $('#departments').val());

      setBusy(form, true);
      $.ajax({
        data: formData,
        url: `${baseUrl}survey-list`,
        type: 'POST',
        processData: false,
        contentType: false,
        success: function (status) {
          dt_user.draw();
          offCanvasForm.offcanvas('hide');
          $('#add-image').val('');
          notifySuccess(String(status).toLowerCase() === 'created' ? 'Quiz added' : 'Quiz saved', '');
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
      $('#add-image').val('');
    });
  }
});
