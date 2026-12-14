/**
 * Account Settings - Account
 *
 * NOTE: Change-detection, image preview and the AJAX save for #formAccountSettings
 * (including the red "Changes are not saved" / green "Changes saved successfully"
 * banners) are handled inline in pages-account-settings-account.blade.php so the
 * banners stay in sync with the submit. Only the Select2 enhancement lives here to
 * avoid a second, competing submit handler on the same form.
 */

'use strict';

// Select2 (jquery)
$(function () {
  var select2 = $('.select2');

  if (select2.length) {
    select2.each(function () {
      var $this = $(this);
      select2Focus($this);
      $this.wrap('<div class="position-relative"></div>');
      $this.select2({
        dropdownParent: $this.parent()
      });
    });
  }
});
