@extends('layouts/layoutMaster')

@section('title', 'Grievance Management')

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
@vite(['resources/js/ticket-management.js'])
@endsection

@section('content')

<div class="row g-6 mb-6 rx-stats">
  <div class="col-sm-6 col-xl-4">
    <div class="card">
      <div class="card-body">
        <div class="d-flex justify-content-between">
          <div class="me-1">
            <p class="text-heading mb-1">Grievances</p>
            <div class="d-flex align-items-center">
              <h4 class="mb-1 me-2">{{$total_ticket}}</h4>
              <p class="text-success mb-1">(100%)</p>
            </div>
            <small class="mb-0">Total Grievances</small>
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
            <p class="text-heading mb-1">Closed Ticket</p>
            <div class="d-flex align-items-center">
              <h4 class="mb-1 me-1">{{$ticket_resolved}}</h4>
              <p class="text-success mb-1">({{round($ticket_resolved / max($total_ticket, 1) * 100, 2)}}%)</p>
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
            <p class="text-heading mb-1">Open Ticket</p>
            <div class="d-flex align-items-center">
              <h4 class="mb-1 me-1">{{$total_ticket - $ticket_resolved}}</h4>
              <p class="text-danger mb-1">({{round(($total_ticket - $ticket_resolved) / max($total_ticket, 1) * 100, 2)}}%)</p>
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
<!-- Ticket List Table -->
<div class="card">
  <div class="card-header pb-0">
    <h5 class="card-title mb-4">Search Filter</h5>
    <form id="grievance-filters" class="rx-filter-bar" style="--rx-filter-cols: {{ $factories->isNotEmpty() ? 3 : 5 }}" autocomplete="off">
      @if ($factories->isNotEmpty())
      <div class="rx-filter-field">
        <div class="form-floating form-floating-outline">
          <select id="filter-factory" name="factory" class="form-select">
            <option value="">All factories</option>
            @foreach ($factories as $factory)
            <option value="{{ $factory->id }}">{{ $factory->name }}</option>
            @endforeach
          </select>
          <label for="filter-factory">Factory</label>
        </div>
      </div>
      @endif
      <div class="rx-filter-field">
        <div class="form-floating form-floating-outline">
          <select id="filter-topic" name="topic" class="form-select">
            <option value="">All topics</option>
            @foreach ($topics as $topic)
            <option value="{{ $topic }}">{{ $topic }}</option>
            @endforeach
          </select>
          <label for="filter-topic">Topic</label>
        </div>
      </div>
      <div class="rx-filter-field">
        <div class="form-floating form-floating-outline">
          <select id="filter-status" name="status" class="form-select">
            <option value="">All</option>
            <option value="open">Open</option>
            <option value="closed">Closed</option>
          </select>
          <label for="filter-status">Status</label>
        </div>
      </div>
      <div class="rx-filter-field">
        <div class="form-floating form-floating-outline">
          <select id="filter-anonymous" name="anonymous" class="form-select">
            <option value="">All</option>
            <option value="yes">Yes</option>
            <option value="no">No</option>
          </select>
          <label for="filter-anonymous">Anonymous</label>
        </div>
      </div>
      <div class="rx-filter-field">
        <div class="form-floating form-floating-outline">
          <input type="date" id="filter-date-from" name="date_from" class="form-control">
          <label for="filter-date-from">From date</label>
        </div>
      </div>
      <div class="rx-filter-field">
        <div class="form-floating form-floating-outline">
          <input type="date" id="filter-date-to" name="date_to" class="form-control">
          <label for="filter-date-to">To date</label>
        </div>
      </div>
      <div class="rx-filter-actions">
        <button type="reset" class="btn btn-outline-secondary btn-sm">
          <i class="ri-refresh-line me-1"></i>Clear filters
        </button>
        <button type="button" class="btn btn-success btn-sm" data-rx-download title="Download the grievances shown here (with these filters) as an Excel file">
          <i class="ri-file-excel-2-line me-1"></i>Download
        </button>
      </div>
    </form>
  </div>
  <div class="card-datatable table-responsive">
    <table class="datatables-users table" data-show-factory="{{ $factories->isNotEmpty() ? 1 : 0 }}" data-factory-name="{{ $factoryName }}" data-can-respond="{{ auth()->user()->can('grievances.respond') ? 1 : 0 }}" data-can-delete="{{ auth()->user()->can('grievances.delete') ? 1 : 0 }}"></table>
  </div>
  @can('grievances.respond')
  <!-- Offcanvas to edit a grievance -->
  <div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasAddUser" aria-labelledby="offcanvasAddUserLabel">
    <div class="offcanvas-header border-bottom">
      <h5 id="offcanvasAddUserLabel" class="offcanvas-title">Edit Grievance</h5>
      <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body mx-0 flex-grow-0 h-100">
      <form class="add-new-user pt-0" id="addNewTicketForm">
        <input type="hidden" name="id" id="data_id">

        <div class="form-floating form-floating-outline mb-5">
          <input type="text" class="form-control" id="add-topic" placeholder="Workplace Harassment" name="topic" aria-label="Topic" />
          <label for="add-topic">Topic</label>
        </div>
        <div class="form-floating form-floating-outline mb-5">
          <input type="text" id="add-title" class="form-control" placeholder="Inappropriate behavior from supervisor in Production Department" aria-label="Title" name="title" />
          <label for="add-title">Title</label>
        </div>
        <div class="mb-5">
          <label class="form-label" for="add-details">Details</label>
          <textarea id="add-details" name="details" class="form-control" rows="6" data-rich data-rich-max="4000" data-rich-kind="grievance" data-rich-saves="ticket-list" placeholder="Describe the incident: what happened, when, where, and who saw it."></textarea>
          <div class="form-text text-end" data-ce-counter-for="add-details"></div>
        </div>
        <div class="form-floating form-floating-outline mb-5">
          <input type="file" id="add-imageUrl" name="imageUrl" class="form-control" accept="image/jpeg,image/png,image/gif,image/webp" aria-label="Image" />
          <label for="add-imageUrl">Image</label>
        </div>

        <button type="submit" class="btn btn-primary me-sm-3 me-1 data-submit">Submit</button>
        <button type="reset" class="btn btn-outline-secondary" data-bs-dismiss="offcanvas">Cancel</button>
      </form>
    </div>
  </div>
  @endcan
  @if ($sendFactories)
    @include('content.ticket.partials.send-grievance', ['factories' => $sendFactories, 'currentFactory' => auth()->user()->factory_id > 0 ? auth()->user()->factory_id : null])
  @endif
</div>
@endsection
