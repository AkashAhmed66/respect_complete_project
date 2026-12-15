/**
 * Factory admin management (factory-admin-management.blade.php)
 * Lists a factory's people with its admins first; adds and edits admins.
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
  savedMessage,
  exportCellText
} from './shared/dashboard';

$(function () {
  const dtTable = $('.datatables-users'),
    offCanvasForm = $('#offcanvasAddUser'),
    form = document.getElementById('addNewUserForm'),
    mayManage = canManage(dtTable),
    factoryId = $('#factoryId').val(),
    roleSelect = $('#add-user-role'),
    FACTORY_ADMIN = '2';

  setupAjax();

  function hideResponsiveModal() {
    const dtrModal = $('.dtr-bs-modal.show');
    if (dtrModal.length) dtrModal.modal('hide');
  }

  /** Role shown next to the name (display only; permissions are checked by the server). */
  function roleBadge(full) {
    if (full.role_name) {
      return ` <span class="badge rounded-pill bg-label-primary ms-1"><span class="visually-hidden">(</span>${escapeHtml(full.role_name)}<span class="visually-hidden">)</span></span>`;
    }
    if (String(full.role) === FACTORY_ADMIN) {
      return ' <i class="ri-user-3-fill text-primary" title="Factory Admin" aria-hidden="true"></i><span class="visually-hidden">(Factory Admin)</span>';
    }
    return '';
  }

  const exportOptions = {
    columns: [0, 1, 2],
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
            title: 'Admins',
            text: '<i class="ri-file-text-line me-1" ></i>Csv',
            className: 'dropdown-item',
            exportOptions
          },
          {
            extend: 'excel',
            action: exportAllRows,
            title: 'Admins',
            text: '<i class="ri-file-excel-line me-1"></i>Excel',
            className: 'dropdown-item',
            exportOptions
          },
          {
            extend: 'pdf',
            action: exportAllRows,
            title: 'Admins',
            text: '<i class="ri-file-pdf-line me-1"></i>Pdf',
            className: 'dropdown-item',
            exportOptions
          }
        ]
      }
    ];
    if (mayManage) {
      buttons.push({
        text: '<i class="ri-add-line ri-16px me-0 me-sm-2 align-baseline"></i><span class="d-none d-sm-inline-block">Add New Admin</span>',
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
        url: baseUrl + 'show-all-admins/' + urlPart(factoryId)
      },
      columns: [{ data: 'name' }, { data: 'email' }, { data: 'phone' }, { data: 'action' }],
      columnDefs: [
        { defaultContent: '-', targets: '_all' },
        {
          // Name and role
          targets: 0,
          render: (data, type, full) => escapeHtml(data) + roleBadge(full)
        },
        {
          targets: [1, 2],
          render: data => escapeHtml(data)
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

  // Delete
  $(document).on('click', '.delete-record', async function () {
    const id = $(this).data('id');
    hideResponsiveModal();

    const confirmed = await confirmDelete('this person', 'Their account is removed. This cannot be undone.');
    if (!confirmed) return;

    $.ajax({
      type: 'DELETE',
      url: `${baseUrl}user-list/${urlPart(id)}`,
      headers: { Accept: 'application/json' }
    })
      .done(function () {
        dt && dt.draw(false);
        notifySuccess('Deleted', 'The account was removed.');
      })
      .fail(xhr => notifyError('Not deleted', xhr));
  });

  // Everything below is the add/edit form, only rendered for users who may manage admins.
  if (!form) return;

  /** Role select (only rendered for users who may manage roles). */
  function selectRole(roleId) {
    if (!roleSelect.length) return;
    roleSelect.find('option.keep-role').remove();
    const value = roleId === null || roleId === undefined ? FACTORY_ADMIN : String(roleId);
    if (roleSelect.find('option').filter((i, option) => option.value === value).length) {
      roleSelect.val(value);
    } else {
      // A role that cannot be assigned here (e.g. an employee): send no role, so the server keeps
      // the current one (or gives a new account the Factory Admin role).
      const label = $('#user_id').val() > 0 ? 'Keep the current role' : 'Factory Admin (default)';
      roleSelect.prepend($('<option value="" class="keep-role"></option>').text(label));
      roleSelect.val('');
    }
  }

  // Edit
  $(document).on('click', '.edit-record', function () {
    const id = $(this).data('id');
    hideResponsiveModal();

    $('#offcanvasAddUserLabel').text('Edit Admin');

    $.get(`${baseUrl}user-list/${urlPart(id)}/edit`)
      .done(function (data) {
        $('#user_id').val(data.id);
        $('#add-user-fullname').val(data.name);
        $('#add-user-email').val(data.email);
        $('#add-user-contact').val(data.phone);
        selectRole(data.roleId);
      })
      .fail(function (xhr) {
        offCanvasForm.offcanvas('hide');
        notifyError('Could not load this person', xhr);
      });
  });

  // Add
  $(document).on('click', '.add-new', function () {
    form.reset();
    $('#user_id').val(-1);
    selectRole(FACTORY_ADMIN);
    $('#offcanvasAddUserLabel').text('Add Admin');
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
          notEmpty: { message: 'Please enter the phone number' },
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
    if (!$('#user_id').val()) $('#user_id').val(-1);

    setBusy(form, true);
    $.ajax({
      data: $(form).serialize(),
      url: baseUrl + 'store-admin/' + urlPart(factoryId),
      type: 'POST',
      headers: { Accept: 'application/json' }
    })
      .done(function (status) {
        dt && dt.draw(false);
        offCanvasForm.offcanvas('hide');
        notifySuccess(String(status).toLowerCase() === 'created' ? 'Admin added' : 'Admin saved', savedMessage(status, 'admin'));
      })
      .fail(xhr => notifyError('Not saved', xhr))
      .always(() => setBusy(form, false));
  });

  // Clear the form when the offcanvas closes
  offCanvasForm.on('hidden.bs.offcanvas', function () {
    fv.resetForm(true);
    selectRole(FACTORY_ADMIN);
  });
});
