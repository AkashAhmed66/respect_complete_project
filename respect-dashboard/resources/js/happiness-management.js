/**
 * Satisfaction surveys ("happiness"): list, add, edit and delete.
 */

'use strict';

import { selectable } from './shared/row-selection';
import { exportAllRows } from './datatable-export-all';
import { initContentFilters } from './shared/content-filters';
import {
  escapeHtml,
  urlPart,
  canManage,
  setupAjax,
  notifySuccess,
  notifyError,
  confirmDelete,
  setBusy,
  exportCellText,
  publishDraft
} from './shared/dashboard';
import { initContentEditor } from './shared/content-editor';

$(function () {
  const dt_user_table = $('.datatables-users'),
    questionView = baseUrl + 'happy-question-management/',
    offCanvasForm = $('#offcanvasAddUser'),
    form = document.getElementById('addNewHappinessForm'),
    manage = canManage(dt_user_table);
  let dt_user;

  // Filter bar: its fields travel with every table request and with the download.
  const filters = initContentFilters(document.getElementById('content-filters'), {
    table: () => dt_user,
    search: () => (dt_user ? dt_user.search() : '')
  });

  // Form + live phone preview
  const editor = initContentEditor({
    form,
    drafts: true,
    noun: 'survey',
    action: 'Start survey',
    fields: { title: 'add-title', endDate: 'add-endDate' }
  });

  setupAjax();

  // Draft / Live / Ended, from the server's status for the row.
  const STATUS = { draft: ['warning', 'Draft'], live: ['success', 'Live'], ended: ['secondary', 'Ended'] };
  const statusBadge = data => {
    const [tone, label] = STATUS[data] || ['secondary', '-'];
    return `<span class="badge bg-label-${tone}">${label}</span>`;
  };


  // Plain text cell: escaped, '-' when empty.
  const text = data => (data === null || data === undefined || data === '' ? '-' : escapeHtml(data));

  // Attendee spreadsheet; every path segment is encoded (the title is user text).
  const attendeesUrl = full =>
    baseUrl +
    'download-summary/' +
    [full.id, 'happiness', 'Survey Summary on ' + (full.title ?? ''), 'Survey_Summary']
      .map(part => urlPart(String(part).replace(/[\\/]/g, '-')))
      .join('/');

  const exportButton = (extend, label, icon) => ({
    extend: extend,
    action: exportAllRows,
    title: 'Satisfaction Surveys',
    text: `<i class="${icon} me-1"></i>${label}`,
    className: 'dropdown-item',
    exportOptions: {
      columns: [1, 2, 3, 4],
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
      text: '<i class="ri-add-line ri-16px me-0 me-sm-2 align-baseline"></i><span class="d-none d-sm-inline-block">Add New Survey</span>',
      className: 'add-new btn btn-primary waves-effect waves-light',
      attr: {
        'data-bs-toggle': 'offcanvas',
        'data-bs-target': '#offcanvasAddUser'
      }
    });
  }

  // Surveys datatable
  if (dt_user_table.length) {
    dt_user = selectable(dt_user_table, {
      enabled: manage,
      noun: 'survey',
      plural: 'surveys',
      url: baseUrl + 'happiness-list/bulk-delete',
      warning: 'Their questions are deleted too. This cannot be undone.'
    }).DataTable({
      processing: true,
      serverSide: true,
      ajax: {
        url: baseUrl + 'happiness-list',
        data: data => filters.addTo(data)
      },
      columns: [
        // columns according to JSON
        { data: 'sl' },
        { data: 'title' },
        { data: 'departments' },
        { data: 'date' },
        { data: 'endDate' },
        { data: 'status' },
        { data: 'Action' }
      ],

      columnDefs: [
        { defaultContent: '-', targets: '_all' },
        {
          // The title, with a tag on what a Super Admin posted
          targets: 1,
          render: (data, type, full) =>
            type === 'display' && full.by_platform
              ? `${escapeHtml(data ?? '')} <span class="badge rounded-pill bg-label-primary ms-1">Super Admin</span>`
              : escapeHtml(data ?? '') || '-'
        },
        {
          // Who it went to: the factories and departments of a Super Admin's item, the departments of an ordinary one
          targets: 2,
          render: (data, type, full) => escapeHtml(full.audience_text || data || '') || '-'
        },
        {
          // Serial number
          searchable: false,
          orderable: false,
          targets: 0,
          render: text
        },
        {
          targets: [1, 2, 3, 4],
          render: text
        },
        {
          targets: -2,
          render: statusBadge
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
            if (manage && full.locked) {
              html += '<span class="text-body-secondary px-2" title="Sent by the Super Admin. Only a super admin can change it."><i class="ri-lock-line ri-20px"></i></span>';
            } else if (manage) {
              if (full.status === 'draft') {
                html += `<button class="btn btn-sm btn-icon publish-record btn-text-primary rounded-pill waves-effect" data-id="${id}" title="Publish"><i class="ri-send-plane-line ri-20px"></i></button>`;
              }
              html +=
                `<button class="btn btn-sm btn-icon edit-record btn-text-secondary rounded-pill waves-effect" data-id="${id}" data-bs-toggle="offcanvas" data-bs-target="#offcanvasAddUser" title="Edit"><i class="ri-edit-box-line ri-20px"></i></button>` +
                `<button class="btn btn-sm btn-icon delete-record btn-text-secondary rounded-pill waves-effect" data-id="${id}" title="Delete"><i class="ri-delete-bin-7-line ri-20px"></i></button>`;
            }
            html +=
              '<button class="btn btn-sm btn-icon btn-text-secondary rounded-pill waves-effect dropdown-toggle hide-arrow" data-bs-toggle="dropdown"><i class="ri-more-2-line ri-20px"></i></button>' +
              '<div class="dropdown-menu dropdown-menu-end m-0">' +
              `<a href="${escapeHtml(questionView + urlPart(full.id))}" class="dropdown-item"><i class="ri-questionnaire-line me-2"></i>${manage && !full.locked ? 'Add Questions' : 'Questions'}</a>` +
              `<a href="${escapeHtml(baseUrl + 'survey-report/' + urlPart(full.id))}" class="dropdown-item"><i class="ri-bar-chart-line me-2"></i>Survey Report</a>` +
              `<a href="${escapeHtml(attendeesUrl(full))}" data-bg-task class="dropdown-item"><i class="ri-download-line me-2"></i>Attendees</a>` +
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

  // Publish a draft: workers can see it from now on and are notified.
  $(document).on('click', '.publish-record', async function () {
    const published = await publishDraft(`${baseUrl}happiness-list/${urlPart($(this).data('id'))}/publish`, 'survey');
    if (published) {
      dt_user.draw(false);
      notifySuccess('Published', 'Workers have been notified.');
    }
  });

  // Delete Record
  $(document).on('click', '.delete-record', function () {
    const data_id = $(this).data('id'),
      dtrModal = $('.dtr-bs-modal.show');

    // hide responsive modal in small screen
    if (dtrModal.length) {
      dtrModal.modal('hide');
    }

    confirmDelete('this survey', 'Its questions are deleted too. This cannot be undone.').then(function (confirmed) {
      if (!confirmed) return;
      $.ajax({
        type: 'DELETE',
        url: `${baseUrl}happiness-list/${urlPart(data_id)}`,
        success: function () {
          dt_user.draw(false);
          notifySuccess('Survey deleted');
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
    $('#offcanvasAddUserLabel').text('Edit Survey');

    // get data
    $.get(`${baseUrl}happiness-list/${urlPart(data_id)}/edit`)
      .done(function (data) {
        $('#data_id').val(data.id);
        $('#add-title').val(data.title);
        // The field is a date input: it only takes YYYY-MM-DD.
        $('#add-endDate').val(data.endDate ? String(data.endDate).substring(0, 10) : '');
        editor.edit(data);
      })
      .fail(function (xhr) {
        offCanvasForm.offcanvas('hide');
        notifyError('Could not load the survey', xhr);
      });
  });

  // changing the title
  $('.add-new').on('click', function () {
    $('#data_id').val(-1); //reseting input field
    $('#add-title').val('');
    $('#offcanvasAddUserLabel').text('Add Survey');
    $('#add-endDate').val('');
    form?.querySelectorAll('input[type="checkbox"]').forEach(checkbox => {
      checkbox.checked = false;
    });
    editor?.create();
  });

  // The form only exists for users who may publish surveys.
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
        departments: {
          validators: {
            notEmpty: {
              message: 'Please choose who receives it'
            }
          }
        },
        endDate: {
          validators: {
            notEmpty: {
              message: 'Please enter the end date'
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
            return '.ce-field';
          }
        }),
        submitButton: new FormValidation.plugins.SubmitButton(),
        autoFocus: new FormValidation.plugins.AutoFocus()
      }
    }).on('core.form.valid', function () {
      setBusy(form, true);
      $.ajax({
        data: $(form).serialize(),
        url: `${baseUrl}happiness-list`,
        type: 'POST',
        success: function (status) {
          dt_user.draw();
          offCanvasForm.offcanvas('hide');
          if (String(status).toLowerCase() === 'created') {
            notifySuccess('Saved as a draft', 'Check its questions, then publish it. Workers see nothing until then.');
          } else {
            notifySuccess('Survey saved', '');
          }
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
    });
  }
});
