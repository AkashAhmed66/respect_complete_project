/**
 * Department management (department-management.blade.php)
 */

'use strict';

import { selectable } from './shared/row-selection';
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
  savedMessage,
  exportCellText
} from './shared/dashboard';

$(function () {
  const dtTable = $('.datatables-users'),
    offCanvasForm = $('#offcanvasAddUser'),
    form = document.getElementById('addNewDepartmentForm'),
    mayManage = canManage(dtTable),
    factoryId = $('#factoryId').val();

  setupAjax();

  function hideResponsiveModal() {
    const dtrModal = $('.dtr-bs-modal.show');
    if (dtrModal.length) dtrModal.modal('hide');
  }

  const exportOptions = {
    columns: [0, 1],
    format: { body: inner => exportCellText(inner) }
  };

  let dt = null;

  if (dtTable.length) {
    const buttons = [
      {
        extend: 'collection',
        className: 'btn btn-outline-secondary dropdown-toggle waves-effect waves-light',
        text: '<i class="ri-upload-2-line ri-16px me-2"></i><span class="d-none d-sm-inline-block">Export </span>',
        buttons: [
          {
            extend: 'csv',
            action: exportAllRows,
            title: 'Departments',
            text: '<i class="ri-file-text-line me-1" ></i>Csv',
            className: 'dropdown-item',
            exportOptions
          },
          {
            extend: 'excel',
            action: exportAllRows,
            title: 'Departments',
            text: '<i class="ri-file-excel-line me-1"></i>Excel',
            className: 'dropdown-item',
            exportOptions
          },
          {
            extend: 'pdf',
            action: exportAllRows,
            title: 'Departments',
            text: '<i class="ri-file-pdf-line me-1"></i>Pdf',
            className: 'dropdown-item',
            exportOptions
          }
        ]
      }
    ];
    if (mayManage) {
      buttons.push({
        text: '<i class="ri-add-line ri-16px me-0 me-sm-2 align-baseline"></i><span class="d-none d-sm-inline-block">Add New Department</span>',
        className: 'add-new btn btn-primary waves-effect waves-light',
        attr: {
          'data-bs-toggle': 'offcanvas',
          'data-bs-target': '#offcanvasAddUser'
        }
      });
    }

    dt = selectable(dtTable, {
      enabled: mayManage,
      noun: 'department',
      plural: 'departments',
      url: baseUrl + 'department-list/bulk-delete',
      warning: 'Their sections are deleted too. This cannot be undone.'
    }).DataTable({
      processing: true,
      serverSide: true,
      ajax: {
        url: baseUrl + 'department-list/' + urlPart(factoryId)
      },
      columns: [{ data: 'sl' }, { data: 'name' }, { data: 'action' }],
      columnDefs: [
        { defaultContent: '-', targets: '_all' },
        {
          targets: 0,
          searchable: false,
          orderable: false,
          render: data => escapeHtml(data)
        },
        {
          targets: 1,
          render: data => escapeHtml(data)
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
            if (mayManage) {
              html +=
                `<button class="btn btn-sm btn-icon edit-record btn-text-secondary rounded-pill waves-effect" data-id="${id}" data-bs-toggle="offcanvas" data-bs-target="#offcanvasAddUser" title="Edit"><i class="ri-edit-box-line ri-20px"></i></button>` +
                `<button class="btn btn-sm btn-icon delete-record btn-text-secondary rounded-pill waves-effect" data-id="${id}" title="Delete"><i class="ri-delete-bin-7-line ri-20px"></i></button>`;
            }
            html +=
              '<button class="btn btn-sm btn-icon btn-text-secondary rounded-pill waves-effect dropdown-toggle hide-arrow" data-bs-toggle="dropdown"><i class="ri-more-2-line ri-20px"></i></button>' +
              '<div class="dropdown-menu dropdown-menu-end m-0">' +
              `<a href="${baseUrl}show-sections/${urlPart(full.id)}" class="dropdown-item">${mayManage ? 'Add Section' : 'Sections'}</a>` +
              '</div>' +
              '</div>';
            return html;
          }
        }
      ],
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
      lengthMenu: [7, 10, 20, 50, 70, 100],
      language: {
        sLengthMenu: '_MENU_',
        search: '',
        searchPlaceholder: 'Search',
        info: 'Displaying _START_ to _END_ of _TOTAL_ entries'
      },
      buttons,
      // For responsive popup
      responsive: {
        details: {
          display: $.fn.dataTable.Responsive.display.modal({
            header: function (row) {
              return 'Details of ' + escapeHtml(row.data().name);
            }
          }),
          type: 'column',
          renderer: function (api, rowIdx, columns) {
            const data = $.map(columns, function (col) {
              return col.title !== ''
                ? `<tr data-dt-row="${col.rowIndex}" data-dt-column="${col.columnIndex}"><td>${col.title}:</td> <td>${col.data}</td></tr>`
                : '';
            }).join('');
            return data ? $('<table class="table"/><tbody />').append(data) : false;
          }
        }
      }
    });
  }

  // Delete (the department's sections are deleted with it)
  $(document).on('click', '.delete-record', async function () {
    const id = $(this).data('id');
    hideResponsiveModal();

    const confirmed = await confirmDelete('this department', 'Its sections are deleted too. This cannot be undone.');
    if (!confirmed) return;

    $.ajax({
      type: 'DELETE',
      url: `${baseUrl}department-list/${urlPart(id)}`,
      headers: { Accept: 'application/json' }
    })
      .done(function () {
        dt && dt.draw(false);
        notifySuccess('Department deleted');
      })
      .fail(xhr => notifyError('Not deleted', xhr));
  });

  // Everything below is the add/edit form, only rendered for users who may manage departments.
  if (!form) return;

  // Edit
  $(document).on('click', '.edit-record', function () {
    const id = $(this).data('id');
    hideResponsiveModal();

    $('#offcanvasAddUserLabel').text('Edit Department');

    $.get(`${baseUrl}department-list/${urlPart(id)}/edit`)
      .done(function (data) {
        $('#user_id').val(data.id);
        $('#add-name').val(data.name);
      })
      .fail(function (xhr) {
        offCanvasForm.offcanvas('hide');
        notifyError('Could not load the department', xhr);
      });
  });

  // Add
  $(document).on('click', '.add-new', function () {
    $('#add-name').val('');
    $('#user_id').val(-1);
    $('#offcanvasAddUserLabel').text('Add Department');
  });

  const fv = FormValidation.formValidation(form, {
    fields: {
      name: {
        validators: {
          notEmpty: { message: 'Please enter the department name' }
        }
      }
    },
    plugins: {
      trigger: new FormValidation.plugins.Trigger(),
      bootstrap5: new FormValidation.plugins.Bootstrap5({
        eleValidClass: '',
        rowSelector: function () {
          return '.mb-5';
        }
      }),
      submitButton: new FormValidation.plugins.SubmitButton(),
      autoFocus: new FormValidation.plugins.AutoFocus()
    }
  }).on('core.form.valid', function () {
    if (!$('#user_id').val()) $('#user_id').val(-1);

    setBusy(form, true);
    $.ajax({
      data: $(form).serialize(),
      url: baseUrl + 'department-list',
      type: 'POST',
      headers: { Accept: 'application/json' }
    })
      .done(function (status) {
        dt && dt.draw(false);
        offCanvasForm.offcanvas('hide');
        notifySuccess(
          String(status).toLowerCase() === 'created' ? 'Department added' : 'Department saved',
          savedMessage(status, 'department')
        );
      })
      .fail(xhr => notifyError('Not saved', xhr))
      .always(() => setBusy(form, false));
  });

  // Clear the form when the offcanvas closes
  offCanvasForm.on('hidden.bs.offcanvas', function () {
    fv.resetForm(true);
  });
});
