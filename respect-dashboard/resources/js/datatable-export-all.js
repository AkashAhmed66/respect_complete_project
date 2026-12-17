/**
 * DataTables Buttons action for server-side tables.
 * Exports every row matching the current search instead of only the visible page,
 * then restores the table to the page the user was on.
 * A button may set `beforeExport(dt)`, returning a promise, to prepare data the export needs.
 */

'use strict';

export function exportAllRows(e, dt, button, config, cb) {
  const self = this;
  const settings = dt.settings()[0];
  const oldStart = settings._iDisplayStart;
  const exportType = ['csv', 'excel', 'pdf'].find(type => button[0].classList.contains('buttons-' + type));
  const exportAction = $.fn.dataTable.ext.buttons[exportType + 'Html5'].action;

  dt.one('preXhr', function (e, s, data) {
    // `length: -1` breaks MySQL `offset` queries, so request the total count instead
    data.start = 0;
    data.length = Math.max(dt.page.info().recordsTotal, 1);

    dt.one('preDraw', function () {
      const run = () => {
        exportAction.call(self, e, dt, button, config, cb);

        dt.one('preXhr', function (e, s, data) {
          settings._iDisplayStart = oldStart;
          data.start = oldStart;
        });
        setTimeout(() => dt.ajax.reload(null, false), 0);
      };

      // `beforeExport(dt)` may return a promise (e.g. loading pictures to embed); export once it settles.
      const prepared = typeof config.beforeExport === 'function' ? config.beforeExport(dt) : null;
      if (prepared && typeof prepared.then === 'function') {
        prepared.then(run, run);
      } else {
        run();
      }

      // skip drawing the full data set
      return false;
    });
  });

  dt.ajax.reload(null, false);
}
