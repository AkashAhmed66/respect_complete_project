{{-- A titled card holding one chart. The title links to the page it summarises when the user may open it. --}}
<div class="{{ $col ?? 'col-12 col-md-6 col-xl-4' }}">
  <div class="card h-100">
    <div class="card-header">
      <h5 class="mb-1">
        @if (isset($href) && isset($can) && auth()->user()->can($can))
          <a href="{{ $href }}">{{ $title }}</a>
        @else
          {{ $title }}
        @endif
      </h5>
    </div>
    <div class="card-body">
      <div id="{{ $id }}" class="rx-chart-slot"></div>
    </div>
  </div>
</div>
