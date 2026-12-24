@php
  use App\Services\Monitoring\Format;

  $json = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
  $host = $live['host'];
  $findingIcons = ['danger' => 'ri-error-warning-line', 'warning' => 'ri-alert-line', 'info' => 'ri-information-line'];
  $largest = $database['largest'][0]['size'] ?? 0;
  $boot = [
    'live' => $live,
    'history' => $history,
    'spark' => $spark,
    'thresholds' => config('monitoring.thresholds'),
    'canManage' => $canManage,
    'urls' => [
      'live' => route('system-health.live'),
      'history' => route('system-health.history'),
      'errors' => route('system-health.errors'),
      'resolveAll' => route('system-health.errors.resolve-all'),
      'error' => url('system-health/errors'),
      'failedJobs' => route('system-health.failed-jobs'),
      'jobs' => url('system-health/failed-jobs'),
    ],
  ];
@endphp
@extends('layouts/layoutMaster')

@section('title', 'System Health')

@section('vendor-style')
@vite([
  'resources/assets/vendor/libs/apex-charts/apex-charts.scss',
  'resources/assets/vendor/libs/sweetalert2/sweetalert2.scss'
])
@endsection

@section('vendor-script')
@vite([
  'resources/assets/vendor/libs/apex-charts/apexcharts.js',
  'resources/assets/vendor/libs/sweetalert2/sweetalert2.js'
])
@endsection

@section('page-script')
<script>
  window.systemHealth = @json($boot, $json);
</script>
@vite(['resources/js/system-health.js'])
@endsection

@section('content')
<div class="rx-sh">

  {{-- Title, the machine, and the refresh controls. --}}
  <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-6 rx-page-head">
    <div class="rx-head-text">
      <h4 class="mb-1">System health</h4>
      <p class="mb-0 text-body-secondary">
        <i class="ri-server-line me-1" aria-hidden="true"></i>{{ $host['name'] }}<span class="mx-2" aria-hidden="true">/</span>{{ $host['os'] }}
      </p>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-3 rx-page-actions">
      <span class="small text-body-secondary" id="shChecked" aria-live="polite">Checked just now</span>
      <div class="form-check form-switch mb-0">
        <input class="form-check-input" type="checkbox" role="switch" id="shLive" checked>
        <label class="form-check-label" for="shLive">Live updates</label>
      </div>
      <button type="button" class="btn btn-sm btn-outline-primary" id="shRefresh">
        <i class="ri-refresh-line me-1" aria-hidden="true"></i>Refresh
      </button>
    </div>
  </div>

  {{-- One verdict for everything, and what needs attention. --}}
  <div class="card mb-6 rx-sh-banner" id="shBanner" data-status="{{ $live['status'] }}">
    <div class="card-body d-flex flex-column flex-md-row gap-4 align-items-md-center">
      <div class="d-flex gap-4 align-items-start flex-grow-1">
        <span class="rx-sh-signal" aria-hidden="true"><i class="ri-heart-pulse-line"></i></span>
        <div class="flex-grow-1 min-w-0">
          <h5 class="mb-1" id="shHeadline">{{ $live['headline'] }}</h5>
          <div id="shProblems" class="text-body-secondary"></div>
        </div>
      </div>
      <div class="rx-sh-tally" id="shTally" aria-label="Check results"></div>
    </div>
  </div>

  {{-- The machine's usage right now, with the last hour behind each figure. --}}
  <div class="row g-6 mb-6 rx-sh-meters">
    @foreach ([
      'cpu' => ['Processor', 'ri-cpu-line', 'primary'],
      'memory' => ['Memory', 'ri-ram-line', 'info'],
      'disk' => ['Disk', 'ri-hard-drive-3-line', 'warning'],
      'load' => ['Load', 'ri-dashboard-3-line', 'success'],
      'uptime' => ['Uptime', 'ri-time-line', 'secondary'],
    ] as $key => [$label, $icon, $tone])
      <div class="col-6 col-md-4 col-xl">
        <div class="card h-100 rx-sh-meter" id="shMeter-{{ $key }}" data-status="ok">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
              <span class="avatar avatar-sm">
                <span class="avatar-initial rounded bg-label-{{ $tone }}"><i class="{{ $icon }} ri-20px" aria-hidden="true"></i></span>
              </span>
              <span class="rx-sh-dot" aria-hidden="true"></span>
            </div>
            <div class="text-body-secondary small mb-1">{{ $label }}</div>
            <div class="rx-sh-value" data-field="value">—</div>
            <div class="small text-body-secondary rx-sh-detail" data-field="detail">&nbsp;</div>
            @if (in_array($key, ['cpu', 'memory', 'disk'], true))
              <div class="progress rx-sh-bar mt-3" role="progressbar" aria-label="{{ $label }} used" aria-valuemin="0" aria-valuemax="100">
                <div class="progress-bar" data-field="bar" style="width: 0%"></div>
              </div>
            @endif
            <div class="rx-sh-spark" data-spark="{{ $key }}"></div>
          </div>
        </div>
      </div>
    @endforeach
  </div>

  {{-- Every part the dashboard and the app depend on, tested on each refresh. --}}
  <div class="card mb-6">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-start gap-2">
      <div>
        <h5 class="card-title mb-1">Services</h5>
        <p class="mb-0 small text-body-secondary">Each one is actually tested on every refresh, not just checked for a setting.</p>
      </div>
    </div>
    <div class="card-body">
      <div class="row g-4" id="shChecks"></div>
    </div>
  </div>

  {{-- Usage over time. --}}
  <div class="row g-6 mb-6">
    <div class="col-xl-8">
      <div class="card h-100">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-start gap-3">
          <div>
            <h5 class="card-title mb-1">Resource usage</h5>
            <p class="mb-0 small text-body-secondary" id="shPeaks">&nbsp;</p>
          </div>
          <div class="btn-group btn-group-sm" role="group" aria-label="Time range" id="shRange">
            @foreach (['1h' => '1 hour', '24h' => '24 hours', '7d' => '7 days', '30d' => '30 days'] as $range => $label)
              <button type="button" class="btn btn-outline-primary {{ $range === '24h' ? 'active' : '' }}" data-range="{{ $range }}" aria-pressed="{{ $range === '24h' ? 'true' : 'false' }}">{{ $range }}<span class="visually-hidden"> ({{ $label }})</span></button>
            @endforeach
          </div>
        </div>
        <div class="card-body pt-2">
          <div id="shUsageChart" class="rx-sh-chart"></div>
        </div>
      </div>
    </div>
    <div class="col-xl-4">
      <div class="card h-100">
        <div class="card-header">
          <h5 class="card-title mb-1">Queue and database</h5>
          <p class="mb-0 small text-body-secondary">Jobs waiting for a worker, and open database connections.</p>
        </div>
        <div class="card-body pt-2">
          <div id="shActivityChart" class="rx-sh-chart"></div>
        </div>
      </div>
    </div>
  </div>

  {{-- Errors from the dashboard and the API, grouped. --}}
  <div class="card mb-6" id="shErrors">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-start gap-3">
      <div>
        <h5 class="card-title mb-1">Errors <span class="badge rounded-pill bg-label-danger ms-1 align-middle" id="shErrorCount" hidden></span></h5>
        <p class="mb-0 small text-body-secondary">From the dashboard and the app API. Repeats of the same error add to its count instead of a new line.</p>
      </div>
      @if ($canManage)
        <button type="button" class="btn btn-sm btn-outline-secondary" id="shResolveAll">
          <i class="ri-check-double-line me-1" aria-hidden="true"></i>Mark all resolved
        </button>
      @endif
    </div>
    <div class="card-body pb-0">
      <form class="row g-3 align-items-end" id="shErrorFilters" role="search">
        <div class="col-6 col-md-3 col-xl-2">
          <label class="form-label small" for="shErrorStatus">Show</label>
          <select class="form-select form-select-sm" id="shErrorStatus" name="status">
            <option value="open" selected>Open</option>
            <option value="resolved">Resolved</option>
            <option value="all">All</option>
          </select>
        </div>
        <div class="col-6 col-md-3 col-xl-2">
          <label class="form-label small" for="shErrorApp">From</label>
          <select class="form-select form-select-sm" id="shErrorApp" name="app">
            <option value="">Both</option>
            <option value="dashboard">Dashboard</option>
            <option value="api">App API</option>
          </select>
        </div>
        <div class="col-12 col-md-6 col-xl-4">
          <label class="form-label small" for="shErrorSearch">Search</label>
          <input type="search" class="form-control form-control-sm" id="shErrorSearch" name="q" placeholder="Message, file or address" autocomplete="off">
        </div>
      </form>
    </div>
    <div class="table-responsive mt-4">
      <table class="table table-hover mb-0 rx-sh-table rx-cards" id="shErrorTable">
        <thead>
          <tr>
            <th>Error</th>
            <th>From</th>
            <th class="text-end">Count</th>
            <th>Last seen</th>
            <th>First seen</th>
            <th class="text-end" data-rx-actions>Actions</th>
          </tr>
        </thead>
        <tbody></tbody>
      </table>
    </div>
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3 pt-4" id="shErrorPager"></div>
  </div>

  {{-- Background jobs that gave up. --}}
  <div class="card mb-6" id="shJobs">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-start gap-3">
      <div>
        <h5 class="card-title mb-1">Failed background jobs <span class="badge rounded-pill bg-label-warning ms-1 align-middle" id="shJobCount" hidden></span></h5>
        <p class="mb-0 small text-body-secondary">Excel files and pushes that stopped with an error.@if ($canManage) Retry puts a job back on its queue.@endif</p>
      </div>
      @if ($canManage)
        <button type="button" class="btn btn-sm btn-outline-danger d-none" id="shFlushJobs">
          <i class="ri-delete-bin-7-line me-1" aria-hidden="true"></i>Delete all
        </button>
      @endif
    </div>
    <div class="table-responsive">
      <table class="table table-hover mb-0 rx-sh-table rx-cards" id="shJobTable">
        <thead>
          <tr>
            <th>Job</th>
            <th>Queue</th>
            <th>Failed</th>
            <th>Error</th>
            @if ($canManage)
              <th class="text-end" data-rx-actions>Actions</th>
            @endif
          </tr>
        </thead>
        <tbody></tbody>
      </table>
    </div>
  </div>

  <div class="row g-6">
    {{-- The machine and its software. --}}
    <div class="col-xl-6">
      <div class="card h-100">
        <div class="card-header">
          <h5 class="card-title mb-1">Specification</h5>
          <p class="mb-0 small text-body-secondary">The machine, the software it runs and PHP's limits.</p>
        </div>
        <div class="card-body">
          @foreach ($specification as $section => $rows)
            <h6 class="rx-sh-section">{{ $section }}</h6>
            <dl class="rx-sh-spec">
              @foreach ($rows as [$label, $value])
                <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
              @endforeach
            </dl>
          @endforeach
          <h6 class="rx-sh-section">PHP extensions</h6>
          <div class="d-flex flex-wrap gap-2">
            @foreach ($extensions as $extension)
              <span class="badge rounded-pill {{ $extension['loaded'] ? 'bg-label-success' : 'bg-label-danger' }}">
                <i class="{{ $extension['loaded'] ? 'ri-check-line' : 'ri-close-line' }} me-1" aria-hidden="true"></i>{{ $extension['name'] }}<span class="visually-hidden">{{ $extension['loaded'] ? ' installed' : ' missing' }}</span>
              </span>
            @endforeach
          </div>
        </div>
      </div>
    </div>

    <div class="col-xl-6 d-flex flex-column gap-6">
      {{-- Settings that are risky or wrong for this server. --}}
      <div class="card">
        <div class="card-header">
          <h5 class="card-title mb-1">Configuration</h5>
          <p class="mb-0 small text-body-secondary">Settings worth changing on this server. Secret values are never shown.</p>
        </div>
        <div class="card-body">
          @forelse ($findings as $finding)
            <div class="rx-sh-finding" data-level="{{ $finding['level'] }}">
              <i class="{{ $findingIcons[$finding['level']] }} ri-20px" aria-hidden="true"></i>
              <div>
                <div class="fw-medium text-heading">{{ $finding['title'] }}</div>
                <div class="small text-body-secondary">{{ $finding['detail'] }}</div>
              </div>
            </div>
          @empty
            <div class="rx-sh-finding" data-level="ok">
              <i class="ri-shield-check-line ri-20px" aria-hidden="true"></i>
              <div>
                <div class="fw-medium text-heading">Nothing to change</div>
                <div class="small text-body-secondary">Debug mode, logging, uploads, memory and extensions are all set up for this server.</div>
              </div>
            </div>
          @endforelse
        </div>
      </div>

      {{-- How big the database is, and where the space goes. --}}
      <div class="card flex-grow-1">
        <div class="card-header">
          <h5 class="card-title mb-1">Database</h5>
          <p class="mb-0 small text-body-secondary">{{ $database['name'] ? 'Shared by the dashboard and the app API.' : 'Not reachable.' }}</p>
        </div>
        <div class="card-body">
          <div class="row g-4 mb-5 text-center rx-sh-db-figures">
            <div class="col-4"><div class="rx-sh-figure">{{ Format::bytes($database['size']) }}</div><div class="small text-body-secondary">Size</div></div>
            <div class="col-4"><div class="rx-sh-figure">{{ $database['tables'] ?? '—' }}</div><div class="small text-body-secondary">Tables</div></div>
            <div class="col-4"><div class="rx-sh-figure">{{ $database['rows'] !== null ? number_format($database['rows']) : '—' }}</div><div class="small text-body-secondary">Rows (approx.)</div></div>
          </div>
          @if ($database['largest'] !== [])
            <h6 class="rx-sh-section">Largest tables</h6>
            <ul class="list-unstyled mb-0 rx-sh-tables">
              @foreach ($database['largest'] as $table)
                <li>
                  <div class="d-flex justify-content-between gap-3 small mb-1">
                    <span class="text-heading text-truncate">{{ $table['name'] }}</span>
                    <span class="text-body-secondary text-nowrap">{{ number_format($table['rows']) }} rows · {{ Format::bytes($table['size']) }}</span>
                  </div>
                  <div class="progress" style="height: 4px" aria-hidden="true">
                    <div class="progress-bar bg-primary" style="width: {{ $largest > 0 ? max(2, round($table['size'] / $largest * 100)) : 0 }}%"></div>
                  </div>
                </li>
              @endforeach
            </ul>
          @endif
        </div>
      </div>
    </div>
  </div>
</div>

{{-- One error in full. --}}
<div class="offcanvas offcanvas-end rx-sh-offcanvas" tabindex="-1" id="shErrorPanel" aria-labelledby="shErrorPanelTitle">
  <div class="offcanvas-header border-bottom">
    <h5 class="offcanvas-title" id="shErrorPanelTitle">Error</h5>
    <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
  </div>
  <div class="offcanvas-body" id="shErrorBody"></div>
</div>
@endsection
