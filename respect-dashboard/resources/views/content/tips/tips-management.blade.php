@extends('layouts/layoutMaster')

@section('title', 'Tips Management')

<!-- Vendor Styles -->
@section('vendor-style')
@vite([
  'resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss',
  'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss',
  'resources/assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.scss',
  'resources/assets/vendor/libs/@form-validation/form-validation.scss',
  'resources/assets/vendor/libs/animate-css/animate.scss',
  'resources/assets/vendor/libs/sweetalert2/sweetalert2.scss',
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
])
@endsection

<!-- Page Scripts -->
@section('page-script')
@vite(['resources/js/tips-management.js'])
@endsection

@section('content')

<div class="row g-6 mb-6 rx-stats">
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
  <x-content-filters :departments="$departments" :categories="$categories" download-url="{{ route('tips-export') }}" noun="tips" />
  <div class="card-datatable table-responsive">
    <table class="datatables-users table" data-categories='@json($categories)' data-can-manage="{{ auth()->user()->can('tips.manage') ? 1 : 0 }}">
      <thead>
        <tr>
          <th>SL</th>
          <th>Title</th>
          <th>Description</th>
          <th>Departments</th>
          <th>Date</th>
          <th>Category</th>
          <th>Link</th>
          <th>Author</th>
          <th>Actions</th>
        </tr>
      </thead>
    </table>
  </div>
  @can('tips.manage')
  @php
    // An icon per tip category (by its name); others get a light bulb.
    $categoryIcon = function (string $name): string {
      $name = \Illuminate\Support\Str::lower($name);
      return match (true) {
        str_contains($name, 'financ') || str_contains($name, 'money') => 'ri-money-dollar-circle-line',
        str_contains($name, 'health') || str_contains($name, 'well') => 'ri-heart-pulse-line',
        str_contains($name, 'safety') => 'ri-shield-check-line',
        str_contains($name, 'develop') || str_contains($name, 'skill') || str_contains($name, 'people') => 'ri-seedling-line',
        default => 'ri-lightbulb-line',
      };
    };
  @endphp
  <x-content-editor.panel :default-author="$authorName ?? null" form-id="addNewTipsForm" module="tip" title="Add Tip" app-section="Tips"
    default-image="tips.jpg" accent="#12904A" icon="ri-lightbulb-flash-line" publish-label="Publish tip">
    <input type="hidden" name="id" id="data_id">

    <x-content-editor.section title="Tip" icon="ri-file-text-line" hint="Short, practical advice workers can use.">
      <div class="ce-field">
        <div class="ce-label-row">
          <label class="form-label" for="add-title">Title <span class="text-danger" aria-hidden="true">*</span></label>
          <span class="ce-counter" data-ce-counter-for="add-title"></span>
        </div>
        <input type="text" class="form-control" id="add-title" name="title" maxlength="1000" data-ce-count
          placeholder="e.g. 5 ways to save money every month" autocomplete="off" />
      </div>
      <div class="ce-field">
        <div class="ce-label-row">
          <label class="form-label" for="add-description">Description <span class="text-danger" aria-hidden="true">*</span></label>
          <span class="ce-counter" data-ce-counter-for="add-description"></span>
        </div>
        <textarea class="form-control" id="add-description" name="description" rows="5" data-rich data-rich-max="4000" data-rich-kind="tip" data-rich-saves="tips-list"
          placeholder="The advice itself, in simple words. Short paragraphs read best on a phone."></textarea>
        <div class="form-text">Use the toolbar for headings, bold, lists, colours and links. They show in the app exactly as you see them in the preview.</div>
      </div>
      <div class="ce-field">
        <span class="form-label d-block" id="add-cat-label">Category <span class="text-danger" aria-hidden="true">*</span></span>
        <div class="ce-choice-grid" id="add-cat" role="radiogroup" aria-labelledby="add-cat-label">
          @foreach ($categories as $categoryId => $categoryName)
            <input type="radio" class="btn-check" name="category" id="add-cat-{{ $categoryId }}" value="{{ $categoryId }}" data-label="{{ $categoryName }}" autocomplete="off">
            <label class="ce-choice" for="add-cat-{{ $categoryId }}"><i class="{{ $categoryIcon($categoryName) }}"></i>{{ $categoryName }}</label>
          @endforeach
        </div>
      </div>
      <div class="ce-field">
        <label class="form-label" for="add-link">Video or web link <span class="text-body-secondary fw-normal">(optional)</span></label>
        <div class="input-group input-group-merge">
          <span class="input-group-text"><i class="ri-link"></i></span>
          <input type="url" class="form-control" id="add-link" name="link" maxlength="1000" inputmode="url"
            placeholder="https://www.youtube.com/watch?v=…" />
        </div>
        <div class="form-text">YouTube videos play inside the app; other links open in the phone's browser.</div>
      </div>
      <div class="ce-field">
        <label class="form-label" for="add-author">Published by <span class="text-danger" aria-hidden="true">*</span></label>
        <div class="input-group input-group-merge">
          <span class="input-group-text"><i class="ri-user-star-line"></i></span>
          <input type="text" class="form-control" id="add-author" name="author" maxlength="255"
            placeholder="e.g. Financial Advisor Team" />
        </div>
      </div>
    </x-content-editor.section>

    <x-content-editor.section title="Picture" icon="ri-image-line" hint="Not shown when the link is a YouTube video: the video takes its place.">
      <x-content-editor.image id="add-image" name="add-image" />
    </x-content-editor.section>

    <x-content-editor.section title="Audience" icon="ri-group-line" hint="Only workers in these departments receive the tip.">
      <x-content-editor.departments :departments="$departments" required :picker="$audiencePicker ?? null" />
    </x-content-editor.section>
  </x-content-editor.panel>
  @endcan
</div>
@endsection
