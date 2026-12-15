@extends('layouts/layoutMaster')

@section('title', 'Quiz Questions')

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
@vite(['resources/js/question-management.js'])
@endsection

@section('content')

<div class="row g-6 mb-6">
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
    <table class="datatables-users table" data-survey-id="{{ $SurveyId }}" data-can-manage="{{ auth()->user()->can('quizzes.manage') ? 1 : 0 }}">
      <thead>
        <tr>
          <th>SL</th>
          <th>Questions</th>
          <th>Option1</th>
          <th>Option2</th>
          <th>Option3</th>
          <th>Option4</th>
          <th>Quiz ID</th>
          <th>Answer</th>
          <th>Actions</th>
        </tr>
      </thead>
    </table>
  </div>

  @can('quizzes.manage')
  <!-- Offcanvas to add or edit a question -->
  <div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasAddUser" aria-labelledby="offcanvasAddUserLabel">
    <div class="offcanvas-header border-bottom">
      <h5 id="offcanvasAddUserLabel" class="offcanvas-title">Add Question</h5>
      <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body mx-0 flex-grow-0 h-100">
      <form class="add-new-user pt-0" id="addNewQuestionForm">
        <input type="hidden" name="id" id="data_id">
        <input type="hidden" name="survey_id" id="survey_id" value="{{ $SurveyId }}">

        <div class="form-floating form-floating-outline mb-5">
          <input type="text" class="form-control" id="add-question" placeholder="What is the first step in fire safety protocol?" name="question" />
          <label for="add-question">Question</label>
        </div>
        <div class="form-floating form-floating-outline mb-5">
          <input type="text" id="add-option1" class="form-control" placeholder="Sound the alarm" name="option1" />
          <label for="add-option1">Option1</label>
        </div>
        <div class="form-floating form-floating-outline mb-5">
          <input type="text" id="add-option2" class="form-control" placeholder="Exit the building" name="option2" />
          <label for="add-option2">Option2</label>
        </div>
        <div class="form-floating form-floating-outline mb-5">
          <input type="text" id="add-option3" name="option3" class="form-control" placeholder="Call emergency services" />
          <label for="add-option3">Option3</label>
        </div>
        <div class="form-floating form-floating-outline mb-5">
          <input type="text" id="add-option4" name="option4" class="form-control" placeholder="Fight the fire" />
          <label for="add-option4">Option4</label>
        </div>
        <div class="form-floating form-floating-outline mb-5">
          <input type="number" id="add-answer" name="answer" class="form-control" placeholder="1" min="1" max="4" step="1" />
          <label for="add-answer">Correct Option (1-4)</label>
        </div>
        <button type="submit" class="btn btn-primary me-sm-3 me-1 data-submit">Submit</button>
        <button type="reset" class="btn btn-outline-secondary" data-bs-dismiss="offcanvas">Cancel</button>
      </form>
    </div>
  </div>
  @endcan
</div>
@endsection
