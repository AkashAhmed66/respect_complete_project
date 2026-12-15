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

  // Users datatable
  if (dt_user_table.length) {
    var dt_user = dt_user_table.DataTable({
      processing: true,
      serverSide: true,
      ajax: {
        url: baseUrl + 'tips-list'
      },
      columns: [
        // columns according to JSON
        { data: 'sl' },
        { data: 'title' },
        { data: 'description' },
        { data: 'departments' },
        { data: 'date' },
        { data: 'categoryId' },
        { data: 'link' },
        { data: 'author' },
        { data: 'action' }
      ],

      columnDefs: [
        { "defaultContent": "-", "targets": "_all" },
        {
          // Actions
          targets: 0,
          searchable: false,
          orderable: false,
          render: function (data, type, full, meta) {
            return data;
          }
        },
        {
          searchable: true,
          orderable: true,
          targets: 2,
          render: function (data, type, full, meta) {
            const truncatedText = data.length > 30 ? data.substring(0, 30) + '...' : data;
            return truncatedText;
          }
        },
        {
          searchable: true,
          orderable: true,
          targets: 5,
          render: function (data, type, full, meta) {
            if(data == 1) return 'Financial Literacy';
            if(data == 2) return 'Health And Well-Being';
            if(data == 3) return 'Work Place Safety';
            if(data == 4) return 'People Development';
            if(data == 5) return 'Others';
          }
        },
        {
          searchable: true,
          orderable: true,
          targets: 6,
          render: function (data, type, full, meta) {
            return '<a href="' + data + '" target="_blank">Video Link</a>';
            
          }
        },
        /* {
           // For Responsive
           className: 'control',
           searchable: false,
           orderable: false,
           responsivePriority: 2,
           targets: 0,
           render: function (data, type, full, meta) {
             return '';
           }
         },
         {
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
            var type = "tips";
            var heading = "Tips Summary on " + full['title'];
            var fileName = "Tips_Summary";
            var summary = 'download-summary';
            return (
              '<div class="d-flex align-items-center gap-50">' +
              `<button class="btn btn-sm btn-icon edit-record btn-text-secondary rounded-pill waves-effect" data-id="${full['id']}" data-bs-toggle="offcanvas" data-bs-target="#offcanvasAddUser"><i class="ri-edit-box-line ri-20px"></i></button>` +
              `<button class="btn btn-sm btn-icon delete-record btn-text-secondary rounded-pill waves-effect" data-id="${full['id']}" departments="${full['departments']}"><i class="ri-delete-bin-7-line ri-20px"></i></button>` +
              '<button class="btn btn-sm btn-icon btn-text-secondary rounded-pill waves-effect dropdown-toggle hide-arrow" data-bs-toggle="dropdown"><i class="ri-more-2-line ri-20px"></i></button>' +
              '<div class="dropdown-menu dropdown-menu-end m-0">' +
              '<a href="' + summary + '/' + idd + '/' + type + '/' + heading + '/' + fileName + '" class="dropdown-item"><i class="ri-download-line me-2"></i>Attendees</a>' +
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
          extend: 'collection',
          className: 'btn btn-outline-secondary dropdown-toggle waves-effect waves-light',
          text: '<i class="ri-upload-2-line ri-16px me-2"></i><span class="d-none d-sm-inline-block">Export </span>',
          buttons: [
            {
              extend: 'csv',
              action: exportAllRows,
              title: 'Tips',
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
              title: 'Tips',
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
              title: 'Tips',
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
          text: '<i class="ri-add-line ri-16px me-0 me-sm-2 align-baseline"></i><span class="d-none d-sm-inline-block">Add New Tips</span>',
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
      var departments = $(this).attr('departments');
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
          url: `${baseUrl}tips-list/${data_id}`,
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
            // Additional AJAX call on success
            $.ajax({
              url: `${baseUrl}notification-count-decrease`, // Replace with your actual endpoint
              type: 'POST',
              data: { 
                departments: departments,
                counter : 'tips_count' 
              }, // You can pass any data here
              success: function (response) {
                console.log('Additional AJAX response:', response);
              },
              error: function (error) {
                console.log('Error in additional AJAX call:', error);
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
      $('#user_id').val(data_id);
    // hide responsive modal in small screen
    if (dtrModal.length) {
      dtrModal.modal('hide');
    }

    // changing the title of offcanvas
    $('#offcanvasAddUserLabel').html('Edit Tips');
    function updateField() {
      let checkboxes = document.querySelectorAll('input[name="option"]:checked');
      let selectedValues = [];
      checkboxes.forEach((checkbox) => {
          selectedValues.push(checkbox.value);
      });
      document.getElementById('departments').value = selectedValues.join(",       ");      
    }
    function editCheckboxes(departments) {
      var dep = departments.split(",       ");
      let checkboxes = document.querySelectorAll('input[name="option"]');
      document.getElementById('selectAll').checked = false;     
        checkboxes.forEach((checkbox) => {
            checkbox.checked = false;
        });
        checkboxes.forEach((checkbox) => {
          if (dep.includes(checkbox.value)) {
            checkbox.checked = true;
          }
        });
        updateField();
    }
    // get data
    $.get(`${baseUrl}tips-list\/${data_id}\/edit`, function (data) {
      $('#data_id').val(data.id);
      $('#add-title').val(data.title);
      $('#add-date').val(data.date);
      $('#add-description').val(data.description);
      $('#add-cat').val(data.categoryId);
      $('#add-author').val(data.author);
      $('#add-imageUrl').val(data.imageUrl);
      $('#add-category').val(data.category);
      $('#add-link').val(data.link);
      editCheckboxes(data.departments);
    });
  });

  // changing the title
  $('.add-new').on('click', function () {
    $('#data_id').val(-1); //reseting input field
    $('#offcanvasAddUserLabel').html('Add Tips');
    let checkboxes = document.querySelectorAll('input[type="checkbox"]');
    checkboxes.forEach((checkbox) => {
        checkbox.checked = false;
    });
    updateField();
  });

  // validating form and updating user's data
  const addNewUserForm = document.getElementById('addNewUserForm');

  // user form validation
  const fv = FormValidation.formValidation(addNewTipsForm, {
    fields: {
      title: {
        validators: {
          notEmpty: {
            message: 'Please enter title'
          }
        }
      },
      description: {
        validators: {
          notEmpty: {
            message: 'Please enter description'
          }
        }
      },
      author: {
        validators: {
          notEmpty: {
            message: 'Please enter authority'
          }
        }
      },
      category: {
        validators: {
          notEmpty: {
            message: 'Please enter category'
          }
        }
      },
      departments: {
        validators: {
          notEmpty: {
            message: 'Please enter department'
          }
        }
      }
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

    const formData = new FormData();
    
    const input = document.getElementById('add-image');
    const file = input.files[0];
    
    if(file){
      formData.append('image', file);
    }
    const now = new Date();
    const year = now.getFullYear();
    const month = now.getMonth() + 1;
    const day = now.getDate();
    const formattedDate = `${year}-${month.toString().padStart(2, '0')}-${day.toString().padStart(2, '0')}`;

    formData.append('title', $('#add-title').val());
    formData.append('id', $('#data_id').val());
    formData.append('description', $('#add-description').val());
    formData.append('date', formattedDate);
    formData.append('author', $('#add-author').val());
    formData.append('link', $('#add-link').val());
    formData.append('category', $('#add-cat').val());
    formData.append('departments', $('#departments').val());
    console.log(formData);

    $.ajax({
      data: formData,
      url: `${baseUrl}tips-list`,
      type: 'POST',
      processData: false,
      contentType: false,
      success: function (status) {
        dt_user.draw();
        $('#add-image').val('');
        offCanvasForm.offcanvas('hide');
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
        // Additional AJAX call on success
        $.ajax({
          url: `${baseUrl}notification-count`, // Replace with your actual endpoint
          type: 'POST',
          data: { 
            departments: $('#departments').val(),
            counter : 'tips_count' 
          }, // You can pass any data here
          success: function (response) {
            console.log('Additional AJAX response:', response);
          },
          error: function (error) {
            console.log('Error in additional AJAX call:', error);
          }
        });
      },
      error: function (err) {
        console.log('err', err)
        $('#add-image').val('');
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
