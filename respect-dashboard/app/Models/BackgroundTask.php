<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

/**
 * An Excel download or upload that a queue worker runs for one person. The web request only creates the row and
 * queues the job; the worker moves it queued -> processing -> completed | failed and keeps `progress` and `stage`
 * up to date, and the page polls it (BackgroundTaskController) to show a progress bar.
 */
class BackgroundTask extends Model
{
    use HasUlids;

    public const QUEUED = 'queued';

    public const PROCESSING = 'processing';

    public const COMPLETED = 'completed';

    public const FAILED = 'failed';

    public const EXPORT = 'export';

    public const IMPORT = 'import';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'result' => 'array',
            'progress' => 'integer',
            'processed_rows' => 'integer',
            'total_rows' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'dismissed_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function isActive(): bool
    {
        return in_array($this->status, [self::QUEUED, self::PROCESSING], true);
    }

    public function isFinished(): bool
    {
        return ! $this->isActive();
    }

    /** Still queued or running (the ones that count against a person's limit and are reused when repeated). */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', [self::QUEUED, self::PROCESSING]);
    }

    /** What the progress panel lists for a person: not dismissed, newest first. */
    public function scopeVisibleTo(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId)->whereNull('dismissed_at');
    }

    public function markProcessing(string $stage): void
    {
        $this->forceFill(['status' => self::PROCESSING, 'stage' => $stage, 'started_at' => now()])->save();
    }

    /** Moves the bar. Never goes backwards and never reaches 100 before complete(). */
    public function advance(int $progress, ?string $stage = null, ?int $processed = null, ?int $total = null): void
    {
        $values = ['progress' => max($this->progress ?? 0, min(99, $progress))];
        if ($stage !== null) {
            $values['stage'] = $stage;
        }
        if ($processed !== null) {
            $values['processed_rows'] = $processed;
        }
        if ($total !== null) {
            $values['total_rows'] = $total;
        }
        // One narrow UPDATE: the payload and result columns are not rewritten on every tick.
        $this->forceFill($values);
        static::query()->whereKey($this->getKey())->update($values);
        $this->syncOriginal();
    }

    /** @param array<string, mixed> $result */
    public function complete(array $result = [], ?string $outputPath = null, ?string $stage = null): void
    {
        $this->forceFill([
            'status' => self::COMPLETED,
            'progress' => 100,
            'stage' => $stage ?? 'Done',
            'result' => $result ?: null,
            'output_path' => $outputPath ?? $this->output_path,
            'payload' => null,
            'error' => null,
            'finished_at' => now(),
        ])->save();
    }

    /** @param array<string, mixed> $result what the person needs to fix (an upload's row problems) */
    public function fail(string $message, array $result = []): void
    {
        $this->forceFill([
            'status' => self::FAILED,
            'stage' => 'Failed',
            'error' => $message,
            'result' => $result ?: null,
            'payload' => null,
            'finished_at' => now(),
        ])->save();
    }

    /** What the progress panel shows (the page never sees the payload, paths or other people's data). */
    public function toPanel(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'kind' => $this->kind,
            'title' => $this->title,
            'status' => $this->status,
            'stage' => $this->stage,
            'progress' => (int) $this->progress,
            'processed' => (int) $this->processed_rows,
            'total' => $this->total_rows,
            'error' => $this->error,
            'result' => $this->result,
            'download_url' => $this->status === self::COMPLETED && $this->output_path
                ? route('background-tasks.download', $this->id)
                : null,
            'file_name' => $this->download_name,
            'created_at' => $this->created_at?->toIso8601String(),
            'finished_at' => $this->finished_at?->toIso8601String(),
        ];
    }
}
