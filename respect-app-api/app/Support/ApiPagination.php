<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The standard list envelope: `{data: [...], meta: {per_page, has_more, next_cursor}}`. */
final class ApiPagination
{
    public static function perPage(Request $request): int
    {
        $default = (int) config('respect.pagination.default');
        $max = (int) config('respect.pagination.max');

        return max(1, min($max, (int) $request->query('per_page', $default)));
    }

    /**
     * @param  class-string<\Illuminate\Http\Resources\Json\JsonResource>  $resource
     */
    public static function respond(CursorPaginator $page, string $resource): JsonResponse
    {
        return response()->json([
            'data' => $resource::collection(collect($page->items()))->resolve(),
            'meta' => self::meta($page),
        ]);
    }

    /** @return array{per_page:int, has_more:bool, next_cursor:?string} */
    public static function meta(CursorPaginator $page): array
    {
        return [
            'per_page' => $page->perPage(),
            'has_more' => $page->hasMorePages(),
            'next_cursor' => $page->nextCursor()?->encode(),
        ];
    }
}
