/**
 * Page User List
 */

'use strict';

import { exportAllRows } from './datatable-export-all';

// Datatable (jquery)
import { stringify } from 'ajv';

$(function () {
  // Variable declaration for table
  
  var dt_user_table = $('.datatables-users'),
    select2 = $('.select2'),
    userView = 'show-admins',
    department = 'show-departments',
    suspand = 'suspand-factory',
    unsuspand = 'unsuspand-factory',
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

  // Users datatable
  if (dt_user_table.length) {
    var dt_user = dt_user_table.DataTable({
      processing: true,
      serverSide: true,
      ajax: {
        url: baseUrl + 'factory-list'
      },
      columns: [
        // columns according to JSON
        { data: 'name' },
        { data: 'location' },
        { data: 'number_of_workers' },
        { data: 'time_zone' },
        { data: 'ticketAccess' },
        { data: 'action' }
      ],

      columnDefs: [
        { "defaultContent": "-", "targets": "_all" },
        {
           // For Responsive
           targets: 0,
           render: function (data, type, full, meta) {
            if(full['suspand'] == 1) return `${data} <i class="ri-forbid-line text-danger"></i>`;
            else return data;
           }
         },
         /*{
           searchable: false,
           orderable: false,
           targets: 1,
           /!*render: function (data, type, full, meta) {
             return `<span>${full.fake_id}</span>`;
           }*!/
         },
         {
           // User full name
           targets: 2,
           responsivePriority: 4,
           render: function (data, type, full, meta) {
             var $name = full['title'];

             // For Avatar badge
             var stateNum = Math.floor(Math.random() * 6);
             var states = ['success', 'danger', 'warning', 'info', 'dark', 'primary', 'secondary'];
             var $state = states[stateNum],
               $name = full['title'],
               $initials = $name.match(/\b\w/g) || [],
               $output;
             $initials = (($initials.shift() || '') + ($initials.pop() || '')).toUpperCase();
             $output = '<span class="avatar-initial rounded-circle bg-label-' + $state + '">' + $initials + '</span>';

             // Creates full output for row
             var $row_output =
               '<div class="d-flex justify-content-start align-items-center user-name">' +
               '<div class="avatar-wrapper">' +
               '<div class="avatar avatar-sm me-3">' +
               $output +
               '</div>' +
               '</div>' +
               '<div class="d-flex flex-column">' +
               '<a href="' +
               userView +
               '" class="text-truncate text-heading"><span class="fw-medium">' +
               $name +
               '</span></a>' +
               '</div>' +
               '</div>';
             return $row_output;
           }
         },
         {
           // User email
           targets: 3,
           render: function (data, type, full, meta) {
             var $email = full['email'];
             return '<span class="user-email">' + $email + '</span>';
           }
         },
         {
           // email verify
           targets: 4,
           className: 'text-center',
           render: function (data, type, full, meta) {
             var $verified = full['email_verified_at'];
             return `${
               $verified
                 ? '<i class="ri-shield-check-line ri-24px text-success"></i>'
                 : '<i class="ri-shield-line ri-24px text-danger" ></i>'
             }`;
           }
         },*/
        {
          // Actions
          targets: -1,
          title: 'Actions',
          searchable: false,
          orderable: false,
          render: function (data, type, full, meta) {
            var idd = full['id'];
            return (
              '<div class="d-flex align-items-center gap-50">' +
              `<button class="btn btn-sm btn-icon edit-record btn-text-secondary rounded-pill waves-effect" data-id="${full['id']}" data-bs-toggle="offcanvas" data-bs-target="#offcanvasAddUser"><i class="ri-edit-box-line ri-20px"></i></button>` +
              `<button class="btn btn-sm btn-icon delete-record btn-text-secondary rounded-pill waves-effect" data-id="${full['id']}"><i class="ri-delete-bin-7-line ri-20px"></i></button>` +
              '<button class="btn btn-sm btn-icon btn-text-secondary rounded-pill waves-effect dropdown-toggle hide-arrow" data-bs-toggle="dropdown"><i class="ri-more-2-line ri-20px"></i></button>' +
              '<div class="dropdown-menu dropdown-menu-end m-0">' +
              '<a href="' + userView + '/' + idd + '" class="dropdown-item">Add Admins</a>' +
              '<a href="' + department + '/' + idd + '" class="dropdown-item">Add Department</a>' +
              '<a href="' + suspand + '/' + idd + '" class="dropdown-item">Suspend</a>' +
              '<a href="' + unsuspand + '/' + idd + '" class="dropdown-item">Unsuspend</a>' +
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
          extend: 'collection',
          className: 'btn btn-outline-secondary dropdown-toggle waves-effect waves-light',
          text: '<i class="ri-upload-2-line ri-16px me-2"></i><span class="d-none d-sm-inline-block">Export </span>',
          buttons: [
            {
              extend: 'csv',
              action: exportAllRows,
              title: 'Factories',
              text: '<i class="ri-file-text-line me-1" ></i>Csv',
              className: 'dropdown-item',
              exportOptions: {
                columns: [1, 2, 3, 4, 5],
                // prevent avatar to be print
                format: {
                  body: function (inner, coldex, rowdex) {
                    if (inner.length <= 0) return inner;
                    var el = $.parseHTML(inner);
                    var result = '';
                    $.each(el, function (index, item) {
                      if (item.classList !== undefined && item.classList.contains('user-name')) {
                        result = result + item.lastChild.firstChild.textContent;
                      } else if (item.innerText === undefined) {
                        result = result + item.textContent;
                      } else result = result + item.innerText;
                    });
                    return result;
                  }
                }
              }
            },
            {
              extend: 'excel',
              action: exportAllRows,
              title: 'Factories',
              text: '<i class="ri-file-excel-line me-1"></i>Excel',
              className: 'dropdown-item',
              exportOptions: {
                columns: [1, 2, 3, 4, 5],
                // prevent avatar to be display
                format: {
                  body: function (inner, coldex, rowdex) {
                    if (inner.length <= 0) return inner;
                    var el = $.parseHTML(inner);
                    var result = '';
                    $.each(el, function (index, item) {
                      if (item.classList !== undefined && item.classList.contains('user-name')) {
                        result = result + item.lastChild.firstChild.textContent;
                      } else if (item.innerText === undefined) {
                        result = result + item.textContent;
                      } else result = result + item.innerText;
                    });
                    return result;
                  }
                }
              }
            },
            {
              extend: 'pdf',
              action: exportAllRows,
              title: 'Factories',
              text: '<i class="ri-file-pdf-line me-1"></i>Pdf',
              className: 'dropdown-item',
              exportOptions: {
                columns: [1, 2, 3, 4, 5],
                // prevent avatar to be display
                format: {
                  body: function (inner, coldex, rowdex) {
                    if (inner.length <= 0) return inner;
                    var el = $.parseHTML(inner);
                    var result = '';
                    $.each(el, function (index, item) {
                      if (item.classList !== undefined && item.classList.contains('user-name')) {
                        result = result + item.lastChild.firstChild.textContent;
                      } else if (item.innerText === undefined) {
                        result = result + item.textContent;
                      } else result = result + item.innerText;
                    });
                    return result;
                  }
                }
              }
            }
          ]
        },
        {
          text: '<i class="ri-add-line ri-16px me-0 me-sm-2 align-baseline"></i><span class="d-none d-sm-inline-block">Add New Factory</span>',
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
      }
    });
  }

  // Delete Record
  $(document).on('click', '.delete-record', function () {
    var data_id = $(this).data('id'),
      dtrModal = $('.dtr-bs-modal.show');
    //send the varification email code
    const randomNumber = Math.floor(1000 + Math.random() * 9000);
    const formDataRand = new FormData();
    formDataRand.append('rand', randomNumber);
    console.log('rand', randomNumber)
    $.ajax({
      data: formDataRand,
      url: `${baseUrl}confirm-delete`,
      type: 'POST',
      processData: false,
      contentType: false,
      success: function (status) {
        console.log(status)
      },
      error: function (error) {
        console.log(error);
      }
    });
    // hide responsive modal in small screen
    if (dtrModal.length) {
      dtrModal.modal('hide');
    }

    // sweetalert for confirmation of delete
    Swal.fire({
      ttitle: 'Are you sure?',
      text: "Please enter the verification code to confirm deletion!",
      icon: 'warning',
      input: 'text',
      inputPlaceholder: 'Enter 4 Digit Code',
      showCancelButton: true,
      confirmButtonText: 'Yes, delete it!',
      customClass: {
        confirmButton: 'btn btn-primary me-3',
        cancelButton: 'btn btn-label-secondary'
      },
      buttonsStyling: false
    }).then(function (result) {
      if (result.value == randomNumber) {
        // delete the data
        $.ajax({
          type: 'DELETE',
          url: `${baseUrl}factory-list/${data_id}`,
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
    var data_id = $(this).data('id'),
      dtrModal = $('.dtr-bs-modal.show');
    
    // hide responsive modal in small screen
    if (dtrModal.length) {
      dtrModal.modal('hide');
    }

    // changing the title of offcanvas
    $('#offcanvasAddUserLabel').html('Edit Factory');

    // get data
    $.get(`${baseUrl}factory-list\/${data_id}\/edit`, function (data) {
      $('#data_id').val(data.id);
      $('#factory-name').val(data.name);
      $('#factory-location').val(data.location);
      $('#factory-wokerNumbers').val(data.number_of_workers);
      $('#factory-zone').val(data.time_zone);
      $('#factory-access').val(data.ticketAccess);
    });
  });

  // changing the title
  $('.add-new').on('click', function () {
    $('#data_id').val(-1); //reseting input field
    $('#offcanvasAddUserLabel').html('Add Factory');
  });

  // validating form and updating user's data
  const addNewUserForm = document.getElementById('addNewUserForm');

  // user form validation
  const fv = FormValidation.formValidation(addNewfactoryForm, {
    fields: {
      name: {
        validators: {
          notEmpty: {
            message: 'Please enter name'
          }
        }
      },
      location: {
        validators: {
          notEmpty: {
            message: 'Please enter location'
          }
        }
      },
      wokerNumbers: {
        validators: {
          notEmpty: {
            message: 'Please enter Number Of Workers'
          }
        }
      },
      ticketAccess: {
        validators: {
          notEmpty: {
            message: 'Please enter Access Token'
          }
        }
      },
      time_zone: {
        validators: {
          notEmpty: {
            message: 'Please enter Time Zone'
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
    // console.log($('#addNewfactoryForm').serialize());
    const formData = new FormData();
    
    const input = document.getElementById('factory-image');
    const file = input.files[0];
    
    if(file){
      formData.append('image', file);
    }

    formData.append('name', $('#factory-name').val());
    formData.append('id', $('#data_id').val());
    formData.append('location', $('#factory-location').val());
    formData.append('workerNumbers', $('#factory-wokerNumbers').val());
    formData.append('time_zone', $('#factory-zone').val());
    formData.append('ticketAccess', $('#factory-access').val());

    console.log(formData);

    $.ajax({
      data: formData,
      url: `${baseUrl}factory-list`,
      type: 'POST',
      processData: false,
      contentType: false,
      success: function (status) {
        dt_user.draw();
        offCanvasForm.offcanvas('hide');
        $('#factory-image').val('');
        console.log(status);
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
        console.log('err', err)
        $('#factory-image').val('');
        offCanvasForm.offcanvas('hide');
        Swal.fire({
          title: 'Something went wrong!',
          text: 'Please try again.',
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
