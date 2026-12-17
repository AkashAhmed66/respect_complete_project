{{--
  Who receives the content: one chip per department and an "All departments" switch.

  The chosen names are written to the `departments` field (joined with a comma and seven spaces,
  which is how the mobile API splits them); the checkboxes keep the name "option" that the page
  scripts already read.
--}}
@props(['departments', 'required' => false])

<div class="ce-field" data-ce-departments>
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
    <label class="form-label mb-0" for="selectAll">
      Departments @if ($required)<span class="text-danger" aria-hidden="true">*</span>@endif
    </label>
    @if ($departments->isNotEmpty())
      <div class="form-check form-switch mb-0">
        <input class="form-check-input" type="checkbox" role="switch" id="selectAll" value="nothing">
        <label class="form-check-label" for="selectAll">All departments</label>
      </div>
    @endif
  </div>

  @if ($departments->isEmpty())
    <div class="ce-empty">
      <i class="ri-building-2-line"></i>
      <div>
        <div class="fw-medium">This factory has no departments yet</div>
        <small>Add them under Departments first; workers only see content sent to their department.</small>
      </div>
    </div>
  @else
    @if ($departments->count() > 8)
      <div class="input-group input-group-sm input-group-merge mb-2">
        <span class="input-group-text"><i class="ri-search-line"></i></span>
        <input type="search" class="form-control" placeholder="Find a department" data-ce-dept-search aria-label="Find a department">
      </div>
    @endif
    <div class="ce-chips" role="group" aria-label="Departments">
      @foreach ($departments as $department)
        <input type="checkbox" class="btn-check" name="option" id="department-{{ $loop->index }}"
          value="{{ $department->name }}" autocomplete="off">
        <label class="ce-chip-option" for="department-{{ $loop->index }}" data-ce-dept-name="{{ \Illuminate\Support\Str::lower($department->name) }}">
          <i class="ri-check-line" aria-hidden="true"></i>{{ $department->name }}
        </label>
      @endforeach
    </div>
  @endif
  <div class="form-text" data-ce-dept-count>No department selected yet.</div>
  <input type="text" name="departments" id="departments" class="ce-shadow-input" tabindex="-1" aria-hidden="true" readonly>
</div>
