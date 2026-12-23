@extends('layouts/layoutMaster')

@section('title', 'Notice Management')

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
@vite(['resources/js/notice-management.js'])

@endsection

@section('content')

<div class="row g-6 mb-6 rx-stats">
  <div class="col-sm-6 col-xl-4">
    <div class="card">
      <div class="card-body">
        <div class="d-flex justify-content-between">
          <div class="me-1">
            <p class="text-heading mb-1">Notice</p>
            <div class="d-flex align-items-center">
              <h4 class="mb-1 me-2">{{$total_notice}}</h4>
              <p class="text-success mb-1">(100%)</p>
            </div>
            <small class="mb-0">Total Notice</small>
          </div>
          <div class="avatar">
            <div class="avatar-initial bg-label-primary rounded-3">
              <div class="ri-notification-line ri-26px"></div>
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
            <p class="text-heading mb-1">Read</p>
            <div class="d-flex align-items-center">
              <h4 class="mb-1 me-1">{{$notice_seen}}</h4>
              <p class="text-success mb-1">({{round($notice_seen / max($total_user, 1) * 100, 2)}}%)</p>
            </div>
            <small class="mb-0">Recent analytics</small>
          </div>
          <div class="avatar">
            <div class="avatar-initial bg-label-success rounded-3">
              <div class="ri-notification-line ri-26px"></div>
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
            <p class="text-heading mb-1">Unread</p>
            <div class="d-flex align-items-center">
              @php
                $unseenPer = 0;
                $unseen = 0;
                if($total_notice && $total_user){
                  $unseen = ($total_user - $notice_seen);
                  $unseenPer = round(($total_user - $notice_seen) / $total_user * 100, 2);
                }
              @endphp
              <h4 class="mb-1 me-1">{{$unseen}}</h4>
              <p class="text-danger mb-1">({{$unseenPer}}%)</p>
            </div>
            <small class="mb-0">Recent analytics</small>
          </div>
          <div class="avatar">
            <div class="avatar-initial bg-label-danger rounded-3">
              <div class="ri-notification-line ri-26px"></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>


</div>
<!-- Notice List Table -->
<div class="card">
  <x-content-filters :departments="$departments" download-url="{{ route('notice-export') }}" noun="notices" />
  <div class="card-datatable table-responsive">
    <table class="datatables-users table" data-can-manage="{{ auth()->user()->can('notices.manage') ? 1 : 0 }}">
      <thead>
        <tr>
          <th>SL</th>
          <th>Title</th>
          <th>Description</th>
          <th>Departments</th>
          <th>Date</th>
          <th>Author</th>
          <th>Actions</th>
        </tr>
      </thead>
    </table>
  </div>

  @can('notices.manage')
  <x-content-editor.panel :default-author="$authorName ?? null" form-id="addNewNoticeForm" module="notice" title="Add Notice" app-section="Notice"
    default-image="notice.jpg" accent="#E0522D" icon="ri-notification-3-line" publish-label="Publish notice">
    <input type="hidden" name="id" id="data_id">

    <x-content-editor.section title="Notice" icon="ri-file-text-line" hint="What workers read in the app.">
      <div class="ce-field">
        <div class="ce-label-row">
          <label class="form-label" for="notice-title">Title <span class="text-danger" aria-hidden="true">*</span></label>
          <span class="ce-counter" data-ce-counter-for="notice-title"></span>
        </div>
        <input type="text" class="form-control" id="notice-title" name="title" maxlength="1000" data-ce-count
          placeholder="e.g. Holiday schedule for December" autocomplete="off" />
      </div>
      <div class="ce-field">
        <div class="ce-label-row">
          <label class="form-label" for="notice-description">Message <span class="text-danger" aria-hidden="true">*</span></label>
          <span class="ce-counter" data-ce-counter-for="notice-description"></span>
        </div>
        <textarea class="form-control" id="notice-description" name="description" rows="5" data-rich data-rich-max="4000" data-rich-kind="notice" data-rich-saves="notice-list"
          placeholder="Explain what is happening, when, and what workers need to do."></textarea>
        <div class="form-text">Use the toolbar for headings, bold, lists, colours and links. They show in the app exactly as you see them in the preview.</div>
      </div>
      <div class="ce-field">
        <label class="form-label" for="notice-author">Published by <span class="text-danger" aria-hidden="true">*</span></label>
        <div class="input-group input-group-merge">
          <span class="input-group-text"><i class="ri-user-star-line"></i></span>
          <input type="text" class="form-control" id="notice-author" name="author" maxlength="255"
            placeholder="e.g. Human Resources Department" />
        </div>
        <div class="form-text">Shown under the title as who the notice is from.</div>
      </div>
    </x-content-editor.section>

    <x-content-editor.section title="Picture" icon="ri-image-line">
      <x-content-editor.image id="notice-image" name="notice-image" />
    </x-content-editor.section>

    <x-content-editor.section title="Audience" icon="ri-group-line" hint="Only workers in these departments receive the notice.">
      <x-content-editor.departments :departments="$departments" required :picker="$audiencePicker ?? null" />
    </x-content-editor.section>
  </x-content-editor.panel>
  @endcan
</div>
@endsection
