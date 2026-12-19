<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A grievance raised by a worker in the mobile app.
 *
 * `anonymus` (sic) is 1 when the worker chose to disclose their identity and 0 (or NULL, on the
 * oldest rows) when they stayed anonymous: the app's original meaning, which every stored
 * grievance follows. Read it through isAnonymous() / scopeAnonymous() only.
 */
class Ticket extends Model
{
    use HasFactory;

    public const DISCLOSED = 1;

    protected $fillable = [
        'title',
    ];

    /** The worker who raised it. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function factory(): BelongsTo
    {
        return $this->belongsTo(Factory::class);
    }

    public function isAnonymous(): bool
    {
        return (int) $this->anonymus !== self::DISCLOSED;
    }

    /** The worker's id (company id), only when they chose to disclose their identity. */
    public function workerId(): ?string
    {
        if ($this->isAnonymous()) {
            return null;
        }

        return $this->user?->companyId ?: null;
    }

    /** What the column holds when no picture was sent with the grievance. */
    public const NO_IMAGE = 'ticket.jpg';

    /** The file name of the picture sent as evidence, or null when none was sent. */
    public function evidence(): ?string
    {
        $name = trim((string) $this->imageUrl);

        return $name === '' || $name === self::NO_IMAGE ? null : $name;
    }

    /** The evidence picture's address, for a link or an <img>. */
    public function evidenceUrl(): ?string
    {
        $name = $this->evidence();
        if ($name === null) {
            return null;
        }

        return \App\Helpers\Helpers::imageUrl($name);
    }

    /** The evidence picture on this server's disk, when it is there (for embedding in exports). */
    public function evidencePath(): ?string
    {
        $name = $this->evidence();
        if ($name === null || preg_match('#^https?://#i', $name) || str_contains($name, '..')) {
            return null;
        }
        $path = public_path('images/'.ltrim($name, '/'));

        return is_file($path) ? $path : $this->fetchFromApi($name);
    }

    /** @var array<string, string|null> downloaded evidence files, by name (one download per file per request) */
    private static array $fetched = [];

    /**
     * Downloads many evidence photos from the API server at once (twenty at a time) so that an export does not wait for
     * them one by one. Files already on this server, and ones already downloaded, are skipped; evidencePath() then finds
     * everything in memory.
     *
     * @param  array<int, string|null>  $names
     */
    public static function prefetchEvidence(array $names): void
    {
        $base = config('services.api_images_url');
        if (! $base) {
            return;
        }

        $missing = collect($names)->filter()
            ->reject(fn ($name) => preg_match('#^https?://#i', $name) || str_contains($name, '..'))
            ->map(fn ($name) => basename($name))->unique()
            ->reject(fn ($name) => is_file(public_path('images/'.$name)) || array_key_exists($name, self::$fetched))
            ->values();

        foreach ($missing->chunk(20) as $part) {
            try {
                $responses = \Illuminate\Support\Facades\Http::pool(fn ($pool) => $part->map(
                    fn ($name) => $pool->as($name)->timeout(8)->get(rtrim($base, '/').'/'.rawurlencode($name)),
                )->all());
            } catch (\Throwable $e) {
                report($e);

                continue;
            }

            foreach ($part as $name) {
                $response = $responses[$name] ?? null;
                self::$fetched[$name] = $response instanceof \Illuminate\Http\Client\Response && $response->successful() && $response->body() !== ''
                    ? self::keepTemporarily($response->body())
                    : null;
            }
        }
    }

    private static function keepTemporarily(string $contents): string
    {
        $path = tempnam(sys_get_temp_dir(), 'ev');
        file_put_contents($path, $contents);
        register_shutdown_function(static fn () => @unlink($path));

        return $path;
    }

    /** Photos uploaded through the API may live on another server: copy one to a temp file for embedding. */
    private function fetchFromApi(string $name): ?string
    {
        $base = config('services.api_images_url');
        if (! $base) {
            return null;
        }
        $name = basename($name);
        if (array_key_exists($name, self::$fetched)) {
            return self::$fetched[$name];
        }

        $path = null;
        try {
            $response = \Illuminate\Support\Facades\Http::timeout(8)->get(rtrim($base, '/').'/'.rawurlencode($name));
            if ($response->successful() && $response->body() !== '') {
                $path = self::keepTemporarily($response->body());
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return self::$fetched[$name] = $path;
    }

    /** Anonymous grievances (`$anonymous`), or the ones whose worker disclosed their identity. */
    public function scopeAnonymous(Builder $query, bool $anonymous = true): Builder
    {
        return $anonymous
            ? $query->where(fn (Builder $q) => $q->whereNull('anonymus')->orWhere('anonymus', '<>', self::DISCLOSED))
            : $query->where('anonymus', self::DISCLOSED);
    }

    /**
     * Match the ticket list search box (shared by the table and its exports).
     */
    public function scopeSearch($query, $term)
    {
        return $query->where(function ($q) use ($term) {
            $q->where('id', 'LIKE', "%{$term}%")
                ->orWhere('ticket_number', 'LIKE', "%{$term}%")
                ->orWhere('title', 'LIKE', "%{$term}%")
                ->orWhere('details', 'LIKE', "%{$term}%")
                ->orWhere('topic', 'LIKE', "%{$term}%")
                ->orWhere('status', 'LIKE', "%{$term}%");
        });
    }
}
