@extends('layouts/layoutMaster')

@section('title', 'Tips Management')

<!-- Vendor Styles -->
@section('vendor-style')
@vite([
  'resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss',
  'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss',
  'resources/assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.scss',
  'resources/assets/vendor/libs/select2/select2.scss',
  'resources/assets/vendor/libs/@form-validation/form-validation.scss',
  'resources/assets/vendor/libs/animate-css/animate.scss',
  'resources/assets/vendor/libs/sweetalert2/sweetalert2.scss',
  'resources/assets/vendor/libs/flatpickr/flatpickr.scss',
])
@endsection

<!-- Vendor Scripts -->
@section('vendor-script')
@vite([
  'resources/assets/vendor/libs/moment/moment.js',
  'resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js',
  'resources/assets/vendor/libs/select2/select2.js',
  'resources/assets/vendor/libs/@form-validation/popular.js',
  'resources/assets/vendor/libs/@form-validation/bootstrap5.js',
  'resources/assets/vendor/libs/@form-validation/auto-focus.js',
  'resources/assets/vendor/libs/cleavejs/cleave.js',
  'resources/assets/vendor/libs/cleavejs/cleave-phone.js',
  'resources/assets/vendor/libs/sweetalert2/sweetalert2.js',
  'resources/assets/vendor/libs/flatpickr/flatpickr.js',
])
@endsection

<!-- Page Scripts -->
@section('page-script')
@vite(['resources/js/tips-management.js'])
<script>
  document.addEventListener('DOMContentLoaded', function() {
    // Initialize Flatpickr
    flatpickr("#add-date", {
      enableTime: false,
      dateFormat: "Y-m-d"
    });
  });
  function updateField() {
      let checkboxes = document.querySelectorAll('input[name="option"]:checked');
      let selectedValues = [];
      checkboxes.forEach((checkbox) => {
          selectedValues.push(checkbox.value);
      });
      document.getElementById('departments').value = selectedValues.join(",       ");  
      
  }
  function toggleAllCheckboxes(selectAll) {
      let checkboxes = document.querySelectorAll('input[name="option"]');
      checkboxes.forEach((checkbox) => {
          checkbox.checked = selectAll.checked;
      });
      updateField();
  }
</script>
<style>
  .checkbox-group {
      border: 1px solid #cecdcd;
      padding: 10px;
      border-radius: 8px;
  }
  .checkbox-group h5 {
      margin-bottom: 15px;
      color: rgb(165, 165, 165);
  }
</style>
@endsection

@section('content')

<div class="row g-6 mb-6">
  <div class="col-sm-6 col-xl-4">
    <div class="card">
      <div class="card-body">
        <div class="d-flex justify-content-between">
          <div class="me-1">
            <p class="text-heading mb-1">Tips</p>
            <div class="d-flex align-items-center">
              <h4 class="mb-1 me-2">{{$total_tips}}</h4>
              <p class="text-success mb-1">(100%)</p>
            </div>
            <small class="mb-0">Total Tips</small>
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
            <p class="text-heading mb-1">Aware</p>
            <div class="d-flex align-items-center">
              <h4 class="mb-1 me-1">{{$tips_seen}}</h4>
              <p class="text-success mb-1">({{round($tips_seen / max($total_user, 1) * 100, 2)}}%)</p>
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
            <p class="text-heading mb-1">Not Aware</p>
            <div class="d-flex align-items-center">
              @php
                $unseenPer = 0;
                $unseen = 0;
                if($total_tips && $total_user){
                  $unseenPer = round(($total_user - $tips_seen) / $total_user * 100, 2);
                  $unseen = $total_user - $tips_seen;
                }
              @endphp
              <h4 class="mb-1 me-1">{{$unseen}}</h4>
              <p class="text-danger mb-1">({{$unseenPer}}%)</p>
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
<!-- Tips List Table -->
<div class="card">
  <div class="card-header pb-0">
    <h5 class="card-title mb-0">Search Filter</h5>
  </div>
  <div class="card-datatable table-responsive">
    <table class="datatables-users table">
      <thead>
        <tr>
          <th>SL</th>
          <th>title</th>
          <th>description</th>
          <th>departments </th>
          <th>date</th>
          <th>CategoryId</th>
          <th>Link</th>
          <th>author</th>
          <th>action</th>
        </tr>
      </thead>
    </table>
  </div>
  <!-- Offcanvas to add new user -->
  <div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasAddUser" aria-labelledby="offcanvasAddUserLabel">
    <div class="offcanvas-header border-bottom">
      <h5 id="offcanvasAddUserLabel" class="offcanvas-title">Add Tips</h5>
      <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body mx-0 flex-grow-0 h-100">
      <form class="add-new-user pt-0" id="addNewTipsForm">
        <input type="hidden" name="id" id="data_id">
        <div class="form-floating form-floating-outline mb-5">
          <input type="text" class="form-control" id="add-title" placeholder="5 Ways to Save Money at Work" name="title" aria-label="John Doe" />
          <label for="add-user-fullname">Title</label>
        </div>
        <div class="form-floating form-floating-outline mb-5">
          {{-- <textarea id="add-description" class="form-control" name="description" rows="4" style="height: 150px;" placeholder="Description"></textarea> --}}
          <input type="text" id="add-description" class="form-control" placeholder="Practical advice to help employees manage their finances better" aria-label="john.doe@example.com" name="description" />
          <label for="add-user-email">Description</label>
        </div>
        <div class="form-floating form-floating-outline mb-5">
          <select type="text" id="add-cat" class="form-control" placeholder="Category" aria-label="john.doe@example.com" name="category" >
            <option class="form-control" value="" selected disabled>Select an option</option>
            <option class="form-control" value="1">Financial Literacy</option>
            <option class="form-control" value="2">Health And Well-Being</option>
            <option class="form-control" value="3">Work Place Safety</option>
            <option class="form-control" value="4">People Development</option>
            <option class="form-control" value="5">Others</option>
          </select>
          <label for="add-user-company">Category</label>
        </div>
        <div class="form-floating form-floating-outline mb-5">
          <input type="text" id="add-link" class="form-control" placeholder="Video Link" aria-label="john.doe@example.com" name="link" />
          <label for="add-user-email">Link</label>
        </div>
        <div class="form-floating form-floating-outline mb-5">
          <input type="text" id="add-author" class="form-control" placeholder="Financial Advisor Team" aria-label="john.doe@example.com" name="author" />
          <label for="add-user-email">Authority</label>
        </div>
        <div class="checkbox-group">
          <h5>Departments</h5>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="selectAll" onclick="toggleAllCheckboxes(this)">
            <label class="form-check-label" for="selectAll">
              Select All
            </label>
          </div>
          
          @foreach($departments as $department)
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="option" value="{{$department->name}}" onclick="updateField()">
            <label>
              {{$department->name}}
            </label>
          </div>
          @endforeach
        </div>
        <div class="form-floating form-floating-outline mb-5">
        </div>
        <div class="form-floating form-floating-outline mb-5">
          <input readonly type="text" name="departments" id="departments" class="form-control" placeholder="Production, Admin" aria-label="jdoe1">
          <label for="add-user-company">Departments</label>
        </div>
        <div class="form-floating form-floating-outline mb-5">
          <input type="file" id="add-image" name="add-image" class="form-control"/>
          <label for="add-user-company">Image - (512 x 512)(recommended)</label>
        </div>
        <button type="submit" class="btn btn-primary me-sm-3 me-1 data-submit">Submit</button>
        <button type="reset" class="btn btn-outline-secondary" data-bs-dismiss="offcanvas">Cancel</button>
      </form>
    </div>
  </div>
</div>
@endsection
