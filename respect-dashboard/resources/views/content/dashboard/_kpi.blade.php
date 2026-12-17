{{-- One headline figure: icon, big number, label, a hint and an optional progress bar. --}}
@php
  $tone = $tone ?? 'primary';
  $progress = $progress ?? null;
@endphp
<div class="card h-100 rx-kpi">
  <div class="card-body">
    <div class="d-flex align-items-start justify-content-between gap-3 mb-4">
      <span class="avatar avatar-md">
        <span class="avatar-initial rounded bg-label-{{ $tone }}"><i class="{{ $icon }} ri-22px" aria-hidden="true"></i></span>
      </span>
      @isset($href)
        <a href="{{ $href }}" class="text-body-secondary" aria-label="Open {{ $label }}"><i class="ri-arrow-right-up-line ri-20px" aria-hidden="true"></i></a>
      @endisset
    </div>
    <div class="rx-kpi-value">{{ $value }}</div>
    <div class="fw-medium text-heading mb-1">{{ $label }}</div>
    <div class="text-body-secondary small">{{ $hint }}</div>
    @if ($progress !== null)
      <div class="progress mt-3 rx-kpi-progress" role="progressbar" aria-valuenow="{{ $progress }}" aria-valuemin="0" aria-valuemax="100" aria-label="{{ $label }}">
        <div class="progress-bar bg-{{ $tone }}" style="width: {{ $progress }}%"></div>
      </div>
    @endif
  </div>
</div>
