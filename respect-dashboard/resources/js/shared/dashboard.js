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
 * Publish a quiz or survey that is still a draft: ask first (workers are notified), then publish. Resolves true when
 * it went live; a refusal (for example "add at least one question") is shown and resolves false.
 */
export function publishDraft(url, noun) {
  return Swal.fire({
    title: `Publish this ${noun}?`,
    text: 'Workers in the chosen departments will see it from now on, and they are notified straight away.',
    icon: 'question',
    showCancelButton: true,
    confirmButtonText: 'Publish',
    cancelButtonText: 'Not yet',
    customClass: {
      confirmButton: 'btn btn-primary me-3',
      cancelButton: 'btn btn-label-secondary'
    },
    buttonsStyling: false
  }).then(result => {
    if (!result.isConfirmed) return false;
    return new Promise(resolve => {
      $.ajax({
        url,
        type: 'POST',
        success: () => resolve(true),
        error: xhr => {
          notifyError('Not published', xhr);
          resolve(false);
        }
      });
    });
  });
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

/**
 * Role select of the admin and employee forms (only rendered when the signed-in user may give
 * a role). Selects `roleId`, or `defaultRole` for a new account (the first role offered when
 * that one is not). A person whose current role is not offered gets "Keep the current role",
 * which sends no role, so the server leaves it unchanged.
 */
export function selectRole(select, roleId, defaultRole, isNew) {
  if (!select.length) return;
  select.find('option.keep-role').remove();
  const value = String(roleId === null || roleId === undefined ? defaultRole : roleId);
  if (select.find('option').filter((i, option) => option.value === value).length) {
    select.val(value);
  } else if (isNew) {
    select.prop('selectedIndex', 0);
  } else {
    select.prepend($('<option value="" class="keep-role"></option>').text('Keep the current role'));
    select.val('');
  }
}

/** Badge with a person's role name, for every role except `hiddenRole` (the page's usual role). */
export function roleBadge(full, hiddenRole) {
  if (!full.role_name || String(full.role) === String(hiddenRole)) return '';
  return ` <span class="badge rounded-pill bg-label-primary ms-1"><span class="visually-hidden">(</span>${escapeHtml(full.role_name)}<span class="visually-hidden">)</span></span>`;
}
