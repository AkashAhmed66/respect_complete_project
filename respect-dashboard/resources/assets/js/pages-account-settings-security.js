/**
 * Account settings - change the signed-in user's password.
 */

'use strict';

document.addEventListener('DOMContentLoaded', function () {
  const form = document.querySelector('#formAccountSettings');
  if (!form) return;

  const submitButton = form.querySelector('button[type="submit"]');

  FormValidation.formValidation(form, {
    fields: {
      currentPassword: {
        validators: {
          notEmpty: { message: 'Enter your current password' }
        }
      },
      newPassword: {
        validators: {
          notEmpty: { message: 'Enter a new password' },
          stringLength: { min: 8, message: 'Use at least 8 characters' }
        }
      },
      confirmPassword: {
        validators: {
          notEmpty: { message: 'Repeat the new password' },
          identical: {
            compare: function () {
              return form.querySelector('[name="newPassword"]').value;
            },
            message: 'The two new passwords do not match'
          }
        }
      }
    },
    plugins: {
      trigger: new FormValidation.plugins.Trigger(),
      bootstrap5: new FormValidation.plugins.Bootstrap5({ eleValidClass: '', rowSelector: '.col-md-6' }),
      submitButton: new FormValidation.plugins.SubmitButton(),
      autoFocus: new FormValidation.plugins.AutoFocus()
    },
    init: instance => {
      instance.on('plugins.message.placed', function (e) {
        if (e.element.parentElement.classList.contains('input-group')) {
          e.element.parentElement.insertAdjacentElement('afterend', e.messageElement);
        }
      });
    }
  }).on('core.form.valid', function () {
    submitButton.disabled = true;

    $.ajax({
      data: $(form).serialize(),
      url: `${baseUrl}change-profile-password`,
      type: 'POST',
      success: function (status) {
        if (Number(status) === 1) {
          form.reset();
          Swal.fire({
            icon: 'success',
            title: 'Password changed',
            text: 'Use the new password the next time you sign in.',
            customClass: { confirmButton: 'btn btn-primary' }
          });
        } else {
          Swal.fire({
            icon: 'error',
            title: 'Password not changed',
            text: 'The current password is wrong, or the new passwords do not match.',
            customClass: { confirmButton: 'btn btn-primary' }
          });
        }
      },
      error: function (xhr) {
        const message = xhr.responseJSON?.message ?? 'Try again in a moment.';
        Swal.fire({
          icon: 'error',
          title: 'Password not changed',
          text: message,
          customClass: { confirmButton: 'btn btn-primary' }
        });
      },
      complete: function () {
        submitButton.disabled = false;
      }
    });
  });
});
