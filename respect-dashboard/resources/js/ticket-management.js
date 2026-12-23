/**
 * Grievance management (ticket-management.blade.php)
 */

'use strict';

import { initRichEditor, plainToHtml } from './shared/rich-text-editor';
import { initGrievanceSend } from './grievance-send';
import { selectable } from './shared/row-selection';
import { exportAllRows } from './datatable-export-all';
import {
  escapeHtml,
  urlPart,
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
    form = document.getElementById('addNewTicketForm'),
    mayRespond = dtTable.attr('data-can-respond') === '1',
    mayDelete = dtTable.attr('data-can-delete') === '1',
    showFactory = dtTable.attr('data-show-factory') === '1',
    factoryName = dtTable.attr('data-factory-name') || '',
    filters = document.getElementById('grievance-filters');

  setupAjax();

  function hideResponsiveModal() {
    const dtrModal = $('.dtr-bs-modal.show');
    if (dtrModal.length) dtrModal.modal('hide');
  }

  // Every column except SL and Actions (and Factory when it is hidden). Cells are exported as text;
  // the Evidence column exports the photo's address, which the PDF replaces with the photo.
  const exportOptions = {
    columns: showFactory ? [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12] : [1, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12],
    orthogonal: 'export',
    format: { body: inner => exportCellText(inner) }
  };

  /** The filter bar and the table search, as query parameters (for the server-side Excel export). */
  function exportQuery() {
    const params = new URLSearchParams();
    if (filters) {
      new FormData(filters).forEach((value, key) => {
        if (value !== '') params.append(key, value);
      });
    }
    const search = dt ? dt.search() : '';
    if (search) params.append('search', search);
    return params.toString();
  }

  // Evidence photos for the PDF, loaded once per export: address -> small JPEG data URL.
  const PDF_THUMBNAIL = 160;
  let evidenceImages = new Map();

  function loadThumbnail(url) {
    return new Promise(resolve => {
      const img = new Image();
      img.onload = () => {
        try {
          const scale = Math.min(1, PDF_THUMBNAIL / Math.max(img.naturalWidth, img.naturalHeight));
          const canvas = document.createElement('canvas');
          canvas.width = Math.max(1, Math.round(img.naturalWidth * scale));
          canvas.height = Math.max(1, Math.round(img.naturalHeight * scale));
          canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);
          resolve(canvas.toDataURL('image/jpeg', 0.8));
        } catch (error) {
          resolve(null);
        }
      };
      img.onerror = () => resolve(null);
      img.src = url;
    });
  }

  function loadEvidenceImages(table) {
    const urls = [...new Set(table.rows().data().toArray().map(row => row.evidence_url).filter(Boolean))];
    evidenceImages = new Map();
    return Promise.all(
      urls.map(url => loadThumbnail(url).then(dataUrl => dataUrl && evidenceImages.set(url, dataUrl)))
    );
  }

  /** Puts each loaded photo in the PDF's Evidence column (linked to the full picture). */
  function embedEvidence(doc) {
    const table = (doc.content || []).find(part => part && part.table);
    if (!table) return;
    const body = table.table.body;
    const column = body[0].findIndex(cell => (cell.text ?? cell) === 'Evidence');
    if (column < 0) return;
    for (let row = 1; row < body.length; row++) {
      const cell = body[row][column];
      const url = cell && typeof cell === 'object' ? cell.text : cell;
      const image = url && evidenceImages.get(url);
      body[row][column] = image
        ? { image, fit: [70, 70], link: url, alignment: 'center' }
        : { text: url ? 'Photo not available' : 'No photo', style: cell && cell.style };
    }
  }

  let dt = null;

  // Super admin: open a grievance with chosen workers.
  const sender = initGrievanceSend({ onSent: () => dt && dt.draw(false) });
  function sendButton() {
    return sender
      ? [{ text: '<i class="ri-send-plane-line ri-16px me-0 me-sm-2 align-baseline"></i><span class="d-none d-sm-inline-block">Send a grievance</span>', className: 'btn btn-primary waves-effect waves-light', action: () => sender.open() }]
      : [];
  }

  if (dtTable.length) {
    dt = selectable(dtTable, {
      enabled: mayDelete,
      noun: 'grievance',
      plural: 'grievances',
      url: baseUrl + 'ticket-list/bulk-delete',
      warning: 'Their conversations are deleted too. This cannot be undone.'
    }).DataTable({
      processing: true,
      serverSide: true,
      ajax: {
        url: baseUrl + 'ticket-list',
        // The filter bar travels with every request (and with the exports, which reuse it).
        data: function (data) {
          if (filters) {
            new FormData(filters).forEach((value, key) => {
              if (value !== '') data[key] = value;
            });
          }
        }
      },
      columns: [
        // Titles live here (not in the Blade <thead>) so headers always match the data.
        { data: 'sl', title: 'SL' },
        { data: 'ticket_number', title: 'Ticket No' },
        { data: 'factory_name', title: 'Factory', orderable: false, searchable: false, visible: showFactory },
        { data: 'topic', title: 'Topic' },
        { data: 'title', title: 'Title' },
        { data: 'details', title: 'Details' },
        { data: 'chat_history', title: 'Chat History', orderable: false, searchable: false },
        { data: 'status', title: 'Status' },
        { data: 'anonymous', title: 'Anonymous' },
        { data: 'worker_id', title: 'Worker ID', orderable: false, searchable: false },
        { data: 'evidence_url', title: 'Evidence', orderable: false, searchable: false },
        { data: 'grievanceDate', title: 'Grievance Date' },
        { data: 'closedDate', title: 'Closed Date' },
        { data: 'action', title: 'Actions', responsivePriority: 1 } // never hidden by Responsive
      ],
      columnDefs: [
        { defaultContent: '-', targets: '_all' },
        {
          targets: 0,
          searchable: false,
          orderable: false,
          render: data => escapeHtml(data)
        },
        {
          // Ticket number, marked when the worker is waiting for a reply
          targets: 1,
          render: function (data, type, full) {
            const waiting =
              String(full.last) === '1'
                ? ' <i class="ri-chat-1-fill text-primary" title="Waiting for a reply" aria-label="Waiting for a reply"></i>'
                : '';
            return `<span>${escapeHtml(data)}${waiting}</span>`;
          }
        },
        {
          targets: [2, 3, 4, 5, 7, 8, 9, 11, 12],
          render: data => (data === null || data === undefined || data === '' ? '-' : escapeHtml(data))
        },
        {
          // Evidence: the photo sent with the grievance, opening the full picture (its address when exported)
          targets: 10,
          render: function (data, type) {
            if (type === 'export') return data || '';
            if (!data) return '<span class="text-muted">No photo</span>';
            const url = escapeHtml(data);
            return (
              `<a href="${url}" target="_blank" rel="noopener" title="Open the evidence photo">` +
              `<img src="${url}" alt="Evidence photo" loading="lazy" class="rounded border" style="width:64px;height:48px;object-fit:cover;">` +
              '</a>'
            );
          }
        },
        {
          // Chat history: keep line breaks, scroll when long
          targets: 6,
          render: function (data) {
            return data
              ? `<div style="white-space: pre-wrap; max-height: 8rem; overflow-y: auto; min-width: 16rem;">${escapeHtml(data)}</div>`
              : '-';
          }
        },
        {
          // Actions
          targets: -1,
          title: 'Actions',
          searchable: false,
          orderable: false,
          render: function (data, type, full) {
            const id = escapeHtml(full.id);
            const chatUrl = `${baseUrl}app/chat/${urlPart(full.encrypted)}`;
            let html = '<div class="d-flex align-items-center gap-50">';
            if (mayRespond) {
              html += `<button class="btn btn-sm btn-icon edit-record btn-text-secondary rounded-pill waves-effect" data-id="${id}" data-bs-toggle="offcanvas" data-bs-target="#offcanvasAddUser" title="Edit"><i class="ri-edit-box-line ri-20px"></i></button>`;
            }
            if (mayDelete) {
              html += `<button class="btn btn-sm btn-icon delete-record btn-text-secondary rounded-pill waves-effect" data-id="${id}" title="Delete"><i class="ri-delete-bin-7-line ri-20px"></i></button>`;
            }
            html +=
              '<button class="btn btn-sm btn-icon btn-text-secondary rounded-pill waves-effect dropdown-toggle hide-arrow" data-bs-toggle="dropdown"><i class="ri-more-2-line ri-20px"></i></button>' +
              '<div class="dropdown-menu dropdown-menu-end m-0">' +
              `<a href="${escapeHtml(chatUrl)}" class="dropdown-item">${mayRespond ? 'Response' : 'View conversation'}</a>` +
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
      buttons: [
        ...sendButton(),
        {
          extend: 'collection',
          className: 'btn btn-outline-secondary dropdown-toggle waves-effect waves-light',
          text: '<i class="ri-upload-2-line ri-16px me-2"></i><span class="d-none d-sm-inline-block">Export </span>',
          buttons: [
            {
              // Built on the server, so the evidence photos can be embedded in the workbook.
              text: '<i class="ri-file-excel-line me-1"></i>Excel',
              className: 'dropdown-item',
              action: function () {
                const query = exportQuery();
                window.BackgroundTasks.start(baseUrl + 'export-grievances' + (query ? '?' + query : ''), { title: 'Grievance register' });
              }
            },
            {
              extend: 'pdf',
              action: exportAllRows,
              beforeExport: loadEvidenceImages,
              // Photos first, then the shared PDF setup (factory line above the title, Bengali font).
              customize: function (doc, config, table) {
                embedEvidence(doc);
                const shared = $.fn.dataTable.ext.buttons.pdfHtml5.customize;
                if (typeof shared === 'function') shared(doc, config, table);
              },
              title: 'Grievance Register',
              preTitle: factoryName,
              orientation: 'landscape',
              pageSize: 'A4',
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
              return 'Details of ' + escapeHtml(row.data().ticket_number);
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

  // The Download button beside "Clear filters": the Excel export of what the filters and search show.
  filters?.querySelector('[data-rx-download]')?.addEventListener('click', () => {
    const query = exportQuery();
    window.BackgroundTasks.start(baseUrl + 'export-grievances' + (query ? '?' + query : ''), { title: 'Grievance register' });
  });

  // Filters: redraw from the first page whenever one changes.
  if (filters && dt) {
    $(filters).on('change', 'select, input', () => dt.draw());
    $(filters).on('submit', event => event.preventDefault());
    $(filters).on('reset', () => setTimeout(() => dt.draw(), 0));
  }

  // Delete
  $(document).on('click', '.delete-record', async function () {
    const id = $(this).data('id');
    hideResponsiveModal();

    const confirmed = await confirmDelete('this grievance', 'Its conversation is deleted too. This cannot be undone.');
    if (!confirmed) return;

    $.ajax({
      type: 'DELETE',
      url: `${baseUrl}ticket-list/${urlPart(id)}`,
      headers: { Accept: 'application/json' }
    })
      .done(function () {
        dt && dt.draw(false);
        notifySuccess('Grievance deleted');
      })
      .fail(xhr => notifyError('Not deleted', xhr));
  });

  // Everything below is the edit form, only rendered for users who may respond to grievances.
  if (!form) return;

  // The details are written with the rich text editor (the hidden textarea keeps holding its HTML).
  const detailsEditor = initRichEditor(document.getElementById('add-details'), {
    placeholder: 'Describe the incident: what happened, when, where, and who saw it.',
    maxText: 4000,
    minHeight: 160
  });

  // Edit
  $(document).on('click', '.edit-record', function () {
    const id = $(this).data('id');
    hideResponsiveModal();

    $('#offcanvasAddUserLabel').text('Edit Grievance');

    $.get(`${baseUrl}ticket-list/${urlPart(id)}/edit`)
      .done(function (data) {
        $('#data_id').val(data.id);
        $('#add-title').val(data.title);
        // A grievance a worker wrote in the app has no formatted copy: its paragraphs are the starting point.
        detailsEditor.setHtml(data.details_html || plainToHtml(data.details));
        $('#add-topic').val(data.topic);
      })
      .fail(function (xhr) {
        offCanvasForm.offcanvas('hide');
        notifyError('Could not load the grievance', xhr);
      });
  });

  const fv = FormValidation.formValidation(form, {
    fields: {
      title: {
        validators: {
          notEmpty: { message: 'Please enter the title' }
        }
      },
      topic: {
        validators: {
          notEmpty: { message: 'Please enter the topic' }
        }
      },
      details: {
        validators: {
          notEmpty: { message: 'Please enter the details' }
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
    formData.append('id', $('#data_id').val() || -1);
    formData.append('title', $('#add-title').val());
    formData.append('topic', $('#add-topic').val());
    formData.append('details', $('#add-details').val());

    const fileInput = document.getElementById('add-imageUrl');
    const file = fileInput && fileInput.files[0];
    if (file) {
      formData.append('image', file);
    }

    setBusy(form, true);
    $.ajax({
      data: formData,
      url: `${baseUrl}ticket-list`,
      type: 'POST',
      processData: false,
      contentType: false,
      headers: { Accept: 'application/json' }
    })
      .done(function (status) {
        dt && dt.draw(false);
        offCanvasForm.offcanvas('hide');
        notifySuccess(String(status).toLowerCase() === 'created' ? 'Grievance added' : 'Grievance saved', savedMessage(status, 'grievance'));
      })
      .fail(xhr => notifyError('Not saved', xhr))
      .always(function () {
        setBusy(form, false);
        $('#add-imageUrl').val('');
      });
  });

  // Clear the form when the offcanvas closes
  offCanvasForm.on('hidden.bs.offcanvas', function () {
    fv.resetForm(true);
    detailsEditor.clear();
  });
});
