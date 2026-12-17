<?php

namespace App\Http\Controllers\Content;

use App\Models\Notice;
use App\Models\NotificationQueue;
use Illuminate\Database\Eloquent\Model;

class NoticeController extends ContentController
{
    protected function model(): string
    {
        return Notice::class;
    }

    protected function view(): string
    {
        return 'content.notice.notice-management';
    }

    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:1000'],
            'description' => ['required', 'string', 'max:4000'],
            'author' => ['required', 'string', 'max:255'],
            'departments' => ['nullable', 'string', 'max:1000'],
        ];
    }

    protected function fill(Model $item, array $input): void
    {
        $item->title = $input['title'];
        $item->description = $input['description'];
        $item->author = $input['author'];
        $item->departments = $input['departments'] ?? null;
    }

    protected function row(Model $item): array
    {
        return $item->only(['id', 'title', 'description', 'date', 'imageUrl', 'author', 'departments']);
    }

    protected function exportHeading(): string
    {
        return 'Notices';
    }

    protected function exportFileName(): string
    {
        return 'notices';
    }

    protected function exportColumns(): array
    {
        return [
            'Title' => fn (Model $item) => $item->title,
            'Description' => fn (Model $item) => $item->description,
            'Author' => fn (Model $item) => $item->author,
            'Departments' => fn (Model $item) => $this->departmentList($item),
            'Published' => fn (Model $item) => $this->published($item),
        ];
    }

    protected function searchable(): array
    {
        return ['id', 'title', 'description', 'date', 'author', 'departments'];
    }

    protected function defaultImage(): ?string
    {
        return 'notice.jpg';
    }

    protected function badgeCounter(): string
    {
        return 'notice_count';
    }

    protected function pushScreen(): ?string
    {
        return 'ViewNoticeScreen';
    }

    protected function pageData(): array
    {
        $latest = $this->latestInFactory();

        return [
            'total_notice' => $this->countInFactory(),
            'notice_seen' => $latest ? NotificationQueue::seenCount('notice', $latest->id) : 0,
        ];
    }
}
