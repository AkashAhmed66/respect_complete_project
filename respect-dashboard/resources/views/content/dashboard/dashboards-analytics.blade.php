@php
  use Illuminate\Support\Str;

  $configData = Helper::appClasses();
  $context = app(\App\Support\Tenancy\FactoryContext::class);
  $platform = $stats['platform'];
  $scopeName = $currentFactory?->name ?? 'All factories';
  $workers = (int) $stats['user_count'];
  $pct = fn ($part, $whole) => $whole > 0 ? min(100, (int) round($part / $whole * 100)) : 0;
  $hour = now()->setTimezone($context->timezone())->hour;
  $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
  $firstName = Str::before(trim(auth()->user()->name), ' ');
  $resolvedRate = $pct($stats['resolved_ticket'], $stats['ticket_count']);
  $contentTotal = array_sum($stats['content']);
  $peopleHint = $stats['male'].' men · '.$stats['female'].' women'.($stats['other'] > 0 ? ' · '.$stats['other'].' not specified' : '');
@endphp
@extends('layouts/layoutMaster')

@section('title', 'Dashboard - Analytics')

@section('vendor-style')
@vite([
  'resources/assets/vendor/libs/apex-charts/apex-charts.scss'
])
@endsection

@section('vendor-script')
@vite([
  'resources/assets/vendor/libs/apex-charts/apexcharts.js'
])
@endsection

@section('page-script')
<script>
  window.dashboardData = @json($stats, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
  window.dashboardOptions = @json(['showGrievances' => $showGrievances], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
</script>
@vite(['resources/assets/js/dashboard-overview.js'])
@endsection

@section('content')
<div class="row g-6 pb-6">

  <!-- Welcome -->
  <div class="col-12">
    <div class="card">
      <div class="card-body">
        <div>
          <span class="badge bg-label-primary mb-3"><i class="ri-building-2-line me-1" aria-hidden="true"></i>{{ $scopeName }}@if($currentFactory?->location) · {{ $currentFactory->location }}@endif</span>
          <h4 class="mb-1">{{ $greeting }}, {{ $firstName }}</h4>
          <p class="mb-0 text-body-secondary">
            Here is how {{ $platform ? 'the platform' : $scopeName }} is doing, {{ now()->setTimezone($context->timezone())->format('l, j F') }}.
          </p>
        </div>
      </div>
    </div>
  </div>

  <!-- Headline figures -->
  <div class="col-12">
    <div class="row g-6">
      @if ($platform)
        <div class="col-sm-6 col-xl">
          @include('content.dashboard._kpi', ['icon' => 'ri-building-2-line', 'tone' => 'primary', 'label' => 'Factories', 'value' => number_format($stats['factory_count']), 'hint' => 'On the platform', 'href' => route('factory-management')])
        </div>
        <div class="col-sm-6 col-xl">
          @include('content.dashboard._kpi', ['icon' => 'ri-group-line', 'tone' => 'info', 'label' => 'Workers', 'value' => number_format($workers), 'hint' => $peopleHint])
        </div>
        @if ($showGrievances)
          <div class="col-sm-6 col-xl">
            @include('content.dashboard._kpi', ['icon' => 'ri-ticket-line', 'tone' => 'warning', 'label' => 'Open grievances', 'value' => number_format($stats['open_ticket']), 'hint' => $stats['ticket_count'].' raised in total', 'href' => route('ticket-management')])
          </div>
          <div class="col-sm-6 col-xl">
            @include('content.dashboard._kpi', ['icon' => 'ri-checkbox-circle-line', 'tone' => 'success', 'label' => 'Resolution rate', 'value' => $resolvedRate.'%', 'hint' => $stats['resolved_ticket'].' of '.$stats['ticket_count'].' resolved', 'progress' => $resolvedRate])
          </div>
        @endif
        <div class="col-sm-6 col-xl">
          @include('content.dashboard._kpi', ['icon' => 'ri-article-line', 'tone' => 'secondary', 'label' => 'Content published', 'value' => number_format($contentTotal), 'hint' => 'Notices, tips, training, quizzes, surveys'])
        </div>
      @else
        <div class="col-sm-6 col-xl">
          @include('content.dashboard._kpi', ['icon' => 'ri-group-line', 'tone' => 'primary', 'label' => 'Workers', 'value' => number_format($workers), 'hint' => $peopleHint])
        </div>
        <div class="col-sm-6 col-xl">
          @include('content.dashboard._kpi', [
            'icon' => 'ri-megaphone-line', 'tone' => 'info', 'label' => 'Notice reach', 'value' => $pct($stats['notice_seen'], $workers).'%',
            'hint' => $stats['latest']['notice'] ? $stats['notice_seen'].' of '.$workers.' read “'.Str::limit($stats['latest']['notice'], 28).'”' : 'No notice published yet',
            'progress' => $pct($stats['notice_seen'], $workers),
          ])
        </div>
        <div class="col-sm-6 col-xl">
          @include('content.dashboard._kpi', [
            'icon' => 'ri-medal-line', 'tone' => 'warning', 'label' => 'Quiz participation', 'value' => $pct($stats['survey_seen'], $workers).'%',
            'hint' => $stats['latest']['quiz'] ? $stats['survey_seen'].' of '.$workers.' took “'.Str::limit($stats['latest']['quiz'], 26).'”' : 'No quiz published yet',
            'progress' => $pct($stats['survey_seen'], $workers),
          ])
        </div>
        <div class="col-sm-6 col-xl">
          @include('content.dashboard._kpi', [
            'icon' => 'ri-emotion-happy-line', 'tone' => 'success', 'label' => 'Survey participation', 'value' => $pct($stats['happy_seen'], $workers).'%',
            'hint' => $stats['latest']['survey'] ? $stats['happy_seen'].' of '.$workers.' answered “'.Str::limit($stats['latest']['survey'], 22).'”' : 'No survey published yet',
            'progress' => $pct($stats['happy_seen'], $workers),
          ])
        </div>
        @if ($showGrievances)
          <div class="col-sm-6 col-xl">
            @include('content.dashboard._kpi', ['icon' => 'ri-ticket-line', 'tone' => 'danger', 'label' => 'Open grievances', 'value' => number_format($stats['open_ticket']), 'hint' => $stats['resolved_ticket'].' of '.$stats['ticket_count'].' resolved ('.$resolvedRate.'%)', 'progress' => $resolvedRate, 'href' => route('ticket-management')])
          </div>
        @endif
      @endif
    </div>
  </div>

  {{-- One card per kind (notice, tip, quiz, grievances, training, survey), straight after the counters. --}}
  @include('content.dashboard._chart-card', ['title' => 'Notice', 'id' => 'chart-notice', 'href' => route('notice-management'), 'can' => 'notices.view'])
  @include('content.dashboard._chart-card', ['title' => 'Tips', 'id' => 'chart-tips', 'href' => route('tips-management'), 'can' => 'tips.view'])
  @include('content.dashboard._chart-card', ['title' => 'Quiz & learn', 'id' => 'chart-quiz', 'href' => route('survey-management'), 'can' => 'quizzes.view'])
  @if ($showGrievances)
    @include('content.dashboard._chart-card', ['title' => 'Grievances', 'id' => 'chart-grievances', 'href' => route('ticket-management'), 'can' => 'grievances.view'])
  @endif
  @include('content.dashboard._chart-card', ['title' => 'Training', 'id' => 'chart-training', 'href' => route('training-management'), 'can' => 'trainings.view'])
  @include('content.dashboard._chart-card', ['title' => 'Survey', 'id' => 'chart-survey', 'href' => route('happiness-management'), 'can' => 'surveys.view'])

  <!-- Trends and workforce -->
  @if ($showGrievances)
    <div class="col-xl-8">
      <div class="card h-100">
        <div class="card-header">
          <h5 class="mb-1">Grievances over time</h5>
          <p class="mb-0 text-body-secondary small">Raised and resolved each month, last 6 months</p>
        </div>
        <div class="card-body pt-0"><div id="chart-trend" class="rx-chart"></div></div>
      </div>
    </div>
  @endif
  <div class="col-xl-{{ $showGrievances ? 4 : 12 }}">
    <div class="card h-100">
      <div class="card-header">
        <h5 class="mb-1">Workforce</h5>
        <p class="mb-0 text-body-secondary small">Workers by gender</p>
      </div>
      <div class="card-body pt-0"><div id="chart-gender" class="rx-chart"></div></div>
    </div>
  </div>

  @if ($platform)
    <div class="col-12">
      <div class="card h-100">
        <div class="card-header">
          <h5 class="mb-1">Factories at a glance</h5>
          <p class="mb-0 text-body-secondary small">Workers and open grievances, largest factories first</p>
        </div>
        <div class="card-body pt-0"><div id="chart-factories" class="rx-chart"></div></div>
      </div>
    </div>
  @endif

  <!-- Content, topics -->
  <div class="col-xl-{{ $showGrievances ? 6 : 12 }}">
    <div class="card h-100">
      <div class="card-header">
        <h5 class="mb-1">Content published</h5>
        <p class="mb-0 text-body-secondary small">Items workers can see in the app</p>
      </div>
      <div class="card-body pt-0"><div id="chart-content" class="rx-chart"></div></div>
    </div>
  </div>
  @if ($showGrievances)
    <div class="col-xl-6">
      <div class="card h-100">
        <div class="card-header">
          <h5 class="mb-1">What workers raise most</h5>
          <p class="mb-0 text-body-secondary small">Top grievance topics</p>
        </div>
        <div class="card-body pt-0"><div id="chart-topics" class="rx-chart"></div></div>
      </div>
    </div>
  @endif

</div>
@endsection
