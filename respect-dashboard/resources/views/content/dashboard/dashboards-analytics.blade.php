@php
$configData = Helper::appClasses();
@endphp
@extends('layouts/layoutMaster')

@section('title', 'Dashboard - Analytics')
@section('vendor-style')
@vite([
  'resources/assets/vendor/libs/apex-charts/apex-charts.scss',
  'resources/assets/vendor/libs/swiper/swiper.scss'
])
@endsection

@section('page-style')
<!-- Page -->
@vite([
  'resources/assets/vendor/scss/pages/cards-statistics.scss',
  'resources/assets/vendor/scss/pages/cards-analytics.scss'
])
@endsection

@section('vendor-script')
@vite([
  'resources/assets/vendor/libs/apex-charts/apexcharts.js',
  'resources/assets/vendor/libs/swiper/swiper.js'
])
@endsection

@section('page-script')
@vite(['resources/assets/js/dashboards-analytics.js'])
@endsection

@section('content')
<div class="row g-6 pb-6">
  <!-- Welcome Card -->
    @php
      $context = app(\App\Support\Tenancy\FactoryContext::class);
      $scopeName = $currentFactory?->name ?? 'All factories';
    @endphp
    <div class="col-md-12 col-xxl-8">
      <div class="card h-100">
        <div class="card-body d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-4">
          <div>
            <h4 class="card-title mb-2">Welcome back, <span class="fw-bold">{{ auth()->user()->name }}</span></h4>
            <p class="mb-1">You are signed in as <span class="fw-medium">{{ auth()->user()->role?->name ?? 'User' }}</span>.</p>
            <p class="mb-0 text-body-secondary">
              Showing figures for <span class="fw-medium text-heading">{{ $scopeName }}</span>@if($currentFactory?->location), {{ $currentFactory->location }}@endif.
            </p>
          </div>
          @if ($context->canSwitchFactories())
            <a href="{{ route('factory-brand-management') }}" class="btn btn-outline-primary flex-shrink-0">
              <i class="ri-swap-line me-1_5"></i>Switch factory
            </a>
          @endif
        </div>
      </div>
    </div>
    <!--/ Welcome Card -->

    <!-- Statistics Total Order -->
    @can('factories.view')
    <div class="col-xxl-2 col-sm-6">
      <div class="card h-100">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
            <div class="avatar">
              <div class="avatar-initial bg-label-primary rounded-3">
                <div class="ri-building-3-line ri-26px"></div>
              </div>
            </div>
          </div>
          <div class="card-info mt-5">
            <h5 class="mb-1">{{$factory_count}}</h5>
            <p>Total Factories</p>
            {{-- <div class="badge bg-label-secondary rounded-pill">This Month</div> --}}
          </div>
        </div>
      </div>
    </div>
  @else
    <div class="col-xxl-2 col-sm-6">
      <div class="card h-100">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
            <div class="avatar">
              <div class="avatar-initial bg-label-primary rounded-3">
                <div class="ri-empathize-fill ri-26px"></div>
              </div>
            </div>
          </div>
          <div class="card-info mt-5">
            <h5 class="mb-1">{{$user_count}}</h5>
            <p>Total Employee</p>
            <div class="badge bg-label-secondary rounded-pill">{{ $scopeName }}</div>
          </div>
        </div>
      </div>
    </div>
  @endcan
  <!--/ Statistics Total Order -->

  <!-- Sessions line chart -->
  <div class="col-xxl-2 col-sm-6">
    <div class="card h-100">
      <div class="card-header pb-0">
        <span class="d-block card-subtitle">Gender Equality</span>
        <div class="d-flex align-items-center mb-1 flex-wrap">
          {{-- <h5 class="mb-0 me-1"></h5> --}}
          {{-- <p class="mb-0 text-success">+62%</p> --}}
        </div>
      </div>
      <div class="card-body">
        <div id="sessions"></div>
      </div>
    </div>
  </div>
  <!--/ Sessions line chart -->

  <!-- Total Transactions & Report Chart -->
  
  <!--/ Total Transactions & Report Chart -->

  <!-- Anouncement Chart -->
  <div class="col-12 col-xxl-4 col-md-6">
    <div class="card h-100">
      <div class="card-header">
        <div class="d-flex justify-content-between">
          <h5 class="mb-1"><a href="{{route('notice-management')}}">Notice</a></h5>
        </div>
      </div>
      <div class="card-body">
        <div id="overviewChartAnouncement"></div>
      </div>
    </div>
  </div>
  <!--/ Anouncement Chart -->

    <!-- Tips Chart -->
    <div class="col-12 col-xxl-4 col-md-6">
      <div class="card h-100">
        <div class="card-header">
          <div class="d-flex justify-content-between">
            <h5 class="mb-1"><a href="{{route('tips-management')}}">Tips</a></h5>
          </div>
        </div>
        <div class="card-body">
          <div id="overviewChartTips"></div>
        </div>
      </div>
    </div>
    <!--/ Tips Chart -->

    <!-- Quiz Chart -->
    <div class="col-12 col-xxl-4 col-md-6">
      <div class="card h-100">
        <div class="card-header">
          <div class="d-flex justify-content-between">
            <h5 class="mb-1"><a href="{{route('survey-management')}}">Quiz & learn</a></h5>
          </div>
        </div>
        <div class="card-body">
          <div id="overviewChartQuiz"></div>
        </div>
      </div>
    </div>
    <!--/ Quiz Chart -->

    <!-- Grievances Chart -->
    @if ($showGrievances)
    <div class="col-12 col-xxl-4 col-md-6">
      <div class="card h-100">
        <div class="card-header">
          <div class="d-flex justify-content-between">
            <h5 class="mb-1"><a href="{{route('ticket-management')}}">Grievances</a></h5>
          </div>
        </div>
        <div class="card-body">
          <div id="salesCountryChartGrievances"></div>
        </div>
      </div>
    </div>
    @endif
    <!--/ Grievances Chart -->

    <!-- Training Chart -->
    <div class="col-12 col-xxl-4 col-md-6">
      <div class="card h-100">
        <div class="card-header">
          <div class="d-flex justify-content-between">
            <h5 class="mb-1"><a href="{{route('training-management')}}">Training</a></h5>
          </div>
        </div>
        <div class="card-body">
          <div id="salesCountryChartTraining"></div>
        </div>
      </div>
    </div>
    <!--/ Training Chart -->
    <!-- Satisfactory Survey Chart -->
    <div class="col-12 col-xxl-4 col-md-6">
      <div class="card h-100">
        <div class="card-header">
          <div class="d-flex justify-content-between">
            <h5 class="mb-1"><a href="{{route('happiness-management')}}">Survey</a></h5>
          </div>
        </div>
        <div class="card-body">
          <div id="overviewChartSatisfactory"></div>
        </div>
      </div>
    </div>
    <!--/ Satisfactory Survey Chart -->
</div>
@endsection
