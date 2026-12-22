<?php

namespace App\Services\Content;

use App\Http\Resources\HappinessDetailResource;
use App\Http\Resources\HappinessSummaryResource;
use App\Http\Resources\NoticeResource;
use App\Http\Resources\SurveyDetailResource;
use App\Http\Resources\SurveySummaryResource;
use App\Http\Resources\TipResource;
use App\Http\Resources\TrainingResource;
use App\Models\Happiness;
use App\Models\HappinessResponse;
use App\Models\HappyQuestion;
use App\Models\Notice;
use App\Models\Survey;
use App\Models\SurveyResponse;
use App\Models\Tip;
use App\Models\Training;
use Illuminate\Database\Eloquent\Builder;

/** Everything that differs between the five kinds of content, so one feed service can serve them all. */
enum ContentType: string
{
    case Notice = 'notice';
    case Tip = 'tips';
    case Training = 'training';
    case Survey = 'survey';
    case Happiness = 'happy';

    /** @return class-string<\Illuminate\Database\Eloquent\Model> */
    public function model(): string
    {
        return match ($this) {
            self::Notice => Notice::class,
            self::Tip => Tip::class,
            self::Training => Training::class,
            self::Survey => Survey::class,
            self::Happiness => Happiness::class,
        };
    }

    /** @return class-string<\Illuminate\Http\Resources\Json\JsonResource> */
    public function listResource(): string
    {
        return match ($this) {
            self::Notice => NoticeResource::class,
            self::Tip => TipResource::class,
            self::Training => TrainingResource::class,
            self::Survey => SurveySummaryResource::class,
            self::Happiness => HappinessSummaryResource::class,
        };
    }

    /** @return class-string<\Illuminate\Http\Resources\Json\JsonResource> */
    public function detailResource(): string
    {
        return match ($this) {
            self::Survey => SurveyDetailResource::class,
            self::Happiness => HappinessDetailResource::class,
            default => $this->listResource(),
        };
    }

    /** Only the columns the resources read (lists must not drag unused text columns around). */
    public function columns(): array
    {
        $common = ['id', 'title', 'date', 'imageUrl', 'factory_id', 'departments', 'by_platform'];

        return match ($this) {
            self::Notice => [...$common, 'description', 'description_html', 'author'],
            self::Tip => [...$common, 'description', 'description_html', 'author', 'categoryId', 'link'],
            self::Training => [...$common, 'description', 'description_html', 'author', 'link'],
            self::Survey => [...$common, 'author', 'endDate'],
            self::Happiness => [...$common, 'endDate'],
        };
    }

    /** Apply the eager loads and counts shared by lists and detail views. */
    public function withRelations(Builder $query): Builder
    {
        return match ($this) {
            self::Tip => $query->with('category:id,category'),
            self::Survey, self::Happiness => $query->withCount('questions'),
            default => $query,
        };
    }

    /** Detail views of surveys carry their questions (never the quiz answer column). */
    public function withDetailRelations(Builder $query): Builder
    {
        return match ($this) {
            self::Survey => $query->with('questions:id,questions,option1,option2,option3,option4,surveyId'),
            self::Happiness => $query->with('questions:id,questions,'.implode(',', HappyQuestion::optionColumns()).',happy_id'),
            default => $query,
        };
    }

    public function hasEndDate(): bool
    {
        return $this === self::Survey || $this === self::Happiness;
    }

    /** The per-user flag exposed on this kind of item. */
    public function flag(): string
    {
        return $this->hasEndDate() ? 'answered' : 'seen';
    }

    /** @return class-string<\Illuminate\Database\Eloquent\Model>|null */
    public function responseModel(): ?string
    {
        return match ($this) {
            self::Survey => SurveyResponse::class,
            self::Happiness => HappinessResponse::class,
            default => null,
        };
    }
}
