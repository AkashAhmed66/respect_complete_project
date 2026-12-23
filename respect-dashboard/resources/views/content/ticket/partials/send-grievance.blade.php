{{--
  A super admin opens a grievance with chosen workers: pick a factory (and department), tick the workers, write it.
  Each worker gets their own grievance in the app, marked as from the Super Admin (resources/js/grievance-send.js).
--}}
@props(['factories', 'currentFactory' => null])

<div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasSend" aria-labelledby="offcanvasSendLabel" style="--bs-offcanvas-width: min(100vw, 40rem)">
  <div class="offcanvas-header border-bottom">
    <div>
      <h5 id="offcanvasSendLabel" class="offcanvas-title mb-0">Send a grievance</h5>
      <small class="text-body-secondary">Opens a conversation with each worker you choose. They get it in their app, from the Super Admin.</small>
    </div>
    <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
  </div>
  <div class="offcanvas-body mx-0 flex-grow-0 h-100">
    <form id="sendGrievanceForm" class="pt-0" novalidate
      data-factories="{{ json_encode($factories) }}" data-current="{{ $currentFactory }}">
      <div class="row g-4 mb-4">
        <div class="col-sm-6">
          <div class="form-floating form-floating-outline">
            <select class="form-select" id="send-factory" name="factory_id" @disabled($currentFactory)>
              @unless ($currentFactory)<option value="">Choose a factory</option>@endunless
              @foreach ($factories as $factory)
                <option value="{{ $factory['id'] }}" @selected($currentFactory == $factory['id'])>{{ $factory['name'] }}</option>
              @endforeach
            </select>
            <label for="send-factory">Factory</label>
          </div>
        </div>
        <div class="col-sm-6">
          <div class="form-floating form-floating-outline">
            <select class="form-select" id="send-department" disabled><option value="">All departments</option></select>
            <label for="send-department">Department</label>
          </div>
        </div>
      </div>

      <div class="send-workers mb-4">
        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
          <span class="fw-medium">Workers <span class="text-danger" aria-hidden="true">*</span></span>
          <span class="text-body-secondary small ms-auto" data-send-count>Choose a factory first.</span>
        </div>
        <div class="d-flex flex-wrap flex-sm-nowrap gap-2 mb-2">
          <div class="input-group input-group-sm input-group-merge flex-grow-1" style="flex-basis: 14rem;">
            <span class="input-group-text"><i class="ri-search-line"></i></span>
            <input type="search" class="form-control" id="send-search" placeholder="Find by name, ID or email" aria-label="Find a worker" disabled>
          </div>
          <button type="button" class="btn btn-sm btn-outline-secondary text-nowrap" id="send-select-shown" disabled>Select all shown</button>
          <button type="button" class="btn btn-sm btn-text-secondary text-nowrap" id="send-clear" disabled>Clear</button>
        </div>
        <div class="send-list" id="send-list" role="group" aria-label="Workers"></div>
        <div class="invalid-feedback d-block" id="send-workers-error" hidden></div>
      </div>

      <div class="form-floating form-floating-outline mb-4">
        <select class="form-select" id="send-topic" name="topic">
          <option value="">Choose a topic</option>
          @foreach (\App\Http\Controllers\Grievance\GrievanceSendController::TOPICS as $topic)
            <option value="{{ $topic }}">{{ \Illuminate\Support\Str::headline($topic) }}</option>
          @endforeach
        </select>
        <label for="send-topic">Topic</label>
      </div>
      <div class="form-floating form-floating-outline mb-4">
        <input type="text" class="form-control" id="send-title" name="title" maxlength="1000" placeholder="Title" autocomplete="off">
        <label for="send-title">Title</label>
      </div>
      <div class="mb-4">
        <label class="form-label" for="send-details">Details</label>
        <textarea id="send-details" name="details" class="form-control" rows="6" data-rich data-rich-max="4000" data-rich-kind="grievance"
          placeholder="What the worker needs to know or do."></textarea>
        <div class="form-text text-end" data-ce-counter-for="send-details"></div>
      </div>
      <div class="form-floating form-floating-outline mb-5">
        <input type="file" id="send-image" name="image" class="form-control" accept="image/jpeg,image/png,image/gif,image/webp" aria-label="Picture">
        <label for="send-image">Picture (optional)</label>
      </div>
      <div class="invalid-feedback d-block mb-3" id="send-error" hidden></div>

      <button type="submit" class="btn btn-primary me-sm-3 me-1" id="send-submit"><i class="ri-send-plane-line me-1"></i>Send grievance</button>
      <button type="reset" class="btn btn-outline-secondary" data-bs-dismiss="offcanvas">Cancel</button>
    </form>
  </div>
</div>
