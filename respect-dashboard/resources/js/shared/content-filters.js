/**
 * The filter bar above a list (resources/views/components/content-filters.blade.php, also the grievance and employee
 * bars): sends the filters with every table request, redraws when one changes, and downloads the filtered rows.
 */

/** The filled-in fields of the bar, as URL parameters. */
function filterParams(form) {
  const params = new URLSearchParams();
  new FormData(form).forEach((value, key) => {
    if (value !== '') params.append(key, value);
  });
  return params;
}

/**
 * @param {HTMLFormElement|null} form
 * @param {{ downloadUrl?: string, table?: () => object|undefined, search?: () => string }} [options]
 *   `table` returns the DataTable (it may not exist yet when this runs) and `search` its search text, which the
 *   download applies too.
 */
export function initContentFilters(form, { downloadUrl = form?.dataset.downloadUrl, table = () => undefined, search = () => '' } = {}) {
  /** Query string for the download: the filters plus the table's search box. */
  function query() {
    const params = form ? filterParams(form) : new URLSearchParams();
    const text = search();
    if (text) params.append('search', text);
    return params.toString();
  }

  if (form) {
    form.addEventListener('submit', event => event.preventDefault());
    form.addEventListener('change', () => table()?.draw());
    // Text boxes redraw shortly after typing stops.
    form.addEventListener('input', event => {
      if (event.target.matches('input[type="search"]')) {
        clearTimeout(form._debounce);
        form._debounce = setTimeout(() => table()?.draw(), 300);
      }
    });
    // Reset empties the fields after the event, so redraw on the next tick.
    form.addEventListener('reset', () => setTimeout(() => table()?.draw(), 0));
    form.querySelectorAll('[data-rx-download]').forEach(button => {
      button.addEventListener('click', () => {
        const queryString = query();
        // Built in the background: the answer is immediate and the progress shows at the bottom right.
        window.BackgroundTasks.start(downloadUrl + (queryString ? '?' + queryString : ''), { title: 'Download' });
      });
    });
  }

  return {
    /** Adds the filters to a DataTables request (use as `ajax.data`). */
    addTo(data) {
      if (form) filterParams(form).forEach((value, key) => (data[key] = value));
    },
    query
  };
}
