/**
 * Page User List
 */

'use strict';

// Datatable (jquery)
$(function () {
  // Variable declaration for table
  var dt_user_table = $('.datatables-users'),
    select2 = $('.select2'),
    userView = baseUrl + 'app/user/view/account',
    offCanvasForm = $('#offcanvasAddUser');

  if (select2.length) {
    var $this = select2;
    select2Focus($this);
    $this.wrap('<div class="position-relative"></div>').select2({
      placeholder: 'Select Country',
      dropdownParent: $this.parent()
    });
  }

  // ajax setup
  $.ajaxSetup({
    headers: {
      'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
    }
  });
  console.log($('#factoryId').val())
  // Users datatable
  if (dt_user_table.length) {
    var dt_user = dt_user_table.DataTable({
      processing: true,
      serverSide: true,
      ajax: {
        url: baseUrl + 'show-all-employee/' + $('#factoryId').val()
      },
      columns: [
        // columns according to JSON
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
        { "defaultContent": "-", "targets": "_all" },
        {
          // Actions
          targets: 0,
          searchable: true,
          orderable: false,
          render: function (data, type, full, meta) {
            return data;
          }
        },
        {
          // Actions
          targets: 4,
          searchable: true,
          orderable: true,
          render: function (data, type, full, meta) {
            console.log(full);
            return data;
          }
        },
        // {
        //   searchable: false,
        //   orderable: false,
        //   targets: 1,
        //   render: function (data, type, full, meta) {
        //     return `<span>${full.fake_id}</span>`;
        //   }
        // },
        // {
        //   // For Responsive
        //   className: 'control',
        //   searchable: false,
        //   orderable: false,
        //   responsivePriority: 2,
        //   targets: 0,
        //   render: function (data, type, full, meta) {
        //     console.log(full);
        //     return '';
        //   }
        // },
        {
          // User full name
          targets: 1,
          responsivePriority: 4,
          render: function (data, type, full, meta) {
            var $name = full['name'];

            // For Avatar badge
            var stateNum = Math.floor(Math.random() * 6);
            var states = ['success', 'danger', 'warning', 'info', 'dark', 'primary', 'secondary'];
            var $state = states[stateNum],
              $name = full['name'],
              $initials = $name.match(/\b\w/g) || [],
              $output;
            $initials = (($initials.shift() || '') + ($initials.pop() || '')).toUpperCase();
            $output = '<span class="avatar-initial rounded-circle bg-label-' + $state + '">' + $initials + '</span>';

            // Creates full output for row
            if(full['role'] == 2){
              var $row_output =
                '<div class="d-flex justify-content-start align-items-center user-name">' +
                '<div class="avatar-wrapper">' +
                '<div class="avatar avatar-sm me-3">' +
                $output +
                '</div>' +
                '</div>' +
                '<div class="d-flex flex-column">' +
                $name +
                '</span>' +
                '</div>' +
                ' <i class="ri-user-3-fill text-primary"></i>' + 
                '</div>';
                return $row_output;
              }else{
                var $row_output =
                '<div class="d-flex justify-content-start align-items-center user-name">' +
                '<div class="avatar-wrapper">' +
                '<div class="avatar avatar-sm me-3">' +
                $output +
                '</div>' +
                '</div>' +
                '<div class="d-flex flex-column">' +
                $name +
                '</span>' +
                '</div>' +
                '</div>';
              return $row_output;;
            }
          }
        },
        // {
        //   // User email
        //   targets: 3,
        //   render: function (data, type, full, meta) {
        //     var $email = full['email'];
        //     return '<span class="user-email">' + $email + '</span>';
        //   }
        // },
        // {
        //   // email verify
        //   targets: 4,
        //   className: 'text-center',
        //   render: function (data, type, full, meta) {
        //     var $verified = full['email_verified_at'];
        //     return `${
        //       $verified
        //         ? '<i class="ri-shield-check-line ri-24px text-success"></i>'
        //         : '<i class="ri-shield-line ri-24px text-danger" ></i>'
        //     }`;
        //   }
        // },
        {
          // Actions
          targets: -1,
          title: 'Actions',
          searchable: false,
          orderable: false,
          render: function (data, type, full, meta) {
            return (
              '<div class="d-flex align-items-center gap-50">' +
              `<button class="btn btn-sm btn-icon edit-record btn-text-secondary rounded-pill waves-effect" data-id="${full['id']}" data-bs-toggle="offcanvas" data-bs-target="#offcanvasAddUser"><i class="ri-edit-box-line ri-20px"></i></button>` +
              `<button class="btn btn-sm btn-icon delete-record btn-text-secondary rounded-pill waves-effect" data-id="${full['id']}"><i class="ri-delete-bin-7-line ri-20px"></i></button>` +
              '<button class="btn btn-sm btn-icon btn-text-secondary rounded-pill waves-effect dropdown-toggle hide-arrow" data-bs-toggle="dropdown"><i class="ri-more-2-line ri-20px"></i></button>' +
              '<div class="dropdown-menu dropdown-menu-end m-0">' +
              `<button class="dropdown-item change-password-btn" data-id="${full['id']}" >Change Password</button>` +
              '<a href="#" class="dropdown-item">View</a>' +
              '<a href="#" class="dropdown-item">Suspend</a>' +
              '</div>' +
              '</div>'
            );
          }
          
        }
      ],
      order: [[2, 'desc']],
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
      lengthMenu: [7, 10, 20, 50, 70, 100], //for length of menu
      language: {
        sLengthMenu: '_MENU_',
        search: '',
        searchPlaceholder: 'Search',
        info: 'Displaying _START_ to _END_ of _TOTAL_ entries'
      },
      // Buttons with Dropdown
      buttons: [
        {
          className: 'btn btn-outline-secondary waves-effect waves-light',
          text: '<i class="ri-download-2-line ri-16px me-2"></i><span class="d-none d-sm-inline-block">Export </span>',
          attr: {
            onclick: "window.location.href='/export-users'"
          },
        },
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
      ],
      // For responsive popup
      responsive: {
        details: {
          display: $.fn.dataTable.Responsive.display.modal({
            header: function (row) {
              var data = row.data();
              return 'Details of ' + data['name'];
            }
          }),
          type: 'column',
          renderer: function (api, rowIdx, columns) {
            var data = $.map(columns, function (col, i) {
              return col.title !== '' // ? Do not show row in modal popup if title is blank (for check box)
                ? '<tr data-dt-row="' +
                    col.rowIndex +
                    '" data-dt-column="' +
                    col.columnIndex +
                    '">' +
                    '<td>' +
                    col.title +
                    ':' +
                    '</td> ' +
                    '<td>' +
                    col.data +
                    '</td>' +
                    '</tr>'
                : '';
            }).join('');

            return data ? $('<table class="table"/><tbody />').append(data) : false;
          }
        }
      },
      initComplete: function () {
        // Adding role filter once table initialized
        this.api()
          .columns(8)
          .every(function () {
            var column = this;
            var select = $(
              '<select id="UserRole" class="form-select text-capitalize"><option value=""> Select Role </option></select>'
            )
              .appendTo('.user_role')
              .on('change', function () {
                var val = $.fn.dataTable.util.escapeRegex($(this).val());
                column.search(val ? '^' + val + '$' : '', true, false).draw();
              });

            column
              .data()
              .unique()
              .sort()
              .each(function (d, j) {
                select.append('<option value="' + d + '">' + d + '</option>');
              });
          });
        // Adding responsive class to button container
        $('.dt-action-buttons').addClass('flex-wrap');
      }
    });
  }
  $(document).on('click', '.change-password-btn', function() {
    var userId = $(this).data('id');
    console.log('id', userId)
    // Set the user ID in the offcanvas form or modal
    $('#change_id').val(userId);
    // Show the offcanvas modal
    var offcanvas = new bootstrap.Offcanvas($('#changePasswordOffcanvas'));
    offcanvas.show();
  });
  // Delete Record
  $(document).on('click', '.delete-record', function () {
    var user_id = $(this).data('id'),
      dtrModal = $('.dtr-bs-modal.show');

    // hide responsive modal in small screen
    if (dtrModal.length) {
      dtrModal.modal('hide');
    }

    // sweetalert for confirmation of delete
    Swal.fire({
      title: 'Are you sure?',
      text: "You won't be able to revert this!",
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: 'Yes, delete it!',
      customClass: {
        confirmButton: 'btn btn-primary me-3',
        cancelButton: 'btn btn-label-secondary'
      },
      buttonsStyling: false
    }).then(function (result) {
      if (result.value) {
        // delete the data
        $.ajax({
          type: 'DELETE',
          url: `${baseUrl}user-list/${user_id}`,
          success: function () {
            dt_user.draw();
            // success sweetalert
            Swal.fire({
              icon: 'success',
              title: 'Deleted!',
              text: 'The user has been deleted!',
              customClass: {
                confirmButton: 'btn btn-success'
              }
            });
          },
          error: function (error) {
            Swal.fire({
              icon: 'error', 
              title: 'Cannot Be Deleted!',
              text: 'The entry could not be deleted!',
              customClass: {
                confirmButton: 'btn btn-danger' 
              }
            });
          }
        });

      } else if (result.dismiss === Swal.DismissReason.cancel) {
        Swal.fire({
          title: 'Cancelled',
          text: 'The User is not deleted!',
          icon: 'error',
          customClass: {
            confirmButton: 'btn btn-success'
          }
        });
      }
    });
  });

  // edit record
  $(document).on('click', '.edit-record', function () {
    var user_id = $(this).data('id'),
      dtrModal = $('.dtr-bs-modal.show');

    // hide responsive modal in small screen
    if (dtrModal.length) {
      dtrModal.modal('hide');
    }

    // changing the title of offcanvas
    $('#offcanvasAddUserLabel').html('Edit Employee');

    // get data
    $.get(`${baseUrl}user-list\/${user_id}\/edit`, function (data) {
      console.log(data);
      $('#user_id').val(data.id);
      $('#add-user-fullname').val(data.name);
      $('#add-user-email').val(data.email);
      $('#add-user-contact').val(data.phone);
      $('#add-user-designation').val(data.designation);
      $('#add-user-companyId').val(data.companyId);
      $('#add-user-department').val(data.department);
      $('#add-user-section').val(data.section);
      $('#add-user-gender').val(data.gender);
    });
  });

  // changing the title
  $('.add-new').on('click', function () {
    // $('#user_id').val(''); //reseting input field
    $('#user_id').val(-1); 
    $('#offcanvasAddUserLabel').html('Add Employee');
  });

  // validating form and updating user's data
  const addNewUserForm = document.getElementById('addNewUserForm');

  // user form validation
  const fv = FormValidation.formValidation(addNewUserForm, {
    fields: {
      name: {
        validators: {
          notEmpty: {
            message: 'Please enter fullname'
          }
        }
      },
      email: {
        validators: {
          notEmpty: {
            message: 'Please enter employee email'
          },
          emailAddress: {
            message: 'The value is not a valid email address'
          }
        }
      },
      userContact: {
        validators: {
          notEmpty: {
            message: 'Please enter employee contact'
          }
        }
      },
      designation: {
        validators: {
          notEmpty: {
            message: 'Please enter employee designation'
          }
        }
      },
      companyId: {
        validators: {
          notEmpty: {
            message: 'Please enter employee compant id'
          }
        }
      },
      department: {
        validators: {
          notEmpty: {
            message: 'Please enter employee department'
          }
        }
      },
      section: {
        validators: {
          notEmpty: {
            message: 'Please enter employee section'
          }
        }
      },
      gender: {
        validators: {
          notEmpty: {
            message: 'Please enter employee Gender'
          }
        }
      },
    },
    plugins: {
      trigger: new FormValidation.plugins.Trigger(),
      bootstrap5: new FormValidation.plugins.Bootstrap5({
        // Use this for enabling/changing valid/invalid class
        eleValidClass: '',
        rowSelector: function (field, ele) {
          // field is the field name & ele is the field element
          return '.mb-5';
        }
      }),
      submitButton: new FormValidation.plugins.SubmitButton(),
      // Submit the form when all fields are valid
      // defaultSubmit: new FormValidation.plugins.DefaultSubmit(),
      autoFocus: new FormValidation.plugins.AutoFocus()
    }
  }).on('core.form.valid', function () {
    // adding or updating user when form successfully validate
    //url: baseUrl + 'store-admin/' + $('#factoryId').val()
    $.ajax({
      data: $('#addNewUserForm').serialize(),
      url: baseUrl + 'store-employee/' + $('#factoryId').val(),
      type: 'POST',
      success: function (status) {
        dt_user.draw();
        offCanvasForm.offcanvas('hide');
        console.log('status', status);
        // sweetalert
        Swal.fire({
          icon: 'success',
          title: `Successfully ${status}!`,
          text: `User ${status} Successfully.`,
          customClass: {
            confirmButton: 'btn btn-success'
          }
        });
      },
      error: function (err) {
        offCanvasForm.offcanvas('hide');
        Swal.fire({
          title: 'Duplicate Entry!',
          text: 'Your email should be unique.',
          icon: 'error',
          customClass: {
            confirmButton: 'btn btn-success'
          }
        });
      }
    });
  });

  // clearing form data when offcanvas hidden
  offCanvasForm.on('hidden.bs.offcanvas', function () {
    fv.resetForm(true);
  });

  const phoneMaskList = document.querySelectorAll('.phone-mask');

  // Phone Number
  if (phoneMaskList) {
    phoneMaskList.forEach(function (phoneMask) {
      new Cleave(phoneMask, {
        phone: true,
        phoneRegionCode: 'US'
      });
    });
  }
});
