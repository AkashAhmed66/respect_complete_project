<?php

namespace App\Services\Push;

/** How one push went: who it was meant for and what Firebase said. */
final class PushResult
{
    public function __construct(
        /** Devices a push was attempted for. */
        public readonly int $recipients = 0,
        /** Devices Firebase accepted. */
        public readonly int $sent = 0,
        /** Devices that were not reached (dead token, Firebase error). */
        public readonly int $failed = 0,
        /** Users whose dead device token was cleared. */
        public readonly int $pruned = 0,
        /** Was the payload cut down to fit Firebase's size limit? */
        public readonly bool $shortened = false,
    ) {}

    public static function none(): self
    {
        return new self;
    }
}
