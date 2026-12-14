<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A grievance. `anonymus` (sic) is the legacy column name. */
class Ticket extends Model
{
    use HasFactory;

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

    public function isClosed(): bool
    {
        return $this->status === self::STATUS_CLOSED;
    }

    public static function numberFor(int $id): string
    {
        return 'RES-'.str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }
}
