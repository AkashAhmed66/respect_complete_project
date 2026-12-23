/**
 * Notices: list, add, edit and delete.
 */

'use strict';

import { selectable } from './shared/row-selection';
import { exportAllRows } from './datatable-export-all';
import { initContentFilters } from './shared/content-filters';
import {
  escapeHtml,
  truncate,
  urlPart,
  canManage,
  setupAjax,
  notifySuccess,
  notifyError,
  confirmDelete,
  setBusy,
  exportCellText
} from './shared/dashboard';
import { initContentEditor } from './shared/content-editor';

$(function () {
  const dt_user_table = $('.datatables-users'),
    offCanvasForm = $('#offcanvasAddUser'),
    form = document.getElementById('addNewNoticeForm'),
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
    noun: 'notice',
    fields: { title: 'notice-title', description: 'notice-description', author: 'notice-author', image: 'notice-image' }
  });

  setupAjax();

  // Plain text cell: escaped, '-' when empty.
  const text = data => (data === null || data === undefined || data === '' ? '-' : escapeHtml(data));

  // Attendee spreadsheet; every path segment is encoded (the title is user text).
  const attendeesUrl = full =>
    baseUrl +
    'download-summary/' +
    [full.id, 'notice', 'Notice Summary on ' + (full.title ?? ''), 'Notice_Summary']
      .map(part => urlPart(String(part).replace(/[\\/]/g, '-')))
      .join('/');

  const exportButton = (extend, label, icon) => ({
    extend: extend,
    action: exportAllRows,
    title: 'Notices',
    text: `<i class="${icon} me-1"></i>${label}`,
    className: 'dropdown-item',
    exportOptions: {
      columns: [1, 2, 3, 4, 5],
      orthogonal: 'export',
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
      text: '<i class="ri-add-line ri-16px me-0 me-sm-2 align-baseline"></i><span class="d-none d-sm-inline-block">Add New Notice</span>',
      className: 'add-new btn btn-primary waves-effect waves-light',
      attr: {
        'data-bs-toggle': 'offcanvas',
        'data-bs-target': '#offcanvasAddUser'
      }
    });
  }

  // Notices datatable
  if (dt_user_table.length) {
    dt_user = selectable(dt_user_table, {
      enabled: manage,
      noun: 'notice',
      plural: 'notices',
      url: baseUrl + 'notice-list/bulk-delete'
    }).DataTable({
      processing: true,
      serverSide: true,
      ajax: {
        url: baseUrl + 'notice-list',
        data: data => filters.addTo(data)
      },
      columns: [
        // columns according to JSON
        { data: 'sl' },
        { data: 'title' },
        { data: 'description' },
        { data: 'departments' },
        { data: 'date' },
        { data: 'author' },
        { data: 'action' }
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
          targets: 3,
          render: (data, type, full) => escapeHtml(full.audience_text || data || '') || '-'
        },
        {
          // Serial number
          targets: 0,
          searchable: false,
          orderable: false,
          render: text
        },
        {
          targets: [1, 3, 4, 5],
          render: text
        },
        {
          // Description: shortened in the table, complete in exports
          targets: 2,
          orderable: false,
          render: (data, type) => (type === 'export' ? text(data) : truncate(data, 30) || '-')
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
              html +=
                `<button class="btn btn-sm btn-icon edit-record btn-text-secondary rounded-pill waves-effect" data-id="${id}" data-bs-toggle="offcanvas" data-bs-target="#offcanvasAddUser" title="Edit"><i class="ri-edit-box-line ri-20px"></i></button>` +
                `<button class="btn btn-sm btn-icon delete-record btn-text-secondary rounded-pill waves-effect" data-id="${id}" title="Delete"><i class="ri-delete-bin-7-line ri-20px"></i></button>`;
            }
            html +=
              '<button class="btn btn-sm btn-icon btn-text-secondary rounded-pill waves-effect dropdown-toggle hide-arrow" data-bs-toggle="dropdown"><i class="ri-more-2-line ri-20px"></i></button>' +
              '<div class="dropdown-menu dropdown-menu-end m-0">' +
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

  // Delete Record
  $(document).on('click', '.delete-record', function () {
    const data_id = $(this).data('id'),
      dtrModal = $('.dtr-bs-modal.show');

    // hide responsive modal in small screen
    if (dtrModal.length) {
      dtrModal.modal('hide');
    }

    confirmDelete('this notice').then(function (confirmed) {
      if (!confirmed) return;
      $.ajax({
        type: 'DELETE',
        url: `${baseUrl}notice-list/${urlPart(data_id)}`,
        success: function () {
          dt_user.draw(false);
          notifySuccess('Notice deleted');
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
    $('#offcanvasAddUserLabel').text('Edit Notice');

    // get data
    $.get(`${baseUrl}notice-list/${urlPart(data_id)}/edit`)
      .done(function (data) {
        $('#data_id').val(data.id);
        $('#notice-title').val(data.title);
        $('#notice-description').val(data.description);
        $('#notice-author').val(data.author);
        editor.edit(data);
      })
      .fail(function (xhr) {
        offCanvasForm.offcanvas('hide');
        notifyError('Could not load the notice', xhr);
      });
  });

  // changing the title
  $('.add-new').on('click', function () {
    $('#data_id').val(-1); //reseting input field
    $('#offcanvasAddUserLabel').text('Add Notice');
    form?.querySelectorAll('input[type="checkbox"]').forEach(checkbox => {
      checkbox.checked = false;
    });
    editor?.create();
  });

  // The form only exists for users who may publish notices.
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
        description: {
          validators: {
            notEmpty: {
              message: 'Please enter a description'
            }
          }
        },
        author: {
          validators: {
            notEmpty: {
              message: 'Please enter the authority'
            }
          }
        },
        departments: {
          validators: {
            notEmpty: {
              message: 'Please choose who receives it'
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
      const formData = new FormData();

      const file = document.getElementById('notice-image').files[0];
      if (file) {
        formData.append('image', file);
      }

      formData.append('title', $('#notice-title').val());
      formData.append('id', $('#data_id').val());
      formData.append('description', $('#notice-description').val());
      formData.append('author', $('#notice-author').val());
      formData.append('departments', $('#departments').val());
      formData.append('audience', $('#audience').val() || '');

      setBusy(form, true);
      $.ajax({
        data: formData,
        url: `${baseUrl}notice-list`,
        type: 'POST',
        processData: false,
        contentType: false,
        success: function (status) {
          dt_user.draw();
          offCanvasForm.offcanvas('hide');
          $('#notice-image').val('');
          notifySuccess(String(status).toLowerCase() === 'created' ? 'Notice added' : 'Notice saved', '');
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
      $('#notice-image').val('');
    });
  }
});
