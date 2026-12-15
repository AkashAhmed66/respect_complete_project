{{-- Super admin controls: add, rename (which also reorders) and delete. Included only for users who may manage videos. --}}
<div class="modal fade" id="add-video-modal" tabindex="-1" aria-labelledby="add-video-title" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" method="POST" action="{{ route('tutorial.videos.store') }}" enctype="multipart/form-data" data-busy="Uploading…">
      @csrf
      <div class="modal-header">
        <h5 class="modal-title" id="add-video-title">Add a video</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="row g-4">
          <div class="col-4">
            <div class="form-floating form-floating-outline">
              <input type="number" min="0" max="9999" class="form-control" id="add-video-position" name="position" value="{{ $nextPosition }}">
              <label for="add-video-position">Position</label>
            </div>
          </div>
          <div class="col-8">
            <div class="form-floating form-floating-outline">
              <input type="text" maxlength="120" class="form-control" id="add-video-name" name="title" placeholder="Title" required>
              <label for="add-video-name">Title</label>
            </div>
          </div>
          <div class="col-12">
            <label for="add-video-file" class="form-label">Video file (MP4)</label>
            <input type="file" class="form-control" id="add-video-file" name="video" accept="video/mp4" required>
            <div class="form-text">Up to {{ $maxUploadMb }} MB. Lessons play in order of their position number.</div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Add video</button>
      </div>
    </form>
  </div>
</div>

<div class="modal fade" id="rename-video-modal" tabindex="-1" aria-labelledby="rename-video-title" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" method="POST" action="{{ route('tutorial.videos.rename') }}">
      @csrf
      @method('PATCH')
      <input type="hidden" name="file" id="rename-video-file">
      <div class="modal-header">
        <h5 class="modal-title" id="rename-video-title">Rename or move lesson</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="row g-4">
          <div class="col-4">
            <div class="form-floating form-floating-outline">
              <input type="number" min="0" max="9999" class="form-control" id="rename-video-position" name="position">
              <label for="rename-video-position">Position</label>
            </div>
          </div>
          <div class="col-8">
            <div class="form-floating form-floating-outline">
              <input type="text" maxlength="120" class="form-control" id="rename-video-name" name="title" placeholder="Title" required>
              <label for="rename-video-name">Title</label>
            </div>
          </div>
          <div class="col-12">
            <div class="form-text mt-0">The file is renamed to “position. title”. Change the position number to move the lesson: lessons play in order of this number.</div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Save</button>
      </div>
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
