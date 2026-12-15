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
<script>
  // Pass Laravel variables to JavaScript
</script>
@vite(['resources/assets/js/dashboards-analytics.js'])
@endsection

@section('content')
<div class="row g-6 pb-6">
  <!-- Gamification Card -->
    <div class="col-md-12 col-xxl-8">
      <div class="card">
        <div class="d-flex align-items-end row">
          <div class="col-md-6 order-2 order-md-1">
            <div class="card-body">
              <h4 class="card-title mb-4">Congratulations <span class="fw-bold">{{auth()->user()->name}}</span></h4>
              <p class="mb-0">Welcome to RESPECT</p>
              <p>You are an Admin of {{auth()->user()->factory_name}}</p>
              {{-- <a href="javascript:;" class="btn btn-primary">View Profile</a> --}}
            </div>
          </div>
          <div class="col-md-6 text-center text-md-end order-1 order-md-2">
            <div class="card-body pb-0 px-0 pt-2">
              <img src="{{asset('assets/img/illustrations/illustration-john-'.$configData['style'].'.png')}}" height="186" class="scaleX-n1-rtl" alt="View Profile" data-app-light-img="illustrations/illustration-john-light.png" data-app-dark-img="illustrations/illustration-john-dark.png">
            </div>
          </div>
        </div>
      </div>
    </div>
    <!--/ Gamification Card -->

    <!-- Statistics Total Order -->
    @if (auth()->user()->roleId == 1)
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
            <div class="badge bg-label-secondary rounded-pill">{{auth()->user()->factory_name}}</div>
          </div>
        </div>
      </div>
    </div>
  @endif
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
{{-- <div class="row g-6 pb-6">
</div> --}}
{{-- <div class="row g-6">
  @if($happy_questions)@foreach($happy_questions as $question)
  <!-- visits By Day Chart-->
  <div class="col-12 col-xxl-4 col-md-6">
    <div class="card h-100">
      <div class="card-header">
        <div class="d-flex justify-content-between">
          <h5 class="mb-1">{{$question->questions}}</h5>
        </div>
      </div>
      <div class="card-body pt-xl-5">
        <div id={{"visitsByDayChart".$question->id}}></div>
      </div>
    </div>
  </div>
  <!--/ visits By Day Chart-->
  @endforeach @endif
</div> --}}
@endsection
