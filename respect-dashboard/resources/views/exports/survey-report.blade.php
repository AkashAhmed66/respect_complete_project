<table style="border-collapse: collapse; width: 100%;">
    <thead>
        <tr>
            <th colspan="5" style="font-size: 18px; font-weight: bold; text-align: center; vertical-align: middle; height: 40px;">{{ $survey->title }}</th>
        </tr>
        <tr>
            <td colspan="5" style="height: 20px;"></td>
        </tr>
    </thead>
    <tbody>
        @foreach($questions as $question)
            @php
                $options = [];
                if ($question->option1) $options[] = $question->option1;
                if ($question->option2) $options[] = $question->option2;
                if ($question->option3) $options[] = $question->option3;
                if ($question->option4) $options[] = $question->option4;
                if ($question->option5) $options[] = $question->option5;

                $counts = array_fill(0, count($options), 0);

                foreach($responses as $response) {
                    if ($response->question_id == $question->id) {
                        $optionIndex = $response->answer - 1;
                        if (isset($counts[$optionIndex])) {
                            $counts[$optionIndex]++;
                        }
                    }
                }
            @endphp
            <tr>
                <td colspan="{{ count($options) }}" style="font-weight: bold; border: 1px solid #000; padding: 8px; white-space: normal; word-wrap: break-word;">{{ $question->questions }}</td>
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
                <td colspan="{{ count($options) }}" style="height: 20px;"></td>
            </tr>
        @endforeach
    </tbody>
</table> 