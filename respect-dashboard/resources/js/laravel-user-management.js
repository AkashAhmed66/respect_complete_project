/**
 * Platform-wide user list (laravel-example/user-management.blade.php)
 * People of every factory; edit (name, email, phone) and delete.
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
  exportCellText
} from './shared/dashboard';

$(function () {
  const dtTable = $('.datatables-users'),
    offCanvasForm = $('#offcanvasAddUser'),
    form = document.getElementById('addNewUserForm'),
    mayManage = canManage(dtTable);

  setupAjax();

  function hideResponsiveModal() {
    const dtrModal = $('.dtr-bs-modal.show');
    if (dtrModal.length) dtrModal.modal('hide');
  }

  function initials(name) {
    const letters = String(name || '').match(/\b\w/g) || [];
    return ((letters.shift() || '') + (letters.pop() || '')).toUpperCase();
  }

  const exportOptions = {
    columns: [1, 2, 3, 4],
    format: { body: inner => exportCellText(inner) }
  };

  let dt = null;

  if (dtTable.length) {
    dt = selectable(dtTable, {
      enabled: mayManage,
      noun: 'user',
      plural: 'users',
      url: baseUrl + 'user-list/bulk-delete',
      warning: 'Their accounts are removed. This cannot be undone.'
    }).DataTable({
      processing: true,
      serverSide: true,
      ajax: {
        url: baseUrl + 'user-list'
      },
      columns: [
        { data: '' },
        { data: 'id' },
        { data: 'name' },
        { data: 'email' },
        { data: 'email_verified_at' },
        { data: 'action' }
      ],
      columnDefs: [
        {
          // For Responsive
          className: 'control',
          searchable: false,
          orderable: false,
          responsivePriority: 2,
          targets: 0,
          render: () => ''
        },
        {
          searchable: false,
          orderable: false,
          targets: 1,
          render: (data, type, full) => `<span>${escapeHtml(full.fake_id)}</span>`
        },
        {
          // Name with initials
          targets: 2,
          responsivePriority: 4,
          render: function (data, type, full) {
            const states = ['success', 'danger', 'warning', 'info', 'dark', 'primary', 'secondary'];
            const state = states[Number(full.id || 0) % states.length];
            return (
              '<div class="d-flex justify-content-start align-items-center user-name">' +
              '<div class="avatar-wrapper">' +
              '<div class="avatar avatar-sm me-3">' +
              `<span class="avatar-initial rounded-circle bg-label-${state}">${escapeHtml(initials(full.name))}</span>` +
              '</div>' +
              '</div>' +
              '<div class="d-flex flex-column">' +
              `<span class="fw-medium text-truncate text-heading">${escapeHtml(full.name)}</span>` +
              '</div>' +
              '</div>'
            );
          }
        },
        {
          // Email
          targets: 3,
          render: (data, type, full) => `<span class="user-email">${escapeHtml(full.email)}</span>`
        },
        {
          // Email verified
          targets: 4,
          className: 'text-center',
          render: function (data, type, full) {
            return full.email_verified_at
              ? '<i class="ri-shield-check-line ri-24px text-success" aria-hidden="true"></i><span class="visually-hidden">Yes</span>'
              : '<i class="ri-shield-line ri-24px text-danger" aria-hidden="true"></i><span class="visually-hidden">No</span>';
          }
        },
        {
          // Actions
          targets: -1,
          title: 'Actions',
          searchable: false,
          orderable: false,
          render: function (data, type, full) {
            if (!mayManage) return '';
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
      // People are added from the factory admin / employee pages; this list only edits.
      buttons: [
        {
          extend: 'collection',
          className: 'btn btn-outline-secondary dropdown-toggle waves-effect waves-light',
          text: '<i class="ri-upload-2-line ri-16px me-2"></i><span class="d-none d-sm-inline-block">Export </span>',
          buttons: [
            {
              extend: 'csv',
              action: exportAllRows,
              title: 'Users',
              text: '<i class="ri-file-text-line me-1" ></i>Csv',
              className: 'dropdown-item',
              exportOptions
            },
            {
              // Built in the background (this list can hold every worker of every factory).
              text: '<i class="ri-file-excel-line me-1"></i>Excel',
              className: 'dropdown-item',
              action: function () {
                const search = dt ? dt.search() : '';
                window.BackgroundTasks.start(baseUrl + 'user-export' + (search ? '?search=' + encodeURIComponent(search) : ''), { title: 'Users' });
              }
            },
            {
              extend: 'pdf',
              action: exportAllRows,
              title: 'Users',
              text: '<i class="ri-file-pdf-line me-1"></i>Pdf',
              className: 'dropdown-item',
              exportOptions
            }
          ]
        }
      ],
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

  // Delete
  $(document).on('click', '.delete-record', async function () {
    const id = $(this).data('id');
    hideResponsiveModal();

    const confirmed = await confirmDelete('this user', 'Their account is removed. This cannot be undone.');
    if (!confirmed) return;

    $.ajax({
      type: 'DELETE',
      url: `${baseUrl}user-list/${urlPart(id)}`,
      headers: { Accept: 'application/json' }
    })
      .done(function () {
        dt && dt.draw(false);
        notifySuccess('User deleted');
      })
      .fail(xhr => notifyError('Not deleted', xhr));
  });

  // Everything below is the edit form, only rendered for users who may manage people.
  if (!form) return;

  // Edit
  $(document).on('click', '.edit-record', function () {
    const id = $(this).data('id');
    hideResponsiveModal();

    $('#offcanvasAddUserLabel').text('Edit User');

    $.get(`${baseUrl}user-list/${urlPart(id)}/edit`)
      .done(function (data) {
        $('#user_id').val(data.id);
        $('#add-user-fullname').val(data.name);
        $('#add-user-email').val(data.email);
        $('#add-user-contact').val(data.phone);
      })
      .fail(function (xhr) {
        offCanvasForm.offcanvas('hide');
        notifyError('Could not load the user', xhr);
      });
  });

  const fv = FormValidation.formValidation(form, {
    fields: {
      name: {
        validators: {
          notEmpty: { message: 'Please enter the full name' }
        }
      },
      email: {
        validators: {
          notEmpty: { message: 'Please enter the email' },
          emailAddress: { message: 'The value is not a valid email address' }
        }
      },
      userContact: {
        validators: {
          stringLength: { max: 15, message: 'The phone number can have at most 15 characters' }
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
    setBusy(form, true);
    $.ajax({
      data: $(form).serialize(),
      url: `${baseUrl}user-list`,
      type: 'POST',
      headers: { Accept: 'application/json' }
    })
      .done(function () {
        dt && dt.draw(false);
        offCanvasForm.offcanvas('hide');
        notifySuccess('User saved', 'The user was saved.');
      })
      .fail(xhr => notifyError('Not saved', xhr))
      .always(() => setBusy(form, false));
  });

  // Clear the form when the offcanvas closes
  offCanvasForm.on('hidden.bs.offcanvas', function () {
    fv.resetForm(true);
  });
});
