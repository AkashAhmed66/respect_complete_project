<?php

namespace App\Services\Content;

use App\Exceptions\ApiException;
use App\Models\SeenMarker;
use App\Models\User;

class ContentSeen
{
    public function __construct(private readonly ContentFeed $feed) {}

    /**
     * Mark an item as opened. The unique index (type, not_id, user_id) plus INSERT IGNORE makes this
     * idempotent and safe when the same request arrives twice at once.
     */
    public function mark(ContentType $type, User $user, int $id): void
    {
        if (! $this->feed->visibleQuery($type, $user)->whereKey($id)->exists()) {
            throw ApiException::notFound();
        }

        $now = now();
        SeenMarker::query()->insertOrIgnore([
            'type' => $type->value,
            'not_id' => $id,
            'user_id' => $user->id,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
