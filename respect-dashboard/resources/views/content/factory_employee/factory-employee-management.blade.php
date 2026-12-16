@extends('layouts/layoutMaster')

@section('title', 'Employee Management')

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
@vite(['resources/js/factory-employee-management.js'])
@endsection

@section('content')

<div class="row g-6 mb-6">
  <div class="col-sm-6 col-xl-4">
    <div class="card">
      <div class="card-body">
        <div class="d-flex justify-content-between">
          <div class="me-1">
            <p class="text-heading mb-1">Employee</p>

            <input type="hidden" id="factoryId" value="{{ $factoryId }}">

            <div class="d-flex align-items-center">
              <h4 class="mb-1 me-2">{{$totalUser}}</h4>
              <p class="text-success mb-1">(100%)</p>
            </div>
            <small class="mb-0">Total Employee</small>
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
            <p class="text-heading mb-1">Verified Employee</p>
            <div class="d-flex align-items-center">
              <h4 class="mb-1 me-1">{{$totalUser}}</h4>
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
            <p class="text-heading mb-1">Duplicate Employee</p>
            <div class="d-flex align-items-center">
              <h4 class="mb-1 me-1">{{$userDuplicates}}</h4>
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
<!-- Employee List Table -->
@if (session('success'))
  <div class="alert alert-success card">
    {{ session('success') }}
  </div>
@endif
@if ($errors->any())
  <div class="alert alert-danger card">
    {{ $errors->first() }}
  </div>
@endif
<div class="card">
  <div class="card-header pb-0">
    <h5 class="card-title mb-4">Search Filter</h5>
    <form id="employee-filters" class="row g-4 align-items-center" autocomplete="off">
      <div class="col-sm-6 col-lg-4 col-xxl-3">
        <div class="form-floating form-floating-outline">
          <input type="search" id="filter-name" name="name" class="form-control" placeholder="Name" maxlength="255">
          <label for="filter-name">Name</label>
        </div>
      </div>
      <div class="col-sm-6 col-lg-4 col-xxl-3">
        <div class="form-floating form-floating-outline">
          <input type="search" id="filter-company-id" name="company_id" class="form-control" placeholder="Company Id" maxlength="100">
          <label for="filter-company-id">Company Id</label>
        </div>
      </div>
      <div class="col-sm-6 col-lg-4 col-xxl-3">
        <div class="form-floating form-floating-outline">
          <input type="search" id="filter-phone" name="phone" class="form-control" placeholder="Phone" maxlength="50">
          <label for="filter-phone">Phone</label>
        </div>
      </div>
      <div class="col-sm-6 col-lg-4 col-xxl-3">
        <div class="form-floating form-floating-outline">
          <input type="search" id="filter-email" name="email" class="form-control" placeholder="Email" maxlength="255">
          <label for="filter-email">Email</label>
        </div>
      </div>
      <div class="col-sm-6 col-lg-4 col-xxl-3">
        <div class="form-floating form-floating-outline">
          <select id="filter-department" name="department" class="form-select">
            <option value="">All departments</option>
            @foreach ($departments as $dep)
            <option value="{{ $dep->name }}">{{ $dep->name }}</option>
            @endforeach
          </select>
          <label for="filter-department">Department</label>
        </div>
      </div>
      <div class="col-sm-6 col-lg-4 col-xxl-3">
        <div class="form-floating form-floating-outline">
          <select id="filter-designation" name="designation" class="form-select">
            <option value="">All designations</option>
            @foreach ($designations as $designation)
            <option value="{{ $designation }}">{{ $designation }}</option>
            @endforeach
          </select>
          <label for="filter-designation">Designation</label>
        </div>
      </div>
      <div class="col-sm-6 col-lg-4 col-xxl-3">
        <div class="form-floating form-floating-outline">
          <select id="filter-gender" name="gender" class="form-select">
            <option value="">All</option>
            <option value="male">Male</option>
            <option value="female">Female</option>
            <option value="other">Other</option>
          </select>
          <label for="filter-gender">Gender</label>
        </div>
      </div>
      @if ($listedRoles->count() > 1)
      <div class="col-sm-6 col-lg-4 col-xxl-3">
        <div class="form-floating form-floating-outline">
          <select id="filter-role" name="role" class="form-select">
            <option value="">All roles</option>
            @foreach ($listedRoles as $role)
            <option value="{{ $role->roleId }}">{{ $role->name }}</option>
            @endforeach
          </select>
          <label for="filter-role">Role</label>
        </div>
      </div>
      @endif
      <div class="col-12 d-flex flex-wrap gap-2">
        <button type="reset" class="btn btn-outline-secondary btn-sm">
          <i class="ri-refresh-line me-1"></i>Clear filters
        </button>
        @can('employees.export')
        <a href="{{ route('export-users') }}" class="btn btn-success btn-sm" id="download-all-employees" title="Download every employee of this factory as an Excel file">
          <i class="ri-file-excel-2-line me-1"></i>Download All Employees
        </a>
        @endcan
      </div>
    </form>
  </div>
  <div class="card-datatable table-responsive">
    <table class="datatables-users table" data-can-manage="{{ auth()->user()->can('employees.manage') ? 1 : 0 }}">
      <thead>
        <tr>
          <th>SL</th>
          <th>User</th>
          <th>Email</th>
          <th>Phone</th>
          <th>Gender</th>
          <th>Designation</th>
          <th>Company Id</th>
          <th>Department</th>
          <th>Actions</th>
        </tr>
      </thead>
    </table>
  </div>
  @can('employees.manage')
  <!-- Offcanvas to add or edit an employee -->
  <div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasAddUser" aria-labelledby="offcanvasAddUserLabel">
    <div class="offcanvas-header border-bottom">
      <h5 id="offcanvasAddUserLabel" class="offcanvas-title">Add Employee</h5>
      <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body mx-0 flex-grow-0 h-100">
      <form class="add-new-user pt-0" id="addNewUserForm">
        <input type="hidden" name="id" id="user_id">
        <div class="form-floating form-floating-outline mb-5">
          <input type="text" class="form-control" id="add-user-fullname" placeholder="John Doe" name="name" aria-label="Full name" />
          <label for="add-user-fullname">Full Name</label>
        </div>
        <div class="form-floating form-floating-outline mb-5">
          <input type="text" class="form-control" id="add-user-designation" placeholder="Designation" name="designation" aria-label="Designation" />
          <label for="add-user-designation">Designation</label>
        </div>
        <div class="form-floating form-floating-outline mb-5">
          <input type="text" class="form-control" id="add-user-companyId" placeholder="NBM-2023-001" name="companyId" aria-label="Company id" />
          <label for="add-user-companyId">Company Id</label>
        </div>
        <div class="form-floating form-floating-outline mb-5">
          <select class="form-select" id="add-user-department" name="department" aria-label="Department">
            <option value="" selected disabled>Select an option</option>
            @foreach ($departments as $dep)
              <option value="{{ $dep->name }}">{{ $dep->name }}</option>
            @endforeach
          </select>
          <label for="add-user-department">Department</label>
        </div>
        <div class="form-floating form-floating-outline mb-5">
          <input type="text" class="form-control" id="add-user-section" placeholder="Sewing" name="section" aria-label="Section" />
          <label for="add-user-section">Section</label>
        </div>
        <div class="form-floating form-floating-outline mb-5">
          <input type="email" id="add-user-email" class="form-control" placeholder="john.doe@example.com" aria-label="Email" name="email" />
          <label for="add-user-email">Email</label>
        </div>
        <div class="form-floating form-floating-outline mb-5">
          <input type="tel" id="add-user-contact" class="form-control" placeholder="+8801748953675" aria-label="Phone" name="userContact" maxlength="15" />
          <label for="add-user-contact">Phone</label>
        </div>
        <div class="form-floating form-floating-outline mb-5">
          <select class="form-select" id="add-user-gender" name="gender" aria-label="Gender">
            <option value="" selected disabled>Select an option</option>
            <option value="male">Male</option>
            <option value="female">Female</option>
            <option value="other">Other</option>
          </select>
          <label for="add-user-gender">Gender</label>
        </div>
        @if ($roles->isNotEmpty())
        <div class="form-floating form-floating-outline mb-5">
          <select id="add-user-role" class="form-select" name="role">
            @foreach ($roles as $role)
            <option value="{{ $role->roleId }}" @selected((int) $role->roleId === \App\Models\Role::EMPLOYEE)>{{ $role->name }}</option>
            @endforeach
          </select>
          <label for="add-user-role">Role</label>
        </div>
        @endif
        <button type="submit" class="btn btn-primary me-sm-3 me-1 data-submit">Submit</button>
        <button type="reset" class="btn btn-outline-secondary" data-bs-dismiss="offcanvas">Cancel</button>
      </form>
    </div>
  </div>
  <!-- Offcanvas to import employees from a file -->
  <div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasAddMultipleUser" aria-labelledby="offcanvasImportLabel" style="--bs-offcanvas-width: 520px;">
    <div class="offcanvas-header border-bottom">
      <h5 id="offcanvasImportLabel" class="offcanvas-title">Import Employee</h5>
      <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body mx-0 flex-grow-0 h-100">
      <form class="pt-0" id="importEmployeesForm" action="{{ route('export-employees') }}" method="post" enctype="multipart/form-data">
        @csrf
        <div class="form-floating form-floating-outline mb-5">
          <input required type="file" class="form-control" id="import-employees-file" name="excel" accept=".xlsx,.xls,.csv"/>
          <label for="import-employees-file">Excel</label>
        </div>
        <button type="submit" class="btn btn-primary me-sm-3 me-1 data-submit">Submit</button>
        <a href="{{ asset('samples/employees-sample.xlsx') }}" download class="btn me-sm-3 me-1" style="background-color:#107C41;border-color:#107C41;color:#fff;text-decoration:none;">Download Sample File</a>
        <button type="reset" class="btn btn-outline-secondary" data-bs-dismiss="offcanvas">Cancel</button>
      </form>
      @if (session('import_error'))
        <div class="alert alert-danger mt-5 mb-0">
          <div class="fw-medium">{{ session('import_error') }}</div>
          @if (session('import_errors'))
            <ul class="mb-0 mt-2 ps-4 small">
              @foreach (session('import_errors') as $importError)
                <li class="mb-2">
                  <strong>Row {{ $importError['row'] }}</strong>
                  @if (!empty($importError['data']))
                    <div class="text-muted text-break">{{ $importError['data'] }}</div>
                  @endif
                  <ul class="mb-0">
                    @foreach ($importError['errors'] as $err)
                      <li>{{ $err }}</li>
                    @endforeach
                  </ul>
                </li>
              @endforeach
            </ul>
          @endif
        </div>
        <script>
          // Reopen the import form so the errors are visible after the redirect
          window.addEventListener('load', () =>
            bootstrap.Offcanvas.getOrCreateInstance(document.getElementById('offcanvasAddMultipleUser')).show()
          );
        </script>
      @endif
    </div>
  </div>
  @endcan
</div>
@can('employees.manage')
<!-- Offcanvas to delete the employees listed in a file -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasDeleteMultipleUser" aria-labelledby="offcanvasDeactivateLabel">
  <div class="offcanvas-header border-bottom">
    <h5 id="offcanvasDeactivateLabel" class="offcanvas-title">Deactivate Employees</h5>
    <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
  </div>
  <div class="offcanvas-body mx-0 flex-grow-0 h-100">
    <p class="small text-muted">The accounts of the employees listed (by email) in the file are deleted.</p>
    <form class="pt-0" id="deactivateEmployeesForm" action="{{ route('delete-employees') }}" method="post" enctype="multipart/form-data">
      @csrf
      <div class="form-floating form-floating-outline mb-5">
        <input required type="file" class="form-control" id="deactivate-employees-file" name="excel" accept=".xlsx,.xls,.csv"/>
        <label for="deactivate-employees-file">Excel</label>
      </div>
      <button type="submit" class="btn btn-primary me-sm-3 me-1 data-submit">Submit</button>
      <a href="{{ asset('samples/employees-sample.xlsx') }}" download class="btn me-sm-3 me-1" style="background-color:#107C41;border-color:#107C41;color:#fff;text-decoration:none;">Sample File</a>
      <button type="reset" class="btn btn-outline-secondary" data-bs-dismiss="offcanvas">Cancel</button>
    </form>
  </div>
</div>
<!-- Offcanvas to change an employee's password -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="changePasswordOffcanvas" aria-labelledby="changePasswordLabel">
  <div class="offcanvas-header border-bottom">
    <h5 id="changePasswordLabel" class="offcanvas-title">Change Password</h5>
    <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
  </div>
  <div class="offcanvas-body mx-0 flex-grow-0 h-100">
    <form class="pt-0" id="changePasswordForm" action="{{ route('change-employee-password') }}" method="post">
      @csrf
      <input type="hidden" name="id" id="change_id">
      <div class="form-floating form-floating-outline mb-5">
        <input type="text" id="change-password" class="form-control" placeholder="At least 6 characters" aria-label="New password" name="password" minlength="6" maxlength="255" autocomplete="new-password" required />
        <label for="change-password">New Password</label>
      </div>
      <button type="submit" class="btn btn-primary me-sm-3 me-1 data-submit">Change Password</button>
      <button type="reset" class="btn btn-outline-secondary" data-bs-dismiss="offcanvas">Cancel</button>
    </form>
  </div>
</div>
@endcan
@endsection
