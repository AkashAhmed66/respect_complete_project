<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A grievance. `anonymus` (sic) is the legacy column name and keeps the app's original meaning,
 * which every stored grievance and the dashboard follow: 1 = the worker disclosed their identity,
 * 0 (or NULL on the oldest rows) = anonymous. Translate through anonymusFor() / isAnonymous().
 */
class Ticket extends Model
{
    use HasFactory;

    public const DISCLOSED = 1;

    public const STATUS_OPEN = 'open';

    public const STATUS_CLOSED = 'closed';

    protected $table = 'tickets';

    protected $fillable = [
        'topic', 'title', 'details', 'imageUrl', 'factory_id', 'status', 'user_id', 'anonymus', 'ticket_number',
    ];

    protected function casts(): array
    {
        return ['anonymus' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(TicketResponse::class, 'ticket_id')->orderBy('id');
    }

    /** The `anonymus` value for a grievance sent anonymously or not. */
    public static function anonymusFor(bool $anonymous): int
    {
        return $anonymous ? 0 : self::DISCLOSED;
    }

    public function isAnonymous(): bool
    {
        // The raw value: the boolean cast would also count values other than 1 as disclosed.
        return (int) ($this->getAttributes()['anonymus'] ?? 0) !== self::DISCLOSED;
    }

    public function isClosed(): bool
    {
        return $this->status === self::STATUS_CLOSED;
    }

    public static function numberFor(int $id): string
    {
        return 'RES-'.str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }
}
