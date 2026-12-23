<?php

namespace App\Services\Content;

use App\Exceptions\ApiException;
use App\Models\SeenMarker;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\Cursor;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Visible content for one caller. The page itself is identical for every user of a factory+department,
 * so it is cached; the per-user flag (`seen` / `answered`) is overlaid afterwards with a single query.
 */
class ContentFeed
{
    /**
     * @param  array{per_page:int, cursor:?string, include_ended:bool, category_id:?int}  $filters
     * @return array{data: list<array<string, mixed>>, meta: array<string, mixed>}
     */
    public function page(ContentType $type, User $user, array $filters): array
    {
        $user->loadMissing('factory');

        $page = $this->remember(
            $this->cacheKey($type, $user, $filters),
            fn () => $this->buildPage($type, $user, $filters),
        );

        $flagged = $this->flaggedIds($type, $user, array_column($page['data'], 'id'));
        $flag = $type->flag();
        foreach ($page['data'] as &$item) {
            $item[$flag] = isset($flagged[$item['id']]);
        }

        return $page;
    }

    /** @return array<string, mixed> */
    public function detail(ContentType $type, User $user, int $id): array
    {
        $item = $type->withDetailRelations($this->visibleQuery($type, $user))->whereKey($id)->first()
            ?? throw ApiException::notFound();

        $data = (new ($type->detailResource())($item))->resolve();
        $data[$type->flag()] = isset($this->flaggedIds($type, $user, [$item->id])[$item->id]);

        return $data;
    }

    /** Visible to the caller; ended surveys stay reachable by id. */
    public function visibleQuery(ContentType $type, User $user): Builder
    {
        $query = $type->model()::query()
            ->select($type->columns())
            ->visibleTo($user, Viewer::nowLocal($user));

        return $type->withRelations($query);
    }

    private function buildPage(ContentType $type, User $user, array $filters): array
    {
        $query = $this->visibleQuery($type, $user)->orderByDesc('date')->orderByDesc('id');

        if ($type->hasEndDate() && ! $filters['include_ended']) {
            $now = Viewer::nowLocal($user);
            $query->where(fn (Builder $open) => $open->whereNull('endDate')->orWhere('endDate', '>=', $now));
        }
        if ($type === ContentType::Tip && $filters['category_id'] !== null) {
            $query->where('categoryId', $filters['category_id']);
        }

        $cursor = $filters['cursor'] ? Cursor::fromEncoded($filters['cursor']) : null;
        $page = $query->cursorPaginate($filters['per_page'], ['*'], 'cursor', $cursor);

        return [
            'data' => $type->listResource()::collection($page->getCollection())->resolve(),
            'meta' => [
                'per_page' => $page->perPage(),
                'has_more' => $page->hasMorePages(),
                'next_cursor' => $page->nextCursor()?->encode(),
            ],
        ];
    }

    /** ONE query per page: which of these ids has the caller seen / answered. @return array<int,true> */
    private function flaggedIds(ContentType $type, User $user, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $responses = $type->responseModel();
        $found = $responses === null
            ? SeenMarker::query()->where('user_id', $user->id)->where('type', $type->value)->whereIn('not_id', $ids)->pluck('not_id')
            : $responses::query()->where('user_id', $user->id)->whereIn('survey_id', $ids)->distinct()->pluck('survey_id');

        return array_fill_keys($found->all(), true);
    }

    private function cacheKey(ContentType $type, User $user, array $filters): string
    {
        $audience = $user->factory_id.'|'.($user->departmentName() ?? '');
        $query = ($filters['include_ended'] ? 'e' : '-').'|'.$filters['category_id'].'|'.$filters['per_page'].'|'.$filters['cursor'];

        return 'content:'.$type->value.':'.$user->factory_id.':'.sha1($audience).':'.sha1($query).':'.$this->fingerprint($type, $user);
    }

    /**
     * What the dashboard last did to this kind of content for the caller's factory (and platform-wide content):
     * how many rows there are, the newest id, the latest change and the sum of the change times (so any edit moves it). The dashboard writes straight to the database
     * and cannot clear this cache, so it is part of the cache key: a published, edited or deleted item gives a new
     * key and the very next request shows it, instead of the old page lingering until the time-based expiry.
     * One aggregate over a small, indexed slice of one table: far cheaper than building the page.
     */
    private function fingerprint(ContentType $type, User $user): string
    {
        try {
            $row = $type->model()::query()->toBase()
                ->whereIn('factory_id', [(int) $user->factory_id, 0, -1])
                ->selectRaw('COUNT(*) AS total, MAX(id) AS newest, MAX(updated_at) AS changed, SUM(UNIX_TIMESTAMP(updated_at)) AS stamps')
                ->first();
        } catch (Throwable) {
            return '0';
        }

        return $row ? substr(sha1($row->total.'|'.$row->newest.'|'.$row->changed.'|'.$row->stamps), 0, 12) : '0';
    }

    /** A cache outage (or TTL 0) must never fail the request: fall through to the database. */
    private function remember(string $key, callable $build): array
    {
        $ttl = (int) config('respect.cache.content_ttl');
        if ($ttl <= 0) {
            return $build();
        }

        try {
            $hit = Cache::get($key);
            if (is_array($hit)) {
                return $hit;
            }
        } catch (Throwable) {
            return $build();
        }

        $page = $build();
        try {
            Cache::put($key, $page, $ttl);
        } catch (Throwable) {
            // serve the fresh page anyway
        }

        return $page;
    }
}
