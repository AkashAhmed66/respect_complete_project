<?php

namespace App\Http\Controllers\Content;

use App\Models\NotificationQueue;
use App\Models\Tips;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TipController extends ContentController
{
    protected function model(): string
    {
        return Tips::class;
    }

    protected function view(): string
    {
        return 'content.tips.tips-management';
    }

    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:1000'],
            'description' => ['required', 'string', 'max:4000'],
            'author' => ['required', 'string', 'max:255'],
            'departments' => ['nullable', 'string', 'max:1000'],
            'category' => ['nullable', 'integer', Rule::exists('tipscategories', 'id')],
            'link' => ['nullable', 'string', 'max:1000'],
        ];
    }

    protected function fill(Model $item, array $input): void
    {
        $item->title = $input['title'];
        $item->description = $input['description'];
        $item->author = $input['author'];
        $item->departments = $input['departments'] ?? null;
        $item->categoryId = $input['category'] ?? null;
        $item->link = $input['link'] ?? null;
    }

    protected function row(Model $item): array
    {
        return $item->only(['id', 'title', 'description', 'departments', 'categoryId', 'date', 'imageUrl', 'author', 'link']);
    }

    protected function sortable(): array
    {
        return parent::sortable() + ['categoryId' => 'categoryId'];
    }

    protected function searchable(): array
    {
        return ['id', 'title', 'description', 'date', 'author', 'departments', 'link'];
    }

    protected function defaultImage(): ?string
    {
        return 'tips.jpg';
    }

    protected function badgeCounter(): string
    {
        return 'tips_count';
    }

    protected function pushScreen(): ?string
    {
        return 'ViewTipScreen';
    }

    protected function pageData(): array
    {
        $latest = $this->latestInFactory();

        return [
            'total_tips' => $this->countInFactory(),
            'tips_seen' => $latest ? NotificationQueue::seenCount('tips', $latest->id) : 0,
            // Some legacy names end in a literal "\n".
            'categories' => DB::table('tipscategories')->orderBy('id')->pluck('category', 'id')
                ->map(fn ($name) => trim(str_replace('\\n', '', (string) $name))),
        ];
    }
}
