/**
 * Brand management (brand-management.blade.php)
 * Brands are buyer accounts that can look at the factories listed on them.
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
  askDeletionCode,
  setBusy,
  savedMessage,
  exportCellText
} from './shared/dashboard';

$(function () {
  const dtTable = $('.datatables-users'),
    offCanvasForm = $('#offcanvasAddUser'),
    form = document.getElementById('addNewfactoryForm'),
    mayManage = canManage(dtTable),
    // {id: name} of every factory, for showing names instead of ids
    factoryNames = dtTable.data('factory-names') || {};

  setupAjax();

  function hideResponsiveModal() {
    const dtrModal = $('.dtr-bs-modal.show');
    if (dtrModal.length) dtrModal.modal('hide');
  }

  /** "1,2,3" (as stored) -> ['1', '2', '3'] */
  function factoryIds(list) {
    return String(list || '')
      .split(',')
      .map(id => id.trim())
      .filter(id => id !== '');
  }

  function factoryLabel(id) {
    return Object.prototype.hasOwnProperty.call(factoryNames, id) ? factoryNames[id] : `#${id}`;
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
            title: 'Brands',
            text: '<i class="ri-file-text-line me-1" ></i>Csv',
            className: 'dropdown-item',
            exportOptions
          },
          {
            extend: 'excel',
            action: exportAllRows,
            title: 'Brands',
            text: '<i class="ri-file-excel-line me-1"></i>Excel',
            className: 'dropdown-item',
            exportOptions
          },
          {
            extend: 'pdf',
            action: exportAllRows,
            title: 'Brands',
            text: '<i class="ri-file-pdf-line me-1"></i>Pdf',
            className: 'dropdown-item',
            exportOptions
          }
        ]
      }
    ];
    if (mayManage) {
      buttons.push({
        text: '<i class="ri-add-line ri-16px me-0 me-sm-2 align-baseline"></i><span class="d-none d-sm-inline-block">Add New Brand</span>',
        className: 'add-new btn btn-primary waves-effect waves-light',
        attr: {
          'data-bs-toggle': 'offcanvas',
          'data-bs-target': '#offcanvasAddUser'
        }
      });
    }

    dt = selectable(dtTable, {
      enabled: mayManage,
      noun: 'brand',
      plural: 'brands',
      url: baseUrl + 'brand-list/bulk-delete',
      warning: 'This cannot be undone. A verification code will be emailed to you.',
      code: 'brand'
    }).DataTable({
      processing: true,
      serverSide: true,
      ajax: {
        url: baseUrl + 'brand-list'
      },
      columns: [{ data: 'name' }, { data: 'email' }, { data: 'factories' }, { data: 'action' }],
      columnDefs: [
        { defaultContent: '-', targets: '_all' },
        {
          targets: [0, 1],
          render: data => escapeHtml(data)
        },
        {
          // Factories the brand can see, by name
          targets: 2,
          render: function (data) {
            const ids = factoryIds(data);
            return ids.length ? ids.map(id => escapeHtml(factoryLabel(id))).join(', ') : '-';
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

    const confirmed = await confirmDelete('this brand', 'This cannot be undone. A verification code will be emailed to you.');
    if (!confirmed) return;

    $.ajax({
      url: `${baseUrl}confirm-delete`,
      type: 'POST',
      data: { type: 'brand', id },
      dataType: 'json'
    })
      .done(async function (response) {
        const code = await askDeletionCode(response.email);
        if (!code) return;

        $.ajax({
          type: 'DELETE',
          url: `${baseUrl}brand-list/${urlPart(id)}`,
          data: { code },
          headers: { Accept: 'application/json' }
        })
          .done(function () {
            dt && dt.draw(false);
            notifySuccess('Brand deleted');
          })
          .fail(xhr => notifyError('Not deleted', xhr));
      })
      .fail(xhr => notifyError('Could not send the verification code', xhr));
  });

  // Everything below is the add/edit form, only rendered for users who may manage brands.
  if (!form) return;

  const factoryCheckboxes = () => form.querySelectorAll('input[name="option"]');

  /** Show the chosen factories' names in the read-only field. */
  function updateFactoriesField() {
    const names = Array.from(factoryCheckboxes())
      .filter(checkbox => checkbox.checked)
      .map(checkbox => factoryLabel(checkbox.value));
    $('#factories').val(names.join(', '));
    const all = factoryCheckboxes();
    $('#selectAll').prop('checked', all.length > 0 && names.length === all.length);
    if (fv) fv.revalidateField('factories');
  }

  function checkFactories(ids) {
    factoryCheckboxes().forEach(checkbox => {
      checkbox.checked = ids.includes(checkbox.value);
    });
    updateFactoriesField();
  }

  $(form).on('change', 'input[name="option"]', updateFactoriesField);
  $(form).on('change', '#selectAll', function () {
    const checked = this.checked;
    factoryCheckboxes().forEach(checkbox => {
      checkbox.checked = checked;
    });
    updateFactoriesField();
  });

  // Edit
  $(document).on('click', '.edit-record', function () {
    const id = $(this).data('id');
    hideResponsiveModal();

    $('#offcanvasAddUserLabel').text('Edit Brand');

    $.get(`${baseUrl}brand-list/${urlPart(id)}/edit`)
      .done(function (data) {
        $('#data_id').val(data.id);
        $('#brand-name').val(data.name);
        $('#brand-email').val(data.email);
        checkFactories(factoryIds(data.factories));
      })
      .fail(function (xhr) {
        offCanvasForm.offcanvas('hide');
        notifyError('Could not load the brand', xhr);
      });
  });

  // Add
  $(document).on('click', '.add-new', function () {
    form.reset();
    $('#data_id').val(-1);
    $('#offcanvasAddUserLabel').text('Add Brand');
  });

  let fv = null;
  fv = FormValidation.formValidation(form, {
    fields: {
      name: {
        validators: {
          notEmpty: { message: 'Please enter the name' }
        }
      },
      email: {
        validators: {
          notEmpty: { message: 'Please enter the email' },
          emailAddress: { message: 'Please enter a valid email address' }
        }
      },
      factories: {
        validators: {
          notEmpty: { message: 'Please choose at least one factory' }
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
    const ids = Array.from(factoryCheckboxes())
      .filter(checkbox => checkbox.checked)
      .map(checkbox => checkbox.value);

    const formData = new FormData();
    formData.append('id', $('#data_id').val() || -1);
    formData.append('name', $('#brand-name').val());
    formData.append('email', $('#brand-email').val());
    formData.append('factories', ids.join(','));

    setBusy(form, true);
    $.ajax({
      data: formData,
      url: `${baseUrl}brand-list`,
      type: 'POST',
      processData: false,
      contentType: false,
      headers: { Accept: 'application/json' }
    })
      .done(function (status) {
        dt && dt.draw(false);
        offCanvasForm.offcanvas('hide');
        notifySuccess(String(status).toLowerCase() === 'created' ? 'Brand added' : 'Brand saved', savedMessage(status, 'brand'));
      })
      .fail(xhr => notifyError('Not saved', xhr))
      .always(() => setBusy(form, false));
  });

  // Clear the form when the offcanvas closes
  offCanvasForm.on('hidden.bs.offcanvas', function () {
    fv.resetForm(true);
    form.reset();
  });
});
