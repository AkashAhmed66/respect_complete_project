<?php

namespace App\Support\Tasks;

use App\Models\BackgroundTask;

/**
 * What a worker uses to tell the page how far it is. A task has named phases that each own a slice of the bar, e.g.
 * reading 0-10, writing rows 10-90, saving 90-99; inside a slice the position is rows done / rows total. Writes to the
 * database are throttled, so reporting once per row costs nothing.
 */
class TaskProgress
{
    /** Seconds between two database writes while rows are ticking. */
    private const INTERVAL = 0.8;

    private float $lastWrite = 0.0;

    private int $done = 0;

    private int $total = 0;

    private int $from = 0;

    private int $to = 0;

    private string $label = '';

    public function __construct(private readonly BackgroundTask $task) {}

    /** A step without rows: "Reading the file", "Saving the file". */
    public function stage(string $stage, int $percent): void
    {
        $this->task->advance($percent, $stage);
        $this->lastWrite = microtime(true);
    }

    /**
     * Starts a phase that counts rows: the bar moves from `$from` to `$to` as they are done.
     * "$label" reads "Writing rows" -> "Writing rows: 1,200 of 20,000".
     */
    public function rows(string $label, int $total, int $from, int $to): void
    {
        $this->label = $label;
        $this->total = max(0, $total);
        $this->from = $from;
        $this->to = $to;
        $this->done = 0;
        $this->flush(true);
    }

    /** One more row (or `$by` rows) done in the current phase. */
    public function tick(int $by = 1): void
    {
        $this->done += $by;
        $this->flush();
    }

    public function done(): int
    {
        return $this->done;
    }

    /** Writes the exact count now (the throttle may be holding back the last few rows). Call before completing. */
    public function settle(): void
    {
        if ($this->total > 0 || $this->done > 0) {
            $this->flush(true);
        }
    }

    private function flush(bool $force = false): void
    {
        $now = microtime(true);
        if (! $force && $now - $this->lastWrite < self::INTERVAL) {
            return;
        }
        $this->lastWrite = $now;

        $share = $this->total > 0 ? min(1, $this->done / $this->total) : 0;
        $this->task->advance(
            (int) round($this->from + ($this->to - $this->from) * $share),
            $this->total > 0
                ? sprintf('%s: %s of %s', $this->label, number_format($this->done), number_format($this->total))
                : $this->label,
            $this->done,
            $this->total ?: null,
        );
    }
}
