@extends('layouts/layoutMaster')

@section('title', 'Organization Management')

<!-- Vendor Styles -->
@section('vendor-style')
@vite([
  'resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss',
  'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss',
  'resources/assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.scss',
  'resources/assets/vendor/libs/@form-validation/form-validation.scss',
  'resources/assets/vendor/libs/animate-css/animate.scss',
  'resources/assets/vendor/libs/sweetalert2/sweetalert2.scss'
])
@endsection

<!-- Vendor Scripts -->
@section('vendor-script')
@vite([
  'resources/assets/vendor/libs/moment/moment.js',
  'resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js',
  'resources/assets/vendor/libs/@form-validation/popular.js',
  'resources/assets/vendor/libs/@form-validation/bootstrap5.js',
  'resources/assets/vendor/libs/@form-validation/auto-focus.js',
  'resources/assets/vendor/libs/sweetalert2/sweetalert2.js'
])
@endsection

<!-- Page Scripts -->
@section('page-script')
@vite(['resources/js/factory-management.js'])
@endsection

@section('content')

<div class="row g-6 mb-6">
  <div class="col-sm-6 col-xl-4">
    <div class="card">
      <div class="card-body">
        <div class="d-flex justify-content-between">
          <div class="me-1">
            <p class="text-heading mb-1">Factory</p>
            <div class="d-flex align-items-center">
              <h4 class="mb-1 me-2">{{$factory_count}}</h4>
              <p class="text-success mb-1">(100%)</p>
            </div>
            <small class="mb-0">Total Factory</small>
          </div>
          <div class="avatar">
            <div class="avatar-initial bg-label-primary rounded-3">
              <div class="ri-user-line ri-26px"></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-4">
    <div class="card">
      <div class="card-body">
        <div class="d-flex justify-content-between">
          <div class="me-1">
            <p class="text-heading mb-1">Activated Factories</p>
            <div class="d-flex align-items-center">
              <h4 class="mb-1 me-1">{{$activated_factory}}</h4>
              <p class="text-success mb-1">(100%)</p>
            </div>
            <small class="mb-0">Recent analytics</small>
          </div>
          <div class="avatar">
            <div class="avatar-initial bg-label-success rounded-3">
              <div class="ri-user-follow-line ri-26px"></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-4">
    <div class="card">
      <div class="card-body">
        <div class="d-flex justify-content-between">
          <div class="me-1">
            <p class="text-heading mb-1">Suspended Factories</p>
            <div class="d-flex align-items-center">
              <h4 class="mb-1 me-1">{{$suspended_factory}}</h4>
              <p class="text-danger mb-1">(0%)</p>
            </div>
            <small class="mb-0">Recent analytics</small>
          </div>
          <div class="avatar">
            <div class="avatar-initial bg-label-danger rounded-3">
              <div class="ri-group-line ri-26px"></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>


</div>
@if (session('success'))
  <div class="alert alert-success card">
      {{ session('success') }}
  </div>
@endif
<!-- Factory List Table -->
<div class="card">
  <div class="card-header pb-0">
    <h5 class="card-title mb-0">Search Filter</h5>
  </div>
  <div class="card-datatable table-responsive">
    <table class="datatables-users table" data-can-manage="{{ auth()->user()->can('factories.manage') ? 1 : 0 }}">
      <thead>
        <tr>
          <th>Name</th>
          <th>Location</th>
          <th>Number Of Workers</th>
          <th>Time Zone</th>
          <th>Ticket Access</th>
          <th>Actions</th>
        </tr>
      </thead>
    </table>
  </div>

  @can('factories.manage')
  <!-- Offcanvas to add or edit a factory -->
  <div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasAddUser" aria-labelledby="offcanvasAddUserLabel">
    <div class="offcanvas-header border-bottom">
      <h5 id="offcanvasAddUserLabel" class="offcanvas-title">Add Factory</h5>
      <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body mx-0 flex-grow-0 h-100">
      <form class="add-new-user pt-0" id="addNewfactoryForm">
        <input type="hidden" name="id" id="data_id">
        <div class="form-floating form-floating-outline mb-5">
          <input type="text" class="form-control" id="factory-name" placeholder="NBM International LTD" name="name" aria-label="Factory name" />
          <label for="factory-name">Name</label>
        </div>
        <div class="form-floating form-floating-outline mb-5">
          <input type="text" id="factory-location" class="form-control" placeholder="Uttara, Dhaka, Bangladesh" aria-label="Location" name="location" />
          <label for="factory-location">Location</label>
        </div>
        <div class="form-floating form-floating-outline mb-5">
          <input type="number" min="0" step="1" id="factory-workerNumbers" class="form-control" placeholder="10000" aria-label="Number of workers" name="workerNumbers" />
          <label for="factory-workerNumbers">Number Of Workers</label>
        </div>
        <div class="form-floating form-floating-outline mb-5">
          <select id="factory-zone" class="form-select" name="time_zone" aria-label="Select Time Zone">
            <option value="Pacific/Midway">Pacific/Midway (UTC-11:00)</option>
            <option value="Pacific/Niue">Pacific/Niue (UTC-11:00)</option>
            <option value="Pacific/Pago_Pago">Pacific/Pago Pago (UTC-11:00)</option>
            <option value="Pacific/Honolulu">Pacific/Honolulu (UTC-10:00)</option>
            <option value="America/Anchorage">America/Anchorage (UTC-09:00)</option>
            <option value="America/Los_Angeles">America/Los_Angeles (UTC-08:00)</option>
            <option value="America/Denver">America/Denver (UTC-07:00)</option>
            <option value="America/Chicago">America/Chicago (UTC-06:00)</option>
            <option value="America/Mexico_City">America/Mexico_City (UTC-06:00)</option>
            <option value="America/New_York">America/New_York (UTC-05:00)</option>
            <option value="America/Toronto">America/Toronto (UTC-05:00)</option>
            <option value="America/Caracas">America/Caracas (UTC-04:00)</option>
            <option value="America/Santiago">America/Santiago (UTC-04:00)</option>
            <option value="America/Sao_Paulo">America/Sao_Paulo (UTC-03:00)</option>
            <option value="Atlantic/South_Georgia">Atlantic/South_Georgia (UTC-02:00)</option>
            <option value="Atlantic/Azores">Atlantic/Azores (UTC-01:00)</option>
            <option value="Europe/London">Europe/London (UTC+00:00)</option>
            <option value="Europe/Paris">Europe/Paris (UTC+01:00)</option>
            <option value="Europe/Berlin">Europe/Berlin (UTC+01:00)</option>
            <option value="Europe/Athens">Europe/Athens (UTC+02:00)</option>
            <option value="Africa/Cairo">Africa/Cairo (UTC+02:00)</option>
            <option value="Africa/Nairobi">Africa/Nairobi (UTC+03:00)</option>
            <option value="Asia/Dubai">Asia/Dubai (UTC+04:00)</option>
            <option value="Asia/Kabul">Asia/Kabul (UTC+04:30)</option>
            <option value="Asia/Karachi">Asia/Karachi (UTC+05:00)</option>
            <option value="Asia/Kolkata">Asia/Kolkata (UTC+05:30)</option>
            <option value="Asia/Dhaka" selected>Asia/Dhaka (UTC+06:00)</option> <!-- Default GMT+6 -->
            <option value="Asia/Yangon">Asia/Yangon (UTC+06:30)</option>
            <option value="Asia/Bangkok">Asia/Bangkok (UTC+07:00)</option>
            <option value="Asia/Shanghai">Asia/Shanghai (UTC+08:00)</option>
            <option value="Asia/Tokyo">Asia/Tokyo (UTC+09:00)</option>
            <option value="Australia/Sydney">Australia/Sydney (UTC+10:00)</option>
            <option value="Pacific/Noumea">Pacific/Noumea (UTC+11:00)</option>
            <option value="Pacific/Auckland">Pacific/Auckland (UTC+12:00)</option>
            <option value="Pacific/Chatham">Pacific/Chatham (UTC+12:45)</option>
            <option value="Pacific/Tongatapu">Pacific/Tongatapu (UTC+13:00)</option>
            <option value="Pacific/Kiritimati">Pacific/Kiritimati (UTC+14:00)</option>
          </select>
          <label for="factory-zone">Time Zone</label>
        </div>
        
        <div class="form-floating form-floating-outline mb-5">
          <select id="factory-access" class="form-select" name="ticketAccess" aria-label="Ticket Access">
            <option value="1">Yes</option>
            <option value="0">No</option>
          </select>
          <label for="factory-access">Ticket Access</label>
          <div class="form-text">No hides Grievances from this factory's dashboard users. Workers can still submit from the app, and super admins still see everything.</div>
        </div>
        <div class="form-floating form-floating-outline mb-5">
          <input type="file" id="factory-image" name="factory-image" class="form-control" accept="image/jpeg,image/png,image/gif,image/webp"/>
          <label for="factory-image">Image - (512 x 512)(recommended)</label>
        </div>
        <button type="submit" class="btn btn-primary me-sm-3 me-1 data-submit">Submit</button>
        <button type="reset" class="btn btn-outline-secondary" data-bs-dismiss="offcanvas">Cancel</button>
      </form>
    </div>
  </div>
  @endcan
</div>
@endsection
