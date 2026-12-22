{{--
  Who receives the content: one chip per department and an "All departments" switch.

  The chosen names are written to the `departments` field (joined with a comma and seven spaces,
  which is how the mobile API splits them); the checkboxes keep the name "option" that the page
  scripts already read.
--}}
@props(['departments', 'required' => false, 'picker' => null])

@if ($picker)
{{-- A super admin in the platform view: everyone, or chosen factories with their departments (audience-picker.js). --}}
<div class="ce-field ap" data-ce-audience data-picker="{{ json_encode($picker) }}">
  <div class="ce-label-row">
    <span class="form-label mb-0" id="ap-label">Who receives it <span class="text-danger" aria-hidden="true">*</span></span>
    <span class="ce-counter" data-ap-summary></span>
  </div>
  <div class="ap-modes" role="radiogroup" aria-labelledby="ap-label">
    <label class="ap-mode"><input type="radio" name="ap-mode" value="targets" class="form-check-input"><span><i class="ri-building-2-line" aria-hidden="true"></i> Chosen factories</span></label>
    <label class="ap-mode"><input type="radio" name="ap-mode" value="all" class="form-check-input"><span><i class="ri-global-line" aria-hidden="true"></i> Everyone</span></label>
  </div>
  <div data-ap-targets>
    <div class="ap-tools">
      @if (count($picker) > 6)
        <div class="input-group input-group-sm input-group-merge">
          <span class="input-group-text"><i class="ri-search-line"></i></span>
          <input type="search" class="form-control" placeholder="Find a factory" data-ap-search aria-label="Find a factory">
        </div>
      @endif
      <div class="form-check form-switch mb-0 ms-auto"><input class="form-check-input" type="checkbox" role="switch" id="ap-all" data-ap-all-factories><label class="form-check-label" for="ap-all">All factories</label></div>
    </div>
    <div class="ap-list" data-ap-list></div>
    <div class="form-text">Tick a factory, then open it to choose some of its departments. Workers only see what is sent to their factory and department.</div>
  </div>
  <input type="hidden" name="audience" id="audience">
  <input type="text" name="departments" id="departments" class="ce-shadow-input" tabindex="-1" aria-hidden="true" readonly>
</div>
@else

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
@endif
