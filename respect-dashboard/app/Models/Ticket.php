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

    /** Anonymous grievances (`$anonymous`), or the ones whose worker disclosed their identity. */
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

        return preg_match('#^https?://#i', $name) ? $name : asset('images/'.ltrim($name, '/'));
    }

    /** The evidence picture on this server's disk, when it is there (for embedding in exports). */
    public function evidencePath(): ?string
    {
        $name = $this->evidence();
        if ($name === null || preg_match('#^https?://#i', $name) || str_contains($name, '..')) {
            return null;
        }
        $path = public_path('images/'.ltrim($name, '/'));

        return is_file($path) ? $path : null;
    }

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
