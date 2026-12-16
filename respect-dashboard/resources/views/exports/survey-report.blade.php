@php
    // The title spans the widest question (at least five columns, as before).
    $width = max([5, ...$questions->map(fn ($question) => collect(range(1, \App\Http\Controllers\Content\SurveyQuestionController::MAX_OPTIONS))
        ->filter(fn ($number) => filled($question->{'option'.$number}))->count())->all()]);
@endphp
<table style="border-collapse: collapse; width: 100%;">
    <thead>
        <tr>
            <th colspan="{{ $width }}" style="font-size: 18px; font-weight: bold; text-align: center; vertical-align: middle; height: 40px;">{{ $survey->title }}</th>
        </tr>
        <tr>
            <td colspan="{{ $width }}" style="height: 20px;"></td>
        </tr>
    </thead>
    <tbody>
        @foreach($questions as $question)
            @php
                // Answers store the option number (1-10); empty options are skipped
                // without renumbering the others.
                $options = [];
                $counts = [];
                foreach (range(1, \App\Http\Controllers\Content\SurveyQuestionController::MAX_OPTIONS) as $number) {
                    if (filled($question->{'option'.$number})) {
                        $options[$number] = $question->{'option'.$number};
                        $counts[$number] = 0;
                    }
                }

                foreach ($responses as $response) {
                    if ($response->question_id == $question->id && isset($counts[(int) $response->answer])) {
                        $counts[(int) $response->answer]++;
                    }
                }
            @endphp
            <tr>
                <td colspan="{{ max(count($options), 1) }}" style="font-weight: bold; border: 1px solid #000; padding: 8px; white-space: normal; word-wrap: break-word;">{{ $question->questions }}</td>
            </tr>
            <tr>
                @foreach($options as $option)
                    <th style="background-color: #f2f2f2; font-weight: bold; border: 1px solid #000; padding: 8px;">{{ $option }}</th>
                @endforeach
            </tr>
            <tr>
                @foreach($counts as $count)
                    <td style="border: 1px solid #000; padding: 8px; text-align: center;">{{ $count }}</td>
                @endforeach
            </tr>
            <tr>
                <td colspan="{{ max(count($options), 1) }}" style="height: 20px;"></td>
            </tr>
        @endforeach
    </tbody>
</table> 