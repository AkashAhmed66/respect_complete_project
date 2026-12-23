@extends('layouts/layoutMaster')

@section('title', 'Training Management')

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
@vite(['resources/js/training-management.js'])

@endsection

@section('content')

<div class="row g-6 mb-6 rx-stats">
  <div class="col-sm-6 col-xl-4">
    <div class="card">
      <div class="card-body">
        <div class="d-flex justify-content-between">
          <div class="me-1">
            <p class="text-heading mb-1">Training</p>
            <div class="d-flex align-items-center">
              <h4 class="mb-1 me-2">{{$total_training}}</h4>
              <p class="text-success mb-1">(100%)</p>
            </div>
            <small class="mb-0">Total Training</small>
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
              <h4 class="mb-1 me-1">{{$training_seen}}</h4>
              <p class="text-success mb-1">({{round($training_seen / max($total_user, 1) * 100, 2)}}%)</p>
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
                if($total_training && $total_user){
                  $unseenPer = round(($total_user - $training_seen) / $total_user * 100, 2);
                  $unseen = ($total_user - $training_seen) ;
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
<!-- Training List Table -->
<div class="card">
  <x-content-filters :departments="$departments" download-url="{{ route('training-export') }}" noun="trainings" />
  <div class="card-datatable table-responsive">
    <table class="datatables-users table" data-can-manage="{{ auth()->user()->can('trainings.manage') ? 1 : 0 }}">
      <thead>
        <tr>
          <th>SL</th>
          <th>Title</th>
          <th>Description</th>
          <th>Link</th>
          <th>Departments</th>
          <th>Date</th>
          <th>Author</th>
          <th>Actions</th>
        </tr>
      </thead>
    </table>
  </div>

  @can('trainings.manage')
  <x-content-editor.panel :default-author="$authorName ?? null" form-id="addNewTrainingForm" module="training" title="Add Training" app-section="Training"
    default-image="training.jpg" accent="#1F4FB8" icon="ri-graduation-cap-line" publish-label="Publish training">
    <input type="hidden" name="id" id="data_id">

    <x-content-editor.section title="Training" icon="ri-file-text-line" hint="What the training covers and why it matters.">
      <div class="ce-field">
        <div class="ce-label-row">
          <label class="form-label" for="training-title">Title <span class="text-danger" aria-hidden="true">*</span></label>
          <span class="ce-counter" data-ce-counter-for="training-title"></span>
        </div>
        <input type="text" class="form-control" id="training-title" name="title" maxlength="1000" data-ce-count
          placeholder="e.g. Fire safety basics" autocomplete="off" />
      </div>
      <div class="ce-field">
        <div class="ce-label-row">
          <label class="form-label" for="training-description">Description <span class="text-danger" aria-hidden="true">*</span></label>
          <span class="ce-counter" data-ce-counter-for="training-description"></span>
        </div>
        <textarea class="form-control" id="training-description" name="description" rows="5" data-rich data-rich-max="4000" data-rich-kind="training" data-rich-saves="training-list"
          placeholder="What workers will learn, and anything they should do after watching."></textarea>
        <div class="form-text">Use the toolbar for headings, bold, lists, colours and links. They show in the app exactly as you see them in the preview.</div>
      </div>
      <div class="ce-field">
        <label class="form-label" for="training-author">Published by <span class="text-danger" aria-hidden="true">*</span></label>
        <div class="input-group input-group-merge">
          <span class="input-group-text"><i class="ri-user-star-line"></i></span>
          <input type="text" class="form-control" id="training-author" name="author" maxlength="200"
            placeholder="e.g. HR Training Department" />
        </div>
      </div>
    </x-content-editor.section>

    <x-content-editor.section title="Video" icon="ri-video-line" hint="A YouTube video plays inside the app, at the top of the training.">
      <div class="ce-field">
        <label class="form-label" for="training-link">Video link <span class="text-body-secondary fw-normal">(optional)</span></label>
        <div class="input-group input-group-merge">
          <span class="input-group-text"><i class="ri-youtube-line"></i></span>
          <input type="url" class="form-control" id="training-link" name="link" maxlength="2000" inputmode="url"
            placeholder="https://www.youtube.com/watch?v=…" />
        </div>
        <div class="form-text">Other links open in the phone's browser.</div>
      </div>
      <x-content-editor.image id="training-image" name="training-image" />
    </x-content-editor.section>

    <x-content-editor.section title="Audience" icon="ri-group-line" hint="Only workers in these departments receive the training.">
      <x-content-editor.departments :departments="$departments" :picker="$audiencePicker ?? null" />
    </x-content-editor.section>
  </x-content-editor.panel>
  @endcan
</div>
@endsection
