@php
  use App\Services\Analytics\SurveyReport;
  $s = $report['survey'];
  $t = $report['totals'];
  $statusClass = ['open' => 'success', 'closed' => 'secondary', 'draft' => 'warning', 'scheduled' => 'info'][$s['status']['key']] ?? 'secondary';
  $fmt = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->format('j M Y, H:i') : null;
@endphp

@extends('layouts/layoutMaster')

@section('title', 'Survey report · ' . $s['title'])

@section('vendor-style')
@vite(['resources/assets/vendor/libs/apex-charts/apex-charts.scss'])
@endsection

@section('vendor-script')
@vite(['resources/assets/vendor/libs/apex-charts/apexcharts.js'])
@endsection

@section('page-script')
@vite(['resources/js/survey-report.js'])
@endsection

@section('content')
<style>
  .sr-kpi .avatar-initial { font-size: 1.35rem; }
  .sr-stack { display: flex; height: 12px; border-radius: 6px; overflow: hidden; background: var(--bs-gray-200, #eceef1); }
  .sr-stack > span { display: block; height: 100%; }
  .sr-dot { width: 10px; height: 10px; border-radius: 50%; display: inline-block; flex: none; }
  .sr-option + .sr-option { margin-top: .75rem; }
  .sr-option .progress { height: 8px; }
  .sr-departments { max-height: 340px; overflow-y: auto; }
  .sr-question-text { line-height: 1.4; }
</style>

{{-- Title, status, who it went to, and the downloads --}}
<div class="card mb-6">
  <div class="card-body d-flex flex-wrap justify-content-between align-items-start gap-4">
    <div class="flex-grow-1" style="min-width: 260px;">
      <div class="d-flex align-items-center gap-2 mb-2">
        <a href="{{ route('happiness-management') }}" class="text-muted small"><i class="ri-arrow-left-line"></i> Satisfaction surveys</a>
      </div>
      <h4 class="mb-2">{{ $s['title'] }}</h4>
      <div class="d-flex flex-wrap gap-2 mb-3">
        <span class="badge rounded-pill bg-label-{{ $statusClass }}">{{ $s['status']['label'] }}</span>
        @if ($s['category'])
          <span class="badge rounded-pill bg-label-primary">{{ $s['category'] }}</span>
        @endif
        @if ($s['from_super_admin'])
          <span class="badge rounded-pill bg-label-info"><i class="ri-shield-star-line me-1"></i>Super Admin</span>
        @endif
      </div>
      <ul class="list-unstyled d-flex flex-wrap gap-x-5 gap-4 mb-0 text-body small">
        <li><i class="ri-calendar-line me-1 text-muted"></i>Published <strong>{{ $fmt($s['published_at']) ?? '—' }}</strong></li>
        <li><i class="ri-timer-line me-1 text-muted"></i>Closes <strong>{{ $fmt($s['ends_at']) ?? 'no end date' }}</strong></li>
        <li><i class="ri-team-line me-1 text-muted"></i>Sent to <strong>{{ $s['audience'] }}</strong></li>
      </ul>
    </div>
    <div class="d-flex gap-2">
      <div class="btn-group">
        <button type="button" class="btn btn-primary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
          <i class="ri-download-2-line me-2"></i>Download report
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
          <li>
            <a class="dropdown-item d-flex align-items-start gap-2" href="{{ route('survey.export', ['id' => $s['id']]) }}" data-bg-task>
              <i class="ri-file-excel-2-line text-success fs-5"></i>
              <span><span class="d-block">Excel workbook (.xlsx)</span><small class="text-muted">Summary, every question, departments, daily answers</small></span>
            </a>
          </li>
          <li>
            <a class="dropdown-item d-flex align-items-start gap-2" href="{{ route('survey-report.print', ['id' => $s['id']]) }}" target="_blank" rel="noopener">
              <i class="ri-file-pdf-2-line text-danger fs-5"></i>
              <span><span class="d-block">PDF (print or save)</span><small class="text-muted">A clean A4 report with the charts</small></span>
            </a>
          </li>
        </ul>
      </div>
    </div>
  </div>
</div>

{{-- The headline numbers --}}
<div class="row g-6 mb-6 sr-kpi">
  @php
    $kpis = [
      ['icon' => 'ri-team-line', 'color' => 'primary', 'value' => number_format($t['invited']), 'label' => 'Workers it was sent to', 'note' => 'Everyone in the chosen factories and departments'],
      ['icon' => 'ri-user-follow-line', 'color' => 'success', 'value' => number_format($t['respondents']), 'label' => 'Workers who answered', 'note' => number_format($t['not_responded']) . ' have not answered yet'],
      ['icon' => 'ri-percent-line', 'color' => 'info', 'value' => $t['response_rate'] === null ? '—' : $t['response_rate'] . '%', 'label' => 'Response rate', 'note' => null],
      ['icon' => 'ri-question-answer-line', 'color' => 'warning', 'value' => number_format($t['questions']), 'label' => 'Questions', 'note' => number_format($t['answers']) . ' answers recorded'],
    ];
  @endphp
  @foreach ($kpis as $index => $kpi)
    <div class="col-sm-6 col-xl-3">
      <div class="card h-100">
        <div class="card-body">
          <div class="d-flex align-items-center gap-3 mb-3">
            <div class="avatar"><span class="avatar-initial rounded bg-label-{{ $kpi['color'] }}"><i class="{{ $kpi['icon'] }}"></i></span></div>
            <h4 class="mb-0">{{ $kpi['value'] }}</h4>
          </div>
          <p class="mb-1 fw-medium text-heading">{{ $kpi['label'] }}</p>
          @if ($index === 2)
            <div class="progress mt-2" style="height: 8px;" role="progressbar" aria-label="Response rate" aria-valuenow="{{ $t['response_rate'] ?? 0 }}" aria-valuemin="0" aria-valuemax="100">
              <div class="progress-bar bg-info" style="width: {{ $t['response_rate'] ?? 0 }}%"></div>
            </div>
          @elseif ($kpi['note'])
            <small class="text-muted">{{ $kpi['note'] }}</small>
          @endif
        </div>
      </div>
    </div>
  @endforeach
</div>

{{-- When people answered, and who answered by department --}}
<div class="row g-6 mb-6">
  <div class="col-lg-7">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <div>
          <h5 class="card-title mb-1">Answers over time</h5>
          <small class="text-muted">
            @if ($t['first_response'])
              First answer {{ $fmt($t['first_response']) }} · last {{ $fmt($t['last_response']) }}
            @else
              No answers yet
            @endif
          </small>
        </div>
      </div>
      <div class="card-body">
        @if (count($report['timeline']))
          <div id="sr-timeline" data-timeline='@json($report['timeline'])'></div>
        @else
          <div class="text-center text-muted py-10"><i class="ri-line-chart-line ri-36px d-block mb-2"></i>The chart appears when workers start answering.</div>
        @endif
      </div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card h-100">
      <div class="card-header">
        <h5 class="card-title mb-1">Participation by department</h5>
        <small class="text-muted">Who answered, out of everyone it was sent to</small>
      </div>
      <div class="card-body pt-0">
        @if (count($report['departments']))
          <div class="table-responsive sr-departments">
            <table class="table table-sm align-middle mb-0">
              <thead>
                <tr><th>Department</th><th class="text-end">Answered</th><th style="width: 38%;">Rate</th></tr>
              </thead>
              <tbody>
                @foreach ($report['departments'] as $row)
                  <tr>
                    <td class="text-heading">{{ $row['name'] }}</td>
                    <td class="text-end text-nowrap">{{ number_format($row['responded']) }} <span class="text-muted">/ {{ number_format($row['invited']) }}</span></td>
                    <td>
                      @if ($row['rate'] === null)
                        <small class="text-muted">not in the audience</small>
                      @else
                        <div class="d-flex align-items-center gap-2">
                          <div class="progress flex-grow-1" style="height: 6px;"><div class="progress-bar" style="width: {{ $row['rate'] }}%"></div></div>
                          <small class="text-nowrap" style="min-width: 42px;">{{ $row['rate'] }}%</small>
                        </div>
                      @endif
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @else
          <div class="text-center text-muted py-10"><i class="ri-building-line ri-36px d-block mb-2"></i>Nobody is in the audience yet.</div>
        @endif
      </div>
    </div>
  </div>
</div>

{{-- Every question --}}
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
  <div>
    <h5 class="mb-1">Results by question</h5>
    <small class="text-muted">Percentages are of the answers to each question. Answers are anonymous: only totals are shown.</small>
  </div>
</div>

@if (count($report['questions']))
  <div class="row g-6">
    @foreach ($report['questions'] as $question)
      <div class="col-xl-6">
        <div class="card h-100">
          <div class="card-header">
            <div class="d-flex gap-3">
              <span class="badge bg-label-primary rounded-pill align-self-start">Q{{ $question['number'] }}</span>
              <div class="flex-grow-1">
                <h6 class="mb-1 sr-question-text">{{ $question['text'] }}</h6>
                <small class="text-muted">
                  {{ number_format($question['answered']) }} {{ $question['answered'] === 1 ? 'person' : 'people' }} answered
                  @if ($t['respondents'] > 0) · {{ $question['answered_rate'] }}% of respondents @endif
                </small>
              </div>
            </div>
          </div>
          <div class="card-body">
            @if ($question['answers'] > 0)
              <div class="sr-stack mb-4" role="img" aria-label="Share of each answer">
                @foreach ($question['options'] as $option)
                  @if ($option['percent'] > 0)
                    <span style="width: {{ $option['percent'] }}%; background: {{ SurveyReport::color($option['number']) }};" title="{{ $option['label'] }}: {{ $option['percent'] }}%"></span>
                  @endif
                @endforeach
              </div>
            @endif
            @foreach ($question['options'] as $option)
              <div class="sr-option">
                <div class="d-flex align-items-center gap-2 mb-1">
                  <span class="sr-dot" style="background: {{ SurveyReport::color($option['number']) }};"></span>
                  <span class="flex-grow-1 text-heading">{{ $option['label'] }}</span>
                  @if ($question['leading'] && $question['leading']['label'] === $option['label'])
                    <span class="badge bg-label-success rounded-pill">Most chosen</span>
                  @endif
                  <span class="text-nowrap fw-medium">{{ number_format($option['count']) }}</span>
                  <span class="text-muted text-nowrap text-end" style="min-width: 52px;">{{ $option['percent'] }}%</span>
                </div>
                <div class="progress">
                  <div class="progress-bar" style="width: {{ $option['percent'] }}%; background: {{ SurveyReport::color($option['number']) }};"></div>
                </div>
              </div>
            @endforeach
            @if ($question['answers'] === 0)
              <p class="text-muted small mt-3 mb-0">No answers to this question yet.</p>
            @endif
          </div>
        </div>
      </div>
    @endforeach
  </div>
@else
  <div class="card"><div class="card-body text-center text-muted py-10">
    <i class="ri-questionnaire-line ri-36px d-block mb-2"></i>This survey has no questions yet.
  </div></div>
@endif

<p class="text-muted small mt-6 mb-0">Report generated {{ $fmt($report['generated_at']) }}.</p>
@endsection
