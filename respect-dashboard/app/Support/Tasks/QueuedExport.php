<?php

namespace App\Support\Tasks;

/**
 * A spreadsheet that a queue worker can build from a small, serialisable description (ids, filters, a factory id)
 * instead of from objects of the web request. The worker only ever instantiates classes that implement this.
 */
interface QueuedExport
{
    /** @param array<string, mixed> $args what the controller stored with the task */
    public static function fromPayload(array $args): static;

    /** Receive the progress reporter before the file is written. */
    public function reportTo(TaskProgress $progress): void;
}
