@extends('layouts/layoutMaster')

@section('title', 'Survey Report')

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
@vite(['resources/js/survey-report.js'])
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-6">
    <h4 class="mb-0">Survey Report for: <span class="text-primary">{{ $survey->title }}</span></h4>
    <a href="{{ route('survey.export', ['id' => $survey->id]) }}" data-bg-task class="btn btn-primary">
        <i class="ri-download-2-line me-2"></i>Export Report
    </a>
</div>

<div class="row g-6" id="charts-container" data-survey-id="{{ $survey->id }}">
  <!-- Charts will be dynamically inserted here by survey-report.js -->
</div>
@endsection 