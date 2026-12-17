<?php

namespace App\Http\Controllers\Content;

use App\Models\NotificationQueue;
use App\Models\Training;
use Illuminate\Database\Eloquent\Model;

class TrainingController extends ContentController
{
    protected function model(): string
    {
        return Training::class;
    }

    protected function view(): string
    {
        return 'content.training.training-management';
    }

    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:1000'],
            'description' => ['required', 'string', 'max:4000'],
            'author' => ['nullable', 'string', 'max:200'],
            'departments' => ['nullable', 'string', 'max:1000'],
            'link' => ['nullable', 'string', 'max:2000'],
        ];
    }

    protected function fill(Model $item, array $input): void
    {
        $item->title = $input['title'];
        $item->description = $input['description'];
        $item->author = $input['author'] ?? null;
        $item->departments = $input['departments'] ?? null;
        $item->link = $input['link'] ?? null;
    }

    protected function row(Model $item): array
    {
        return $item->only(['id', 'title', 'description', 'link', 'departments', 'date', 'author']);
    }

    protected function exportHeading(): string
    {
        return 'Trainings';
    }

    protected function exportFileName(): string
    {
        return 'trainings';
    }

    protected function exportColumns(): array
    {
        return [
            'Title' => fn (Model $item) => $item->title,
            'Description' => fn (Model $item) => $item->description,
            'Author' => fn (Model $item) => $item->author,
            'Video link' => fn (Model $item) => $item->link,
            'Departments' => fn (Model $item) => $this->departmentList($item),
            'Published' => fn (Model $item) => $this->published($item),
        ];
    }

    protected function searchable(): array
    {
        return ['id', 'title', 'description', 'date', 'author', 'departments', 'link'];
    }

    protected function defaultImage(): ?string
    {
        return 'training.jpg';
    }

    protected function badgeCounter(): string
    {
        return 'training_count';
    }

    protected function pushScreen(): ?string
    {
        return 'ViewTrainingScreen';
    }

    protected function pageData(): array
    {
        $latest = $this->latestInFactory();

        return [
            'total_training' => $this->countInFactory(),
            'training_seen' => $latest ? NotificationQueue::seenCount('training', $latest->id) : 0,
        ];
    }
}
