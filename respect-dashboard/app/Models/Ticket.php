<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
    ];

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
