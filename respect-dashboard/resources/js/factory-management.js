/**
 * Factory management (factory-management.blade.php)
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
  askDeletionCode,
  setBusy,
  savedMessage,
  exportCellText
} from './shared/dashboard';

$(function () {
  const dtTable = $('.datatables-users'),
    offCanvasForm = $('#offcanvasAddUser'),
    form = document.getElementById('addNewfactoryForm'),
    mayManage = canManage(dtTable);

  setupAjax();

  function hideResponsiveModal() {
    const dtrModal = $('.dtr-bs-modal.show');
    if (dtrModal.length) dtrModal.modal('hide');
  }

  const exportOptions = {
    columns: [0, 1, 2, 3, 4],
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
            title: 'Factories',
            text: '<i class="ri-file-text-line me-1" ></i>Csv',
            className: 'dropdown-item',
            exportOptions
          },
          {
            extend: 'excel',
            action: exportAllRows,
            title: 'Factories',
            text: '<i class="ri-file-excel-line me-1"></i>Excel',
            className: 'dropdown-item',
            exportOptions
          },
          {
            extend: 'pdf',
            action: exportAllRows,
            title: 'Factories',
            text: '<i class="ri-file-pdf-line me-1"></i>Pdf',
            className: 'dropdown-item',
            exportOptions
          }
        ]
      }
    ];
    if (mayManage) {
      buttons.push({
        text: '<i class="ri-add-line ri-16px me-0 me-sm-2 align-baseline"></i><span class="d-none d-sm-inline-block">Add New Factory</span>',
        className: 'add-new btn btn-primary waves-effect waves-light',
        attr: {
          'data-bs-toggle': 'offcanvas',
          'data-bs-target': '#offcanvasAddUser'
        }
      });
    }

    dt = dtTable.DataTable({
      processing: true,
      serverSide: true,
      ajax: {
        url: baseUrl + 'factory-list'
      },
      columns: [
        { data: 'name' },
        { data: 'location' },
        { data: 'number_of_workers' },
        { data: 'time_zone' },
        { data: 'ticketAccess' },
        { data: 'action' }
      ],
      columnDefs: [
        { defaultContent: '-', targets: '_all' },
        {
          // Name (+ picture, + suspended mark)
          targets: 0,
          render: function (data, type, full) {
            const picture = full.imageUrl
              ? `<img src="${baseUrl}images/${urlPart(full.imageUrl)}" alt="" class="rounded me-2" width="28" height="28" loading="lazy">`
              : '';
            const suspended =
              String(full.suspand) === '1'
                ? ' <i class="ri-forbid-line text-danger" title="Suspended" aria-hidden="true"></i><span class="visually-hidden">(suspended)</span>'
                : '';
            return `${picture}${escapeHtml(data)}${suspended}`;
          }
        },
        {
          targets: [1, 2, 3],
          render: data => escapeHtml(data)
        },
        {
          // Ticket access
          targets: 4,
          render: data => (data === null || data === undefined ? '-' : String(data) === '1' ? 'Yes' : 'No')
        },
        {
          // Actions
          targets: -1,
          title: 'Actions',
          searchable: false,
          orderable: false,
          render: function (data, type, full) {
            const id = escapeHtml(full.id);
            const path = urlPart(full.id);
            const isSuspended = String(full.suspand) === '1';
            let html = '<div class="d-flex align-items-center gap-50">';
            if (mayManage) {
              html +=
                `<button class="btn btn-sm btn-icon edit-record btn-text-secondary rounded-pill waves-effect" data-id="${id}" data-bs-toggle="offcanvas" data-bs-target="#offcanvasAddUser" title="Edit"><i class="ri-edit-box-line ri-20px"></i></button>` +
                `<button class="btn btn-sm btn-icon delete-record btn-text-secondary rounded-pill waves-effect" data-id="${id}" title="Delete"><i class="ri-delete-bin-7-line ri-20px"></i></button>`;
            }
            html +=
              '<button class="btn btn-sm btn-icon btn-text-secondary rounded-pill waves-effect dropdown-toggle hide-arrow" data-bs-toggle="dropdown"><i class="ri-more-2-line ri-20px"></i></button>' +
              '<div class="dropdown-menu dropdown-menu-end m-0">' +
              `<a href="${baseUrl}show-admins/${path}" class="dropdown-item">Add Admins</a>` +
              `<a href="${baseUrl}show-departments/${path}" class="dropdown-item">Add Department</a>`;
            if (mayManage) {
              html += isSuspended
                ? `<button type="button" class="dropdown-item unsuspend-record" data-id="${id}">Unsuspend</button>`
                : `<button type="button" class="dropdown-item suspend-record" data-id="${id}">Suspend</button>`;
            }
            html += '</div></div>';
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

  // Delete: the server mails a code to the signed-in user and checks it on delete.
  $(document).on('click', '.delete-record', async function () {
    const id = $(this).data('id');
    hideResponsiveModal();

    const confirmed = await confirmDelete(
      'this factory',
      'This cannot be undone. A verification code will be emailed to you.'
    );
    if (!confirmed) return;

    $.ajax({
      url: `${baseUrl}confirm-delete`,
      type: 'POST',
      data: { type: 'factory', id },
      dataType: 'json'
    })
      .done(async function (response) {
        const code = await askDeletionCode(response.email);
        if (!code) return;

        $.ajax({
          type: 'DELETE',
          url: `${baseUrl}factory-list/${urlPart(id)}`,
          data: { code },
          headers: { Accept: 'application/json' }
        })
          .done(function () {
            dt && dt.draw(false);
            notifySuccess('Factory deleted');
          })
          .fail(xhr => notifyError('Not deleted', xhr));
      })
      .fail(xhr => notifyError('Could not send the verification code', xhr));
  });

  // Suspend / unsuspend
  function changeSuspension(id, suspend) {
    hideResponsiveModal();
    Swal.fire({
      title: suspend ? 'Suspend this factory?' : 'Reactivate this factory?',
      text: suspend
        ? 'Everyone of this factory will be signed out of the dashboard.'
        : 'People of this factory can sign in again.',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: suspend ? 'Suspend' : 'Unsuspend',
      cancelButtonText: 'Cancel',
      customClass: {
        confirmButton: `btn ${suspend ? 'btn-danger' : 'btn-primary'} me-3`,
        cancelButton: 'btn btn-label-secondary'
      },
      buttonsStyling: false
    }).then(function (result) {
      if (!result.isConfirmed) return;
      $.ajax({
        type: 'POST',
        url: `${baseUrl}${suspend ? 'suspand-factory' : 'unsuspand-factory'}/${urlPart(id)}`,
        headers: { Accept: 'application/json' },
        dataType: 'json'
      })
        .done(function (response) {
          dt && dt.draw(false);
          notifySuccess(suspend ? 'Factory suspended' : 'Factory reactivated', (response && response.message) || '');
        })
        .fail(xhr => notifyError(suspend ? 'Not suspended' : 'Not reactivated', xhr));
    });
  }

  $(document).on('click', '.suspend-record', function () {
    changeSuspension($(this).data('id'), true);
  });
  $(document).on('click', '.unsuspend-record', function () {
    changeSuspension($(this).data('id'), false);
  });

  // Everything below is the add/edit form, only rendered for users who may manage factories.
  if (!form) return;

  // Edit
  $(document).on('click', '.edit-record', function () {
    const id = $(this).data('id');
    hideResponsiveModal();

    $('#offcanvasAddUserLabel').text('Edit Factory');

    $.get(`${baseUrl}factory-list/${urlPart(id)}/edit`)
      .done(function (data) {
        $('#data_id').val(data.id);
        $('#factory-name').val(data.name);
        $('#factory-location').val(data.location);
        $('#factory-workerNumbers').val(data.number_of_workers);
        $('#factory-zone').val(data.time_zone);
        $('#factory-access').val(String(data.ticketAccess));
      })
      .fail(function (xhr) {
        offCanvasForm.offcanvas('hide');
        notifyError('Could not load the factory', xhr);
      });
  });

  // Add
  $(document).on('click', '.add-new', function () {
    form.reset();
    $('#data_id').val(-1);
    $('#offcanvasAddUserLabel').text('Add Factory');
  });

  const fv = FormValidation.formValidation(form, {
    fields: {
      name: {
        validators: {
          notEmpty: { message: 'Please enter the name' }
        }
      },
      location: {
        validators: {
          notEmpty: { message: 'Please enter the location' }
        }
      },
      workerNumbers: {
        validators: {
          notEmpty: { message: 'Please enter the number of workers' },
          integer: { message: 'Enter a whole number' }
        }
      },
      ticketAccess: {
        validators: {
          notEmpty: { message: 'Please choose the ticket access' }
        }
      },
      time_zone: {
        validators: {
          notEmpty: { message: 'Please choose the time zone' }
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
    const formData = new FormData();
    const fileInput = document.getElementById('factory-image');
    const file = fileInput && fileInput.files[0];
    if (file) {
      formData.append('image', file);
    }

    formData.append('name', $('#factory-name').val());
    formData.append('id', $('#data_id').val() || -1);
    formData.append('location', $('#factory-location').val());
    formData.append('workerNumbers', $('#factory-workerNumbers').val());
    formData.append('time_zone', $('#factory-zone').val());
    formData.append('ticketAccess', $('#factory-access').val());

    setBusy(form, true);
    $.ajax({
      data: formData,
      url: `${baseUrl}factory-list`,
      type: 'POST',
      processData: false,
      contentType: false,
      headers: { Accept: 'application/json' }
    })
      .done(function (status) {
        dt && dt.draw(false);
        offCanvasForm.offcanvas('hide');
        notifySuccess(String(status).toLowerCase() === 'created' ? 'Factory added' : 'Factory saved', savedMessage(status, 'factory'));
      })
      .fail(xhr => notifyError('Not saved', xhr))
      .always(function () {
        setBusy(form, false);
        $('#factory-image').val('');
      });
  });

  // Clear the form when the offcanvas closes
  offCanvasForm.on('hidden.bs.offcanvas', function () {
    fv.resetForm(true);
    form.reset();
  });
});
