@extends('layouts/layoutMaster')

@section('title', 'Account settings - Account')

<!-- Vendor Styles -->
@section('vendor-style')
@vite([
  'resources/assets/vendor/libs/select2/select2.scss',
  'resources/assets/vendor/libs/tagify/tagify.scss',
  'resources/assets/vendor/libs/@form-validation/form-validation.scss',
  'resources/assets/vendor/libs/animate-css/animate.scss',
  'resources/assets/vendor/libs/sweetalert2/sweetalert2.scss'
])
@endsection

<!-- Vendor Scripts -->
@section('vendor-script')
@vite([
  'resources/assets/vendor/libs/select2/select2.js',
  'resources/assets/vendor/libs/tagify/tagify.js',
  'resources/assets/vendor/libs/@form-validation/popular.js',
  'resources/assets/vendor/libs/@form-validation/bootstrap5.js',
  'resources/assets/vendor/libs/@form-validation/auto-focus.js',
  'resources/assets/vendor/libs/cleavejs/cleave.js',
  'resources/assets/vendor/libs/cleavejs/cleave-phone.js',
  'resources/assets/vendor/libs/sweetalert2/sweetalert2.js'
])
@endsection

<!-- Page Scripts -->
@section('page-script')
@vite(['resources/assets/js/pages-account-settings-account.js'])
@endsection

@section('content')
<div class="row">
  <div class="col-md-12">
    <div class="nav-align-top">
      <ul class="nav nav-pills flex-column flex-md-row mb-6 gap-2 gap-lg-0">
        <li class="nav-item"><a class="nav-link active" href="javascript:void(0);"><i class="ri-group-line me-2"></i>Account</a></li>
        <li class="nav-item"><a class="nav-link" href="{{url('pages/account-settings-security')}}"><i class="ri-lock-line me-2"></i>Security</a></li>
        {{-- <li class="nav-item"><a class="nav-link" href="{{url('pages/account-settings-billing')}}"><i class="ri-bookmark-line me-2"></i>Billing & Plans</a></li>
        <li class="nav-item"><a class="nav-link" href="{{url('pages/account-settings-notifications')}}"><i class="ri-notification-4-line me-2"></i>Notifications</a></li>
        <li class="nav-item"><a class="nav-link" href="{{url('pages/account-settings-connections')}}"><i class="ri-link-m me-2"></i>Connections</a></li> --}}
      </ul>
    </div>
    <div class="card mb-6">
      <!-- Account -->
    <form id="formAccountSettings" method="post" action="{{route('edit-profile')}}" enctype="multipart/form-data">
      <meta name="csrf-token" content="{{ csrf_token() }}">
      @csrf
      <div class="card-body">
        <div class="d-flex align-items-start align-items-sm-center gap-6">
          <img src={{asset('images/'.$user->imageUrl)}} alt="user-avatar" class="d-block w-px-100 h-px-100 rounded-4" id="uploadedAvatar" />
          <div class="button-wrapper">
            <label for="upload" class="btn btn-primary me-3 mb-4" tabindex="0">
              <span class="d-none d-sm-block">Upload new photo</span>
              <i class="ri-upload-2-line d-block d-sm-none"></i>
              <input type="file" id="upload" name='upload' class="account-file-input" hidden accept="image/png, image/jpeg">
            </label>
            {{-- <button type="button" class="btn btn-outline-danger account-image-reset mb-4">
              <i class="ri-refresh-line d-block d-sm-none"></i>
              <span class="d-none d-sm-block">Reset</span>
            </button> --}}

            <div>Allowed JPG, GIF or PNG. Max size of 800K</div>
          </div>
        </div>
      </div>
      <div class="card-body pt-0">
          <div class="row mt-1 g-5">
            <div class="col-md-6">
              <div class="form-floating form-floating-outline">
                <input class="form-control" type="text" id="fullName" name="fullName" value="{{$user->name}}" autofocus />
                <label for="firstName">Full Name</label>
              </div>
            </div>
            {{-- <div class="col-md-6">
              <div class="form-floating form-floating-outline">
                <input class="form-control" type="text" name="lastName" id="lastName" value="Doe" />
                <label for="lastName">Last Name</label>
              </div>
            </div> --}}
            <div class="col-md-6">
              <div class="form-floating form-floating-outline">
                <input class="form-control" type="text" id="email" name="email" value="{{$user->email}}" placeholder="john.doe@example.com" />
                <label for="email">E-mail</label>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-floating form-floating-outline">
                <input type="text" class="form-control" id="factory_name" name="factory_name" value="{{$user->factory_name}}"/>
                <label for="organization">Factory Name</label>
              </div>
            </div>
            <div class="col-md-6">
              <div class="input-group input-group-merge">
                <div class="form-floating form-floating-outline">
                  <input type="text" id="phone" name="phone" class="form-control" value="{{$user->phone}}"/>
                  <label for="phoneNumber">Phone Number</label>
                </div>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-floating form-floating-outline">
                <input type="text" class="form-control" id="designation" name="designation" value="{{$user->designation}}"/>
                <label for="address">Designation</label>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-floating form-floating-outline">
                <input class="form-control" type="text" id="department" name="department" value="{{$user->department}}"/>
                <label for="state">Department</label>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-floating form-floating-outline">
                <input type="text" class="form-control" id="countryCode" name="countryCode" maxlength="6" value="{{$user->countryCode}}"/>
                <label for="zipCode">Country Code</label>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-floating form-floating-outline">
                <select id="gender" name='gender' class="select2 form-select">
                  <option value="male" {{ $user->gender == 'male' ? 'selected' : '' }}>Male</option>
                  <option value="female" {{ $user->gender == 'female' ? 'selected' : '' }}>Female</option>
                </select>
                <label for="country">Gender</label>
              </div>
            </div>
          </div>
          <div class="mt-6">
            <div id="unsavedChangesWarning" class="alert alert-danger mb-3" role="alert" style="display: none;">
              <i class="ri-error-warning-line me-2"></i>
              <span><strong>Changes are not saved!</strong></span>
            </div>
            <div id="savedChangesMessage" class="alert alert-success mb-3" role="alert" style="display: none;">
              <i class="ri-checkbox-circle-line me-2"></i>
              <span><strong>Changes saved successfully!</strong></span>
            </div>
            <button type="submit" class="btn btn-primary me-3" id="saveChangesBtn">Save changes</button>
            {{-- <button type="reset" class="btn btn-outline-secondary">Reset</button> --}}
          </div>
        </div>
        <!-- /Account -->
      </div>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('formAccountSettings');
    if (!form) return;

    const uploadInput = document.getElementById('upload');
    const uploadedAvatar = document.getElementById('uploadedAvatar');
    const unsavedWarning = document.getElementById('unsavedChangesWarning');
    const savedMessage = document.getElementById('savedChangesMessage');
    const saveBtn = document.getElementById('saveChangesBtn');
    const baseUrl = (document.documentElement.getAttribute('data-base-url') || window.location.origin) + '/';

    // Baseline (last saved) value of every non-file field.
    let originalValues = {};

    function fields() {
        return form.querySelectorAll('input, select, textarea');
    }

    function snapshot() {
        originalValues = {};
        fields().forEach(function (input) {
            if (input.type !== 'file' && input.name && input.name !== '_token') {
                originalValues[input.name] = input.value;
            }
        });
    }

    function hasChanges() {
        var changed = false;
        fields().forEach(function (input) {
            if (input.type !== 'file' && input.name && input.name !== '_token') {
                if (input.value !== originalValues[input.name]) changed = true;
            }
        });
        // A picked image file also counts as an unsaved change.
        if (uploadInput && uploadInput.files && uploadInput.files.length > 0) changed = true;
        return changed;
    }

    // Red banner while there are pending edits.
    function reflectChanges() {
        if (hasChanges()) {
            if (savedMessage) savedMessage.style.display = 'none';
            if (unsavedWarning) unsavedWarning.style.display = '';
        } else if (unsavedWarning) {
            unsavedWarning.style.display = 'none';
        }
    }

    // Green banner once everything is persisted.
    function reflectSaved() {
        if (unsavedWarning) unsavedWarning.style.display = 'none';
        if (savedMessage) savedMessage.style.display = '';
    }

    snapshot();

    // Detect edits on text fields and the gender select.
    fields().forEach(function (input) {
        if (input.type !== 'file' && input.name !== '_token') {
            input.addEventListener('input', reflectChanges);
            input.addEventListener('change', reflectChanges);
        }
    });

    // Image: live preview + mark as unsaved.
    if (uploadInput && uploadedAvatar) {
        uploadInput.addEventListener('change', function (event) {
            var file = event.target.files[0];
            if (!file) { reflectChanges(); return; }
            if (!file.type.startsWith('image/')) {
                uploadInput.value = '';
                if (window.Swal) {
                    Swal.fire({ icon: 'error', title: 'Invalid file type', text: 'Please select a valid image file (JPG, PNG or GIF).', customClass: { confirmButton: 'btn btn-danger' } });
                } else {
                    alert('Please select a valid image file (JPG, PNG or GIF).');
                }
                return;
            }
            var reader = new FileReader();
            reader.onload = function (e) { uploadedAvatar.src = e.target.result; };
            reader.readAsDataURL(file);
            reflectChanges();
        });
    }

    // Save through AJAX so the page stays put and the red banner can be
    // swapped for the green one in place (covers both fields and image).
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (saveBtn) saveBtn.disabled = true;

        fetch(form.getAttribute('action'), {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            body: new FormData(form)
        })
            .then(function (res) {
                return res.json().catch(function () { return {}; }).then(function (data) {
                    if (!res.ok) { throw { status: res.status, data: data }; }
                    return data;
                });
            })
            .then(function (data) {
                // Show the persisted image so it's confirmed saved, not just previewed.
                if (data && data.imageUrl && uploadedAvatar) {
                    uploadedAvatar.src = baseUrl + data.imageUrl + '?t=' + new Date().getTime();
                }
                if (uploadInput) uploadInput.value = '';
                snapshot();     // current values become the new saved baseline
                reflectSaved(); // hide red, show green
            })
            .catch(function (errObj) {
                var msg = 'An error occurred while saving. Please try again.';
                var data = errObj && errObj.data;
                if (errObj && errObj.status === 422 && data && data.errors) {
                    msg = Object.keys(data.errors).map(function (k) { return data.errors[k].join(' '); }).join(' ');
                }
                if (window.Swal) {
                    Swal.fire({ icon: 'error', title: 'Not saved', text: msg, customClass: { confirmButton: 'btn btn-danger' } });
                } else {
                    alert(msg);
                }
            })
            .finally(function () {
                if (saveBtn) saveBtn.disabled = false;
            });
    });
});
</script>

@endsection
