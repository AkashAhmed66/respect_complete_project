@if ($lessons->isEmpty())
  <div class="card">
    <div class="card-body text-center py-10">
      <i class="ri-film-line ri-48px text-body-secondary mb-2"></i>
      <h5 class="mb-1">No tutorial videos yet</h5>
      <p class="mb-0 text-body-secondary">
        @if ($canManage)
          Use <strong>Add video</strong> to upload the first lesson.
        @else
          Lessons will appear here once they are added.
        @endif
      </p>
    </div>
  </div>
@else
  <div class="row g-6">
    <div class="col-xl-8">
      <div class="card">
        <div class="ratio ratio-16x9 bg-black rounded-top">
          <video id="tutorial-player" controls preload="metadata" controlsList="nodownload">
            Your browser does not support the video tag.
          </video>
        </div>
        <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
          <div>
            <h5 id="tutorial-title" class="mb-1"></h5>
            <span id="tutorial-position" class="text-body-secondary"></span>
          </div>
          <div class="d-flex gap-2">
            <button type="button" id="tutorial-prev" class="btn btn-outline-secondary">
              <i class="ri-arrow-left-s-line me-1" aria-hidden="true"></i>Previous
            </button>
            <button type="button" id="tutorial-next" class="btn btn-primary">
              Next<i class="ri-arrow-right-s-line ms-1" aria-hidden="true"></i>
            </button>
          </div>
        </div>
      </div>
    </div>

    <div class="col-xl-4">
      <div class="card h-100">
        <div class="card-header pb-2">
          <h5 class="card-title mb-0">Lessons</h5>
        </div>
        <div class="list-group list-group-flush rx-lessons">
          @foreach ($lessons as $lesson)
            {{-- A div, not a button: the manage buttons inside must not be nested in another button. --}}
            <div class="list-group-item list-group-item-action d-flex align-items-center gap-3" role="button" tabindex="0"
                 data-lesson data-url="{{ $lesson['url'] }}" data-title="{{ $lesson['title'] }}">
              <span class="rx-lesson-number">{{ $lesson['number'] }}</span>
              <span class="flex-grow-1 text-start">{{ $lesson['title'] }}</span>
              @if ($canManage)
                <span class="d-flex flex-shrink-0 gap-1">
                  <button type="button" class="btn btn-icon btn-sm btn-text-secondary rounded-pill" data-bs-toggle="offcanvas" data-bs-target="#rename-video-panel"
                          data-rename data-file="{{ $lesson['file'] }}" data-position="{{ $lesson['position'] }}" data-title="{{ $lesson['title'] }}"
                          aria-label="Rename or move {{ $lesson['title'] }}" title="Rename or move">
                    <i class="ri-edit-line ri-20px" aria-hidden="true"></i>
                  </button>
                  <button type="button" class="btn btn-icon btn-sm btn-text-danger rounded-pill" data-bs-toggle="modal" data-bs-target="#delete-video-modal"
                          data-delete data-file="{{ $lesson['file'] }}" data-title="{{ $lesson['title'] }}"
                          aria-label="Delete {{ $lesson['title'] }}" title="Delete">
                    <i class="ri-delete-bin-7-line ri-20px" aria-hidden="true"></i>
                  </button>
                </span>
              @else
                <i class="ri-play-circle-line ri-22px rx-lesson-play" aria-hidden="true"></i>
              @endif
            </div>
          @endforeach
        </div>
      </div>
    </div>
  </div>
@endif
