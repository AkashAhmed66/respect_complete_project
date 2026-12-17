{{--
  The filter bar above a content list: author, department, publish date range, plus a category (tips) or a
  status (quizzes, surveys), with "Clear filters" and "Download" (Excel of what the filters show).

  The page script wires it up with initContentFilters() (resources/js/shared/content-filters.js).
--}}
@props([
  'downloadUrl',
  'departments',
  'author' => true,
  'categories' => null,
  'status' => false,
  'noun' => 'list',
])

@php
  $fields = 3 + ($author ? 1 : 0) + ($categories !== null ? 1 : 0) + ($status ? 1 : 0);
@endphp

<div class="card-header pb-0">
  <h5 class="card-title mb-4">Search Filter</h5>
  <form id="content-filters" class="rx-filter-bar" style="--rx-filter-cols: {{ min($fields + 1, 5) }}" autocomplete="off"
    data-download-url="{{ $downloadUrl }}">
    @if ($author)
      <div class="rx-filter-field">
        <div class="form-floating form-floating-outline">
          <input type="search" id="filter-author" name="author" class="form-control" placeholder="Author" maxlength="255">
          <label for="filter-author">Author</label>
        </div>
      </div>
    @endif
    <div class="rx-filter-field">
      <div class="form-floating form-floating-outline">
        <select id="filter-department" name="department" class="form-select">
          <option value="">All departments</option>
          @foreach ($departments as $department)
            <option value="{{ $department->name }}">{{ $department->name }}</option>
          @endforeach
        </select>
        <label for="filter-department">Department</label>
      </div>
    </div>
    @if ($categories !== null)
      <div class="rx-filter-field">
        <div class="form-floating form-floating-outline">
          <select id="filter-category" name="category" class="form-select">
            <option value="">All categories</option>
            @foreach ($categories as $id => $name)
              <option value="{{ $id }}">{{ $name }}</option>
            @endforeach
          </select>
          <label for="filter-category">Category</label>
        </div>
      </div>
    @endif
    @if ($status)
      <div class="rx-filter-field">
        <div class="form-floating form-floating-outline">
          <select id="filter-status" name="status" class="form-select">
            <option value="">All</option>
            <option value="draft">Draft</option>
            <option value="live">Live</option>
            <option value="ended">Ended</option>
          </select>
          <label for="filter-status">Status</label>
        </div>
      </div>
    @endif
    <div class="rx-filter-field">
      <div class="form-floating form-floating-outline">
        <input type="date" id="filter-date-from" name="date_from" class="form-control">
        <label for="filter-date-from">Published from</label>
      </div>
    </div>
    <div class="rx-filter-field">
      <div class="form-floating form-floating-outline">
        <input type="date" id="filter-date-to" name="date_to" class="form-control">
        <label for="filter-date-to">Published to</label>
      </div>
    </div>
    <div class="rx-filter-actions">
      <button type="reset" class="btn btn-outline-secondary btn-sm">
        <i class="ri-refresh-line me-1"></i>Clear filters
      </button>
      <button type="button" class="btn btn-success btn-sm" data-rx-download title="Download the {{ $noun }} shown here (with these filters) as an Excel file">
        <i class="ri-file-excel-2-line me-1"></i>Download
      </button>
    </div>
  </form>
</div>
