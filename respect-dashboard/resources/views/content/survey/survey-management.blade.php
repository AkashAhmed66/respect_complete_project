@extends('layouts/layoutMaster')

@section('title', 'Quiz & Learn')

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
@vite(['resources/js/survey-management.js'])
@endsection

@section('content')

<div class="row g-6 mb-6 rx-stats">
  <div class="col-sm-6 col-xl-4">
    <div class="card">
      <div class="card-body">
        <div class="d-flex justify-content-between">
          <div class="me-1">
            <p class="text-heading mb-1">Quiz & learn</p>
            <div class="d-flex align-items-center">
              <h4 class="mb-1 me-2">{{$total_survey}}</h4>
              <p class="text-success mb-1">(100%)</p>
            </div>
            <small class="mb-0">Total Quiz & learn</small>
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
              <h4 class="mb-1 me-1">{{$survey_seen}}</h4>
              <p class="text-success mb-1">({{round($survey_seen / max($total_user, 1) * 100, 2)}}%)</p>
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
                $unseenPer = 0;
                $unseen = 0;
                if($total_survey && $total_user){
                  $unseenPer = round(($total_user-$survey_seen) / $total_user * 100, 2);
                  $unseen = $total_user-$survey_seen;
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
<!-- Quiz & Learn List Table -->
<div class="card">
  <x-content-filters :departments="$departments" status download-url="{{ route('survey-export') }}" noun="quizzes" />
  <div class="card-datatable table-responsive">
    <table class="datatables-users table" data-can-manage="{{ auth()->user()->can('quizzes.manage') ? 1 : 0 }}">
      <thead>
        <tr>
          <th>SL</th>
          <th>Title</th>
          <th>Departments</th>
          <th>Date</th>
          <th>End Date</th>
          <th>Author</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
    </table>
  </div>
  @can('quizzes.manage')
  <x-content-editor.panel :default-author="$authorName ?? null" form-id="addNewSurveyForm" module="quiz" title="Add Quiz & Learn" app-section="Quiz & Learn"
    default-image="survey.jpg" accent="#B86E00" icon="ri-question-answer-line" publish-label="Save as draft">
    <input type="hidden" name="id" id="data_id">

    <x-content-editor.section title="Quiz" icon="ri-file-text-line" hint="Saved as a draft first. Add the questions, then publish it from the list.">
      <div class="ce-field">
        <div class="ce-label-row">
          <label class="form-label" for="add-title">Title <span class="text-danger" aria-hidden="true">*</span></label>
          <span class="ce-counter" data-ce-counter-for="add-title"></span>
        </div>
        <input type="text" class="form-control" id="add-title" name="title" maxlength="1000" data-ce-count
          placeholder="e.g. Workplace safety knowledge check" autocomplete="off" />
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
      <div class="ce-field">
        <label class="form-label" for="add-author">Published by <span class="text-danger" aria-hidden="true">*</span></label>
        <div class="input-group input-group-merge">
          <span class="input-group-text"><i class="ri-user-star-line"></i></span>
          <input type="text" class="form-control" id="add-author" name="author" maxlength="255"
            placeholder="e.g. Safety Training Department" />
        </div>
      </div>
    </x-content-editor.section>

    <x-content-editor.section title="Picture" icon="ri-image-line">
      <x-content-editor.image id="add-image" name="add-image" />
    </x-content-editor.section>

    <x-content-editor.section title="Audience" icon="ri-group-line" hint="Only workers in these departments can take the quiz.">
      <x-content-editor.departments :departments="$departments" required :picker="$audiencePicker ?? null" />
    </x-content-editor.section>
  </x-content-editor.panel>
  @endcan
</div>
@endsection
