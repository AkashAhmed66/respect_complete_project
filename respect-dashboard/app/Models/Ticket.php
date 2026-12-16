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
