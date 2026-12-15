{{-- Super admin controls: add and rename (which also reorders) in side panels like the other pages, delete in a confirmation. Included only for users who may manage videos. --}}
<div class="offcanvas offcanvas-end" tabindex="-1" id="add-video-panel" aria-labelledby="add-video-title">
  <div class="offcanvas-header border-bottom">
    <h5 id="add-video-title" class="offcanvas-title">Add video</h5>
    <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
  </div>
  <div class="offcanvas-body mx-0 flex-grow-0 h-100">
    <form method="POST" action="{{ route('tutorial.videos.store') }}" enctype="multipart/form-data" data-busy="Uploading…">
      @csrf
      <div class="form-floating form-floating-outline mb-5">
        <input type="number" min="0" max="9999" class="form-control" id="add-video-position" name="position" value="{{ $nextPosition }}">
        <label for="add-video-position">Position</label>
        <div class="form-text">Lessons play in order of this number.</div>
      </div>
      <div class="form-floating form-floating-outline mb-5">
        <input type="text" maxlength="120" class="form-control" id="add-video-name" name="title" placeholder="Title" required>
        <label for="add-video-name">Title</label>
      </div>
      <div class="mb-5">
        <label for="add-video-file" class="form-label">Video file (MP4)</label>
        <input type="file" class="form-control" id="add-video-file" name="video" accept="video/mp4" required>
        <div class="form-text">Up to {{ $maxUploadMb }} MB.</div>
      </div>
      <button type="submit" class="btn btn-primary me-sm-3 me-1">Add video</button>
      <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="offcanvas">Cancel</button>
    </form>
  </div>
</div>

<div class="offcanvas offcanvas-end" tabindex="-1" id="rename-video-panel" aria-labelledby="rename-video-title">
  <div class="offcanvas-header border-bottom">
    <h5 id="rename-video-title" class="offcanvas-title">Rename or move lesson</h5>
    <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
  </div>
  <div class="offcanvas-body mx-0 flex-grow-0 h-100">
    <form method="POST" action="{{ route('tutorial.videos.rename') }}">
      @csrf
      @method('PATCH')
      <input type="hidden" name="file" id="rename-video-file">
      <div class="form-floating form-floating-outline mb-5">
        <input type="number" min="0" max="9999" class="form-control" id="rename-video-position" name="position">
        <label for="rename-video-position">Position</label>
        <div class="form-text">Change the number to move the lesson. Lessons play in order of this number.</div>
      </div>
      <div class="form-floating form-floating-outline mb-5">
        <input type="text" maxlength="120" class="form-control" id="rename-video-name" name="title" placeholder="Title" required>
        <label for="rename-video-name">Title</label>
      </div>
      <p class="text-body-secondary small mb-5">The video file is renamed to “position. title”.</p>
      <button type="submit" class="btn btn-primary me-sm-3 me-1">Save</button>
      <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="offcanvas">Cancel</button>
    </form>
  </div>
</div>

<div class="modal fade" id="delete-video-modal" tabindex="-1" aria-labelledby="delete-video-title" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" method="POST" action="{{ route('tutorial.videos.destroy') }}">
      @csrf
      @method('DELETE')
      <input type="hidden" name="file" id="delete-video-file">
      <div class="modal-header">
        <h5 class="modal-title" id="delete-video-title">Delete this video?</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <p class="mb-0">“<strong id="delete-video-name"></strong>” will be removed from the tutorial and its file deleted. This cannot be undone.</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-danger">Delete video</button>
      </div>
    </form>
  </div>
</div>
