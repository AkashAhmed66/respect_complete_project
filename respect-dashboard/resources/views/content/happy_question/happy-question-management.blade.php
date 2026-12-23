@extends('layouts/layoutMaster')

@section('title', 'Satisfaction Survey Questions')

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
@vite(['resources/js/happy-question-management.js'])
@endsection

@section('content')

@if ($parentItem->draft)
<div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-3 mb-6" role="status" id="draft-banner">
  <div>
    <strong>This survey is a draft.</strong>
    Workers cannot see it and nobody has been notified. Add its questions, then publish it.
  </div>
  @if (auth()->user()->can('surveys.manage') && ! ($locked ?? false))
  <button type="button" class="btn btn-warning btn-sm" id="publish-draft" data-url="{{ route('happiness-list.publish', $happy_id) }}" data-noun="survey">
    <i class="ri-send-plane-line me-1"></i>Publish survey
  </button>
  @endif
</div>
@endif

<div class="row g-6 mb-6 rx-stats">
  <div class="col-sm-6 col-xl-4">
    <div class="card">
      <div class="card-body">
        <div class="d-flex justify-content-between">
          <div class="me-1">
            <p class="text-heading mb-1">Question</p>
            <div class="d-flex align-items-center">
              <h4 class="mb-1 me-2">{{$totalUser}}</h4>
              <p class="text-success mb-1">(100%)</p>
            </div>
            <small class="mb-0">Total Question</small>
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
            <p class="text-heading mb-1">Verified Users</p>
            <div class="d-flex align-items-center">
              <h4 class="mb-1 me-1">{{$verified}}</h4>
              <p class="text-success mb-1">(+95%)</p>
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
            <p class="text-heading mb-1">Duplicate Users</p>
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
<!-- Question List Table -->
<div class="card">
  <div class="card-header pb-0">
    <h5 class="card-title mb-0">Search Filter</h5>
  </div>
  <div class="card-datatable table-responsive">
    <table class="datatables-users table" data-happy-id="{{ $happy_id }}" data-can-manage="{{ auth()->user()->can('surveys.manage') && ! ($locked ?? false) ? 1 : 0 }}">
      <thead>
        <tr>
          <th>SL</th>
          <th>Question</th>
          <th>Options</th>
          <th>Actions</th>
        </tr>
      </thead>
    </table>
  </div>

  @if (auth()->user()->can('surveys.manage') && ! ($locked ?? false))
  @php $maxOptions = \App\Http\Controllers\Content\SurveyQuestionController::MAX_OPTIONS; @endphp
  <x-question-editor.panel kind="survey" title="Add questions" app-section="Survey" parent-field="happy_id"
    :parent-id="$happy_id" :single-url="route('happy-question-list.store')" :many-url="route('happy-question-list.store-many')"
    accent="#0B8794" icon="ri-questionnaire-line" :max-options="$maxOptions" :default-options="5" />
  @endif
</div>
@endsection
