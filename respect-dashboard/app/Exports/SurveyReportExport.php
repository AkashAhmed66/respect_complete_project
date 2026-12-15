<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithTitle;

class SurveyReportExport implements FromView, ShouldAutoSize, WithTitle
{
    protected $survey;

    protected $questions;

    protected $responses;

    public function __construct($survey, $questions, $responses)
    {
        $this->survey = $survey;
        $this->questions = $questions;
        $this->responses = $responses;
    }

    public function view(): View
    {
        return view('exports.survey-report', [
            'survey' => $this->survey,
            'questions' => $this->questions,
            'responses' => $this->responses,
        ]);
    }

    public function title(): string
    {
        return $this->survey->title;
    }
}
