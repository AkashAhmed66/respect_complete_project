<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'phone', 'password', 'imageUrl'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'factory_id' => 'integer',
            'roleId' => 'integer',
        ];
    }

    public function factory(): BelongsTo
    {
        return $this->belongsTo(Factory::class, 'factory_id');
    }

    public function badges(): HasOne
    {
        return $this->hasOne(NotificationCount::class, 'user_id');
    }

    /**
     * The device push token. The column is Laravel's `remember_token` because the admin dashboard
     * reads it to send push notifications; the API never uses "remember me" sessions.
     */
    public function getFcmTokenAttribute(): ?string
    {
        return $this->attributes['remember_token'] ?? null;
    }

    public function setFcmTokenAttribute(?string $token): void
    {
        $this->attributes['remember_token'] = $token;
    }

    public function departmentName(): ?string
    {
        $department = trim((string) $this->department);

        return $department === '' ? null : $department;
    }
}
