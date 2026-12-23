@extends('layouts/layoutMaster')

@section('title', 'Satisfaction Surveys')

<!-- Vendor Styles -->
@section('vendor-style')
@vite([
  'resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss',
  'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss',
  'resources/assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.scss',
  'resources/assets/vendor/libs/@form-validation/form-validation.scss',
  'resources/assets/vendor/libs/animate-css/animate.scss',
  'resources/assets/vendor/libs/sweetalert2/sweetalert2.scss',
  'resources/assets/vendor/libs/flatpickr/flatpickr.scss'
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
  'resources/assets/vendor/libs/sweetalert2/sweetalert2.js',
  'resources/assets/vendor/libs/flatpickr/flatpickr.js' 
])
@endsection

<!-- Page Scripts -->
@section('page-script')
@vite(['resources/js/happiness-management.js'])
@endsection

@section('content')

<div class="row g-6 mb-6 rx-stats">
  <div class="col-sm-6 col-xl-4">
    <div class="card">
      <div class="card-body">
        <div class="d-flex justify-content-between">
          <div class="me-1">
            <p class="text-heading mb-1">Survey</p>
            <div class="d-flex align-items-center">
              <h4 class="mb-1 me-2">{{$total_happy}}</h4>
              <p class="text-success mb-1">(100%)</p>
            </div>
            <small class="mb-0">Total Survey</small>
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
            <p class="text-heading mb-1">Participated</p>
            <div class="d-flex align-items-center">
              <h4 class="mb-1 me-1">{{$happy_seen}}</h4>
              <p class="text-success mb-1">({{round($happy_seen / max($total_user, 1) * 100, 2)}}%)</p>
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
            <p class="text-heading mb-1">Not Participated</p>
            <div class="d-flex align-items-center">
              @php
                $unseenPer= 0;
                $unseen= 0;
                if($total_happy && $total_user){
                  $unseenPer = round(($total_user - $happy_seen) / $total_user * 100, 2);
                  $unseen = ($total_user - $happy_seen);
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
<!-- Satisfaction Survey List Table -->
<div class="card">
  <x-content-filters :departments="$departments" :author="false" status download-url="{{ route('happiness-export') }}" noun="surveys" />
  <div class="card-datatable table-responsive">
    <table class="datatables-users table" data-can-manage="{{ auth()->user()->can('surveys.manage') ? 1 : 0 }}">
      <thead>
        <tr>
          <th>SL</th>
          <th>Title</th>
          <th>Departments</th>
          <th>Date</th>
          <th>End Date</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
    </table>
  </div>
  @can('surveys.manage')
  <x-content-editor.panel :default-author="$authorName ?? null" form-id="addNewHappinessForm" module="survey" title="Add Survey" app-section="Survey"
    default-image="happiness.jpg" accent="#0B8794" icon="ri-emotion-happy-line" publish-label="Save as draft">
    <input type="hidden" name="id" id="data_id">
    <input type="hidden" name="date" id="add-date">

    <x-content-editor.section title="Survey" icon="ri-file-text-line" hint="Add the questions after saving, from the survey's Questions page.">
      <div class="ce-field">
        <div class="ce-label-row">
          <label class="form-label" for="add-title">Title <span class="text-danger" aria-hidden="true">*</span></label>
          <span class="ce-counter" data-ce-counter-for="add-title"></span>
        </div>
        <input type="text" class="form-control" id="add-title" name="title" maxlength="500" data-ce-count
          placeholder="e.g. Employee satisfaction survey, Q1" autocomplete="off" />
      </div>
      <div class="ce-field">
        <label class="form-label" for="add-endDate">Open until <span class="text-danger" aria-hidden="true">*</span></label>
        <div class="input-group input-group-merge">
          <span class="input-group-text"><i class="ri-calendar-event-line"></i></span>
          <input type="date" class="form-control" id="add-endDate" name="endDate" />
        </div>
        <div class="ce-quick" aria-label="Quick end dates">
          <button type="button" class="btn btn-outline-secondary" data-ce-days="7">In 1 week</button>
          <button type="button" class="btn btn-outline-secondary" data-ce-days="14">In 2 weeks</button>
          <button type="button" class="btn btn-outline-secondary" data-ce-days="30">In 1 month</button>
        </div>
        <div class="form-text">The app stops showing it after this day.</div>
      </div>
    </x-content-editor.section>

    <x-content-editor.section title="Audience" icon="ri-group-line" hint="Only workers in these departments can answer the survey.">
      <x-content-editor.departments :departments="$departments" required :picker="$audiencePicker ?? null" />
    </x-content-editor.section>
  </x-content-editor.panel>
  @endcan
</div>
@endsection
