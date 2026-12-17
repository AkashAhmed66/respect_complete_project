{{--
  Cover picture: drop or browse, with a thumbnail, the file's name and size, and Remove. When an
  item is edited without picking a new file, the current picture is kept.
--}}
@props(['id', 'name'])

<div class="ce-field" data-ce-image>
  <label class="form-label" for="{{ $id }}">Cover picture <span class="text-body-secondary fw-normal">(optional)</span></label>
  <input type="file" id="{{ $id }}" name="{{ $name }}" class="ce-shadow-input" tabindex="-1" accept="image/jpeg,image/png,image/gif,image/webp">
  <div class="ce-drop" data-ce-drop>
    <div class="ce-drop-empty" role="button" tabindex="0" data-ce-browse aria-controls="{{ $id }}">
      <span class="ce-drop-icon"><i class="ri-image-add-line"></i></span>
      <div>
        <div class="fw-medium text-heading">Drop a picture here or <span class="text-primary">browse</span></div>
        <small class="text-body-secondary">JPG, PNG, WEBP or GIF, up to 5 MB. Landscape (16:9, e.g. 1280 × 720) fills the app best.</small>
      </div>
    </div>
    <div class="ce-drop-filled">
      <img alt="" data-ce-thumb>
      <div class="min-w-0 flex-grow-1">
        <div class="fw-medium text-heading text-truncate" data-ce-file-name></div>
        <small class="text-body-secondary" data-ce-file-meta></small>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-sm btn-outline-secondary" data-ce-replace><i class="ri-refresh-line me-1"></i>Replace</button>
        <button type="button" class="btn btn-sm btn-outline-danger" data-ce-remove><i class="ri-close-line me-1"></i>Remove</button>
      </div>
    </div>
  </div>
  <div class="form-text" data-ce-image-hint>No picture? The app shows its standard picture for this section.</div>
  <div class="invalid-feedback d-block" data-ce-image-error hidden></div>
</div>
