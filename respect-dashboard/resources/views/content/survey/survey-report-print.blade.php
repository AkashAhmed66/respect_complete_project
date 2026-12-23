@php
  use App\Services\Analytics\SurveyReport;
  $s = $report['survey'];
  $t = $report['totals'];
  $fmt = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->format('j M Y, H:i') : null;
  $day = fn ($value) => \Illuminate\Support\Carbon::parse($value)->format('j M');
  $peak = max(1, ...array_map(fn ($d) => $d['respondents'], $report['timeline'] ?: [['respondents' => 0]]));
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Survey report - {{ $s['title'] }}</title>
  <style>
    @page { size: A4; margin: 14mm 14mm 16mm; }
    * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    body {
      margin: 0; background: #eef1f6; color: #2b3040;
      font: 13px/1.5 "Segoe UI", "Noto Sans", "Noto Sans Bengali", "Nirmala UI", Roboto, Arial, sans-serif;
    }
    .sheet { max-width: 210mm; margin: 24px auto; background: #fff; padding: 16mm 14mm; box-shadow: 0 2px 18px rgba(30, 40, 70, .12); }
    .toolbar { max-width: 210mm; margin: 20px auto 0; display: flex; justify-content: space-between; align-items: center; gap: 12px; }
    .toolbar p { margin: 0; color: #5d6478; }
    .toolbar button { border: 0; border-radius: 6px; background: #1a5fd0; color: #fff; font: inherit; font-weight: 600; padding: 9px 18px; cursor: pointer; }
    .toolbar button:focus-visible { outline: 3px solid #9cc0ff; outline-offset: 2px; }

    header { display: flex; justify-content: space-between; gap: 16px; border-bottom: 3px solid #1a5fd0; padding-bottom: 12px; margin-bottom: 16px; }
    .kicker { color: #1a5fd0; font-weight: 700; font-size: 12px; margin: 0 0 4px; }
    h1 { font-size: 22px; line-height: 1.25; margin: 0 0 6px; color: #1c2133; }
    h2 { font-size: 15px; margin: 22px 0 8px; color: #1c2133; }
    .meta { margin: 0; padding: 0; list-style: none; color: #5d6478; font-size: 12px; }
    .meta strong { color: #2b3040; font-weight: 600; }
    .status { align-self: flex-start; white-space: nowrap; border-radius: 999px; padding: 3px 12px; font-size: 12px; font-weight: 700; background: #e4edfc; color: #1a5fd0; }
    .status.closed { background: #eceef2; color: #5d6478; }
    .status.draft { background: #fff3d6; color: #9a6a00; }

    .kpis { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; }
    .kpi { border: 1px solid #dfe4ee; border-radius: 8px; padding: 10px 12px; }
    .kpi b { display: block; font-size: 22px; line-height: 1.2; color: #1c2133; }
    .kpi span { color: #5d6478; font-size: 12px; }
    .meter { height: 6px; border-radius: 3px; background: #e9edf4; overflow: hidden; margin-top: 6px; }
    .meter i { display: block; height: 100%; background: #1a5fd0; }

    table { width: 100%; border-collapse: collapse; font-size: 12px; }
    th { text-align: left; background: #1a5fd0; color: #fff; font-weight: 600; padding: 6px 8px; }
    td { padding: 5px 8px; border-bottom: 1px solid #e6e9f0; vertical-align: middle; }
    .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    tr { break-inside: avoid; }

    .timeline { display: flex; align-items: flex-end; gap: 2px; height: 90px; border-bottom: 1px solid #cfd5e1; padding-top: 4px; }
    .timeline i { flex: 1; background: #1a5fd0; border-radius: 2px 2px 0 0; min-height: 1px; }
    .timeline-axis { display: flex; justify-content: space-between; color: #5d6478; font-size: 11px; margin-top: 3px; }

    .question { border: 1px solid #dfe4ee; border-radius: 8px; padding: 12px 14px; margin-bottom: 10px; break-inside: avoid; }
    .question h3 { font-size: 13.5px; margin: 0 0 2px; color: #1c2133; }
    .question h3 span { color: #1a5fd0; margin-right: 6px; }
    .question .sub { color: #5d6478; font-size: 11.5px; margin: 0 0 8px; }
    .stack { display: flex; height: 10px; border-radius: 5px; overflow: hidden; background: #e9edf4; margin-bottom: 8px; }
    .stack i { display: block; height: 100%; }
    .option { display: grid; grid-template-columns: 10px minmax(0, 1fr) 46px 48px 32%; align-items: center; gap: 8px; padding: 2px 0; }
    .dot { width: 10px; height: 10px; border-radius: 50%; }
    .bar { height: 7px; border-radius: 4px; background: #e9edf4; overflow: hidden; }
    .bar i { display: block; height: 100%; }
    .lead { font-weight: 600; }
    .empty { color: #5d6478; font-style: italic; margin: 4px 0 0; }

    footer { margin-top: 18px; padding-top: 8px; border-top: 1px solid #dfe4ee; color: #5d6478; font-size: 11px; display: flex; justify-content: space-between; gap: 12px; }

    @media print {
      body { background: #fff; }
      .toolbar { display: none; }
      .sheet { margin: 0; padding: 0; box-shadow: none; max-width: none; }
    }
    @media (max-width: 720px) {
      .sheet { padding: 20px 16px; margin: 12px; }
      .toolbar { margin: 12px; }
      .kpis { grid-template-columns: repeat(2, 1fr); }
      .option { grid-template-columns: 10px minmax(0, 1fr) 40px 46px; }
      .option .bar { display: none; }
    }
  </style>
</head>
<body>
  <div class="toolbar">
    <p>Choose <strong>Save as PDF</strong> as the printer to download this report.</p>
    <button type="button" onclick="window.print()">Print or save as PDF</button>
  </div>

  <main class="sheet">
    <header>
      <div>
        <p class="kicker">Satisfaction survey report</p>
        <h1>{{ $s['title'] }}</h1>
        <ul class="meta">
          <li>Sent to <strong>{{ $s['audience'] }}</strong></li>
          <li>Published <strong>{{ $fmt($s['published_at']) ?? '—' }}</strong>, closes <strong>{{ $fmt($s['ends_at']) ?? 'no end date' }}</strong></li>
          @if ($s['category'])<li>Category <strong>{{ $s['category'] }}</strong></li>@endif
        </ul>
      </div>
      <span class="status {{ $s['status']['key'] }}">{{ $s['status']['label'] }}</span>
    </header>

    <section class="kpis" aria-label="Summary">
      <div class="kpi"><b>{{ number_format($t['invited']) }}</b><span>Workers it was sent to</span></div>
      <div class="kpi"><b>{{ number_format($t['respondents']) }}</b><span>Answered, {{ number_format($t['not_responded']) }} have not</span></div>
      <div class="kpi">
        <b>{{ $t['response_rate'] === null ? '—' : $t['response_rate'] . '%' }}</b><span>Response rate</span>
        <div class="meter"><i style="width: {{ $t['response_rate'] ?? 0 }}%"></i></div>
      </div>
      <div class="kpi"><b>{{ number_format($t['questions']) }}</b><span>Questions, {{ number_format($t['answers']) }} answers</span></div>
    </section>

    @if (count($report['timeline']))
      <h2>Answers over time</h2>
      <div class="timeline" role="img" aria-label="New respondents per day">
        @foreach ($report['timeline'] as $point)
          <i style="height: {{ round($point['respondents'] / $peak * 100, 1) }}%" title="{{ $point['date'] }}: {{ $point['respondents'] }}"></i>
        @endforeach
      </div>
      <div class="timeline-axis">
        <span>{{ $day($report['timeline'][0]['date']) }}</span>
        <span>Busiest day: {{ $peak }} new {{ $peak === 1 ? 'respondent' : 'respondents' }}</span>
        <span>{{ $day($report['timeline'][count($report['timeline']) - 1]['date']) }}</span>
      </div>
    @endif

    @if (count($report['departments']))
      <h2>Participation by department</h2>
      <table>
        <thead><tr><th>Department</th><th class="num">Sent to</th><th class="num">Answered</th><th class="num">Rate</th></tr></thead>
        <tbody>
          @foreach ($report['departments'] as $row)
            <tr>
              <td>{{ $row['name'] }}</td>
              <td class="num">{{ number_format($row['invited']) }}</td>
              <td class="num">{{ number_format($row['responded']) }}</td>
              <td class="num">{{ $row['rate'] === null ? '—' : $row['rate'] . '%' }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    @endif

    <h2>Results by question</h2>
    @forelse ($report['questions'] as $question)
      <article class="question">
        <h3><span>Q{{ $question['number'] }}</span>{{ $question['text'] }}</h3>
        <p class="sub">{{ number_format($question['answered']) }} {{ $question['answered'] === 1 ? 'person' : 'people' }} answered{{ $question['leading'] ? ', most chose “' . $question['leading']['label'] . '” (' . $question['leading']['percent'] . '%)' : '' }}</p>
        @if ($question['answers'] > 0)
          <div class="stack">
            @foreach ($question['options'] as $option)
              @if ($option['percent'] > 0)<i style="width: {{ $option['percent'] }}%; background: {{ SurveyReport::color($option['number']) }}"></i>@endif
            @endforeach
          </div>
        @endif
        @foreach ($question['options'] as $option)
          @php $isLead = $question['leading'] && $question['leading']['label'] === $option['label']; @endphp
          <div class="option{{ $isLead ? ' lead' : '' }}">
            <span class="dot" style="background: {{ SurveyReport::color($option['number']) }}"></span>
            <span>{{ $option['label'] }}</span>
            <span class="num">{{ number_format($option['count']) }}</span>
            <span class="num">{{ $option['percent'] }}%</span>
            <span class="bar"><i style="width: {{ $option['percent'] }}%; background: {{ SurveyReport::color($option['number']) }}"></i></span>
          </div>
        @endforeach
        @if ($question['answers'] === 0)<p class="empty">No answers to this question yet.</p>@endif
      </article>
    @empty
      <p class="empty">This survey has no questions.</p>
    @endforelse

    <footer>
      <span>Answers are anonymous: only totals are shown.</span>
      <span>Generated {{ $fmt($report['generated_at']) }}</span>
    </footer>
  </main>

  <script>
    // Opened from "Download report": bring up the print dialog straight away, where "Save as PDF" downloads it.
    window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 300); });
  </script>
</body>
</html>
