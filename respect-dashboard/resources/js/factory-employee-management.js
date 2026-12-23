/**
 * Employee management (factory-employee-management.blade.php)
 * Employees of the current factory: add/edit, delete, password, import/export.
 */

'use strict';

import { selectable } from './shared/row-selection';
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
  selectRole,
  roleBadge
} from './shared/dashboard';

$(function () {
  const dtTable = $('.datatables-users'),
    offCanvasForm = $('#offcanvasAddUser'),
    form = document.getElementById('addNewUserForm'),
    passwordForm = document.getElementById('changePasswordForm'),
    mayManage = canManage(dtTable),
    factoryId = $('#factoryId').val(),
    roleSelect = $('#add-user-role'),
    filters = document.getElementById('employee-filters'),
    EMPLOYEE = '3';

  setupAjax();

  function hideResponsiveModal() {
    const dtrModal = $('.dtr-bs-modal.show');
    if (dtrModal.length) dtrModal.modal('hide');
  }

  function initials(name) {
    const letters = String(name || '').match(/\b\w/g) || [];
    return ((letters.shift() || '') + (letters.pop() || '')).toUpperCase();
  }

  let dt = null;

  if (dtTable.length) {
    // Downloading every employee is the "Download All Employees" button in the filter bar.
    const buttons = [];
    if (mayManage) {
      buttons.push(
        {
          text: '<i class="ri-delete-bin-line ri-16px ms-2 me-0 me-sm-2 align-baseline"></i><span class="d-none d-sm-inline-block">Deactivate Employees</span>',
          className: 'add-multiple-employes btn btn-primary waves-effect waves-light',
          attr: {
            'data-bs-toggle': 'offcanvas',
            'data-bs-target': '#offcanvasDeleteMultipleUser'
          }
        },
        {
          text: '<i class="ri-upload-fill ri-16px ms-2 me-0 me-sm-2 align-baseline"></i><span class="d-none d-sm-inline-block">Import Employees</span>',
          className: 'add-multiple-employes btn btn-primary waves-effect waves-light',
          attr: {
            'data-bs-toggle': 'offcanvas',
            'data-bs-target': '#offcanvasAddMultipleUser'
          }
        },
        {
          text: '<i class="ri-add-line ri-16px me-0 me-sm-2 align-baseline"></i><span class="d-none d-sm-inline-block">Add New Employee</span>',
          className: 'add-new btn btn-primary waves-effect waves-light',
          attr: {
            'data-bs-toggle': 'offcanvas',
            'data-bs-target': '#offcanvasAddUser'
          }
        }
      );
    }

    dt = selectable(dtTable, {
      enabled: mayManage,
      noun: 'employee',
      plural: 'employees',
      url: baseUrl + 'user-list/bulk-delete',
      warning: 'Their accounts are removed. This cannot be undone.'
    }).DataTable({
      processing: true,
      serverSide: true,
      ajax: {
        url: baseUrl + 'show-all-employee/' + urlPart(factoryId),
        // The filter bar travels with every request.
        data: function (data) {
          if (filters) {
            new FormData(filters).forEach((value, key) => {
              if (String(value).trim() !== '') data[key] = String(value).trim();
            });
          }
        }
      },
      columns: [
        { data: 'sl' },
        { data: 'name' },
        { data: 'email' },
        { data: 'phone' },
        { data: 'gender' },
        { data: 'designation' },
        { data: 'companyId' },
        { data: 'department' },
        { data: 'action' }
      ],
      columnDefs: [
        { defaultContent: '-', targets: '_all' },
        {
          targets: 0,
          orderable: false,
          render: data => escapeHtml(data)
        },
        {
          // Name with initials, and the role when it is not Employee (display only)
          targets: 1,
          responsivePriority: 4,
          render: function (data, type, full) {
            const states = ['success', 'danger', 'warning', 'info', 'dark', 'primary', 'secondary'];
            const state = states[Number(full.id || 0) % states.length];
            return (
              '<div class="d-flex justify-content-start align-items-center user-name">' +
              '<div class="avatar-wrapper">' +
              '<div class="avatar avatar-sm me-3">' +
              `<span class="avatar-initial rounded-circle bg-label-${state}">${escapeHtml(initials(data))}</span>` +
              '</div>' +
              '</div>' +
              `<div class="d-flex flex-column">${escapeHtml(data)}</div>` +
              roleBadge(full, EMPLOYEE) +
              '</div>'
            );
          }
        },
        {
          targets: [2, 3, 4, 5, 6, 7],
          render: data => (data === null || data === undefined || data === '' ? '-' : escapeHtml(data))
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
              '<button class="btn btn-sm btn-icon btn-text-secondary rounded-pill waves-effect dropdown-toggle hide-arrow" data-bs-toggle="dropdown"><i class="ri-more-2-line ri-20px"></i></button>' +
              '<div class="dropdown-menu dropdown-menu-end m-0">' +
              `<button type="button" class="dropdown-item change-password-btn" data-id="${id}">Change Password</button>` +
              '</div>' +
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

  // Filters: redraw from the first page when one changes (typing waits for a pause).
  if (filters && dt) {
    let typing = null;
    $(filters).on('input', 'input', () => {
      clearTimeout(typing);
      typing = setTimeout(() => dt.draw(), 350);
    });
    $(filters).on('change', 'select', () => dt.draw());
    $(filters).on('reset', () => setTimeout(() => dt.draw(), 0));
    $(filters).on('submit', event => {
      event.preventDefault();
      dt.draw();
    });
  }

  // Delete
  $(document).on('click', '.delete-record', async function () {
    const id = $(this).data('id');
    hideResponsiveModal();

    const confirmed = await confirmDelete('this employee', 'Their account is removed. This cannot be undone.');
    if (!confirmed) return;

    $.ajax({
      type: 'DELETE',
      url: `${baseUrl}user-list/${urlPart(id)}`,
      headers: { Accept: 'application/json' }
    })
      .done(function () {
        dt && dt.draw(false);
        notifySuccess('Employee deleted');
      })
      .fail(xhr => notifyError('Not deleted', xhr));
  });

  // Change password
  if (passwordForm) {
    const passwordCanvas = document.getElementById('changePasswordOffcanvas');

    $(document).on('click', '.change-password-btn', function () {
      hideResponsiveModal();
      passwordForm.reset();
      $('#change_id').val($(this).data('id'));
      bootstrap.Offcanvas.getOrCreateInstance(passwordCanvas).show();
    });

    $(passwordForm).on('submit', function (event) {
      event.preventDefault();
      const password = String($('#change-password').val() || '');
      if (password.length < 6) {
        notifyError('Not changed', 'The password must be at least 6 characters.');
        return;
      }

      setBusy(passwordForm, true);
      $.ajax({
        url: baseUrl + 'change-employee-password',
        type: 'POST',
        data: { id: $('#change_id').val(), password },
        headers: { Accept: 'application/json' }
      })
        .done(function () {
          bootstrap.Offcanvas.getOrCreateInstance(passwordCanvas).hide();
          passwordForm.reset();
          notifySuccess('Password changed');
        })
        .fail(xhr => notifyError('Not changed', xhr))
        .always(() => setBusy(passwordForm, false));
    });
  }

  // Import / delete-from-file run in the background (forms marked data-bg-upload, see background-tasks.js): the
  // progress panel follows them, and the list refreshes itself when one of them finishes.
  document.addEventListener('background-task:finished', event => {
    const task = event.detail;
    if (task.status === 'completed' && ['employees.import', 'employees.delete'].includes(task.kind) && dt) {
      dt.ajax.reload(null, false);
    }
  });

  // Everything below is the add/edit form, only rendered for users who may manage employees.
  if (!form) return;

  // Edit
  $(document).on('click', '.edit-record', function () {
    const id = $(this).data('id');
    hideResponsiveModal();

    $('#offcanvasAddUserLabel').text('Edit Employee');

    $.get(`${baseUrl}user-list/${urlPart(id)}/edit`)
      .done(function (data) {
        $('#user_id').val(data.id);
        $('#add-user-fullname').val(data.name);
        $('#add-user-email').val(data.email);
        $('#add-user-contact').val(data.phone);
        $('#add-user-designation').val(data.designation);
        $('#add-user-companyId').val(data.companyId);
        $('#add-user-department').val(data.department || '');
        $('#add-user-section').val(data.section);
        $('#add-user-gender').val(data.gender ? String(data.gender).toLowerCase() : '');
        selectRole(roleSelect, data.roleId, EMPLOYEE, false);
      })
      .fail(function (xhr) {
        offCanvasForm.offcanvas('hide');
        notifyError('Could not load the employee', xhr);
      });
  });

  // Add
  $(document).on('click', '.add-new', function () {
    form.reset();
    $('#user_id').val(-1);
    selectRole(roleSelect, null, EMPLOYEE, true);
    $('#offcanvasAddUserLabel').text('Add Employee');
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
          notEmpty: { message: 'Please enter the employee email' },
          emailAddress: { message: 'The value is not a valid email address' }
        }
      },
      userContact: {
        validators: {
          notEmpty: { message: 'Please enter the employee phone number' },
          stringLength: { max: 15, message: 'The phone number can have at most 15 characters' }
        }
      },
      designation: {
        validators: {
          notEmpty: { message: 'Please enter the employee designation' }
        }
      },
      companyId: {
        validators: {
          notEmpty: { message: 'Please enter the employee company id' }
        }
      },
      department: {
        validators: {
          notEmpty: { message: 'Please choose the employee department' }
        }
      },
      gender: {
        validators: {
          notEmpty: { message: 'Please choose the employee gender' }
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
      url: baseUrl + 'store-employee/' + urlPart(factoryId),
      type: 'POST',
      headers: { Accept: 'application/json' }
    })
      .done(function (status) {
        dt && dt.draw(false);
        offCanvasForm.offcanvas('hide');
        notifySuccess(String(status).toLowerCase() === 'created' ? 'Employee added' : 'Employee saved', savedMessage(status, 'employee'));
      })
      .fail(xhr => notifyError('Not saved', xhr))
      .always(() => setBusy(form, false));
  });

  // Clear the form when the offcanvas closes
  offCanvasForm.on('hidden.bs.offcanvas', function () {
    fv.resetForm(true);
    form.reset();
    selectRole(roleSelect, null, EMPLOYEE, true);
  });
});
