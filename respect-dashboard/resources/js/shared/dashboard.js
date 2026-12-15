/**
 * Helpers shared by the management pages (resources/js/*-management.js).
 * Globals provided by the layout: jQuery ($), Swal, baseUrl.
 */

'use strict';

const HTML_ESCAPES = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;', '`': '&#96;' };

/** Text safe to put inside HTML (DataTable renders, attributes). Null and undefined become ''. */
export function escapeHtml(value) {
  if (value === null || value === undefined) return '';
  return String(value).replace(/[&<>"'`]/g, ch => HTML_ESCAPES[ch]);
}

/** Escaped text cut to `max` characters, with an ellipsis. Null-safe. */
export function truncate(value, max = 30) {
  const text = value === null || value === undefined ? '' : String(value);
  return escapeHtml(text.length > max ? text.substring(0, max) + '…' : text);
}

/** Path segment safe to put in a URL. */
export function urlPart(value) {
  return encodeURIComponent(value === null || value === undefined ? '' : String(value));
}

/** Only http(s) links are rendered as links; anything else (javascript:, data:) is dropped. */
export function safeUrl(value) {
  if (!value) return '';
  try {
    const url = new URL(String(value), window.location.origin);
    return url.protocol === 'http:' || url.protocol === 'https:' ? url.href : '';
  } catch (e) {
    return '';
  }
}

/** Does the page allow changes? Set with data-can-manage="1" on the table (from @can in Blade). */
export function canManage(table) {
  return $(table).attr('data-can-manage') === '1';
}

/** Send the CSRF token with every jQuery request. */
export function setupAjax() {
  $.ajaxSetup({
    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }
  });
}

/** The most useful message in a failed jQuery request. */
export function errorMessage(xhr, fallback = 'Something went wrong. Try again in a moment.') {
  const body = xhr && xhr.responseJSON;
  if (body && body.errors) {
    return Object.values(body.errors).flat().join(' ');
  }
  if (body && body.message) {
    if (body.message === 'already exits') return 'An entry with this name already exists.';
    return body.message;
  }
  if (xhr && xhr.status === 403) return 'You do not have permission to do this.';
  if (xhr && xhr.status === 404) return 'This entry no longer exists. Reload the page.';
  if (xhr && xhr.status === 419) return 'Your session has expired. Reload the page and sign in again.';
  return fallback;
}

export function notifySuccess(title, text = '') {
  return Swal.fire({
    icon: 'success',
    title,
    text,
    customClass: { confirmButton: 'btn btn-primary' },
    buttonsStyling: false
  });
}

export function notifyError(title, xhrOrText, fallback) {
  const text = typeof xhrOrText === 'string' ? xhrOrText : errorMessage(xhrOrText, fallback);
  return Swal.fire({
    icon: 'error',
    title,
    text,
    customClass: { confirmButton: 'btn btn-primary' },
    buttonsStyling: false
  });
}

/** Ask before deleting. Resolves true when confirmed. */
export function confirmDelete(what = 'this entry', extra = 'This cannot be undone.') {
  return Swal.fire({
    title: `Delete ${what}?`,
    text: extra,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Delete',
    cancelButtonText: 'Keep it',
    customClass: {
      confirmButton: 'btn btn-danger me-3',
      cancelButton: 'btn btn-label-secondary'
    },
    buttonsStyling: false
  }).then(result => Boolean(result.isConfirmed));
}

/**
 * Ask for the 4-digit code mailed to the signed-in user (factory and brand deletion).
 * Resolves with the code, or null when cancelled.
 */
export function askDeletionCode(email) {
  return Swal.fire({
    title: 'Enter the verification code',
    text: `We sent a 4-digit code to ${email}. It expires in 10 minutes.`,
    input: 'text',
    inputAttributes: { inputmode: 'numeric', maxlength: 4, autocomplete: 'one-time-code' },
    showCancelButton: true,
    confirmButtonText: 'Delete',
    cancelButtonText: 'Cancel',
    customClass: {
      confirmButton: 'btn btn-danger me-3',
      cancelButton: 'btn btn-label-secondary'
    },
    buttonsStyling: false,
    inputValidator: value => (/^\d{4}$/.test(value || '') ? undefined : 'Enter the 4 digits from the email.')
  }).then(result => (result.isConfirmed ? result.value : null));
}

/** Disable a form's submit button (and show a spinner) while a request runs. */
export function setBusy(form, busy) {
  const button = $(form).find('[type="submit"]').first();
  if (!button.length) return;
  if (busy) {
    button.data('label', button.html());
    button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Saving…');
  } else {
    button.prop('disabled', false).html(button.data('label') || button.html());
  }
}

/** "Created" / "Updated" from the store endpoints, as a sentence. */
export function savedMessage(status, noun) {
  const verb = String(status).toLowerCase() === 'created' ? 'added' : 'saved';
  return `The ${noun} was ${verb}.`;
}

/** Plain text of a DataTable cell for CSV/Excel/PDF exports. */
export function exportCellText(inner) {
  if (inner === null || inner === undefined || inner === '') return '';
  const div = document.createElement('div');
  div.innerHTML = String(inner);
  return (div.textContent || '').trim();
}
