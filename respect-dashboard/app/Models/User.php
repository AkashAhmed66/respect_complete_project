<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * A person in the shared `users` table: dashboard users (admins, brands) and
 * factory employees who use the mobile app. Access is decided by the
 * permissions of the user's role (see config/permissions.php), never by
 * comparing role ids.
 */
class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * Password given to accounts created by an admin (factory admins, brands,
     * employees); they set their own through "Forgot password" or the app.
     */
    public const DEFAULT_PASSWORD = '123456';

    protected $fillable = [
        'name',
        'email',
        'password',
        'imageUrl',
        'phone',
        'countryCode',
        'designation',
        'companyId',
        'department',
        'section',
        'gender',
        'factory_name',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_choosing_factory' => 'boolean',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'roleId', 'roleId');
    }

    public function factory(): BelongsTo
    {
        return $this->belongsTo(Factory::class, 'factory_id');
    }

    public function hasPermission(string $permission): bool
    {
        return (bool) $this->role?->hasPermission($permission);
    }

    /** @return array<int, int> Factories listed on the account (brands, group admins). */
    public function assignedFactoryIds(): array
    {
        return collect(explode(',', (string) $this->factories))
            ->map(fn ($id) => trim($id))
            ->filter(fn ($id) => $id !== '' && ctype_digit($id))
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    /**
     * People who belong to a factory's workforce: everyone except accounts
     * that work across factories (super admins, brands, group admins).
     * Used for head counts and the employee and admin lists.
     */
    public function scopeFactoryMembers(Builder $query): Builder
    {
        return $query->whereNotIn('roleId', Role::idsWithAnyPermission(Role::CROSS_FACTORY_PERMISSIONS));
    }

    /**
     * The workers: people who use the mobile app. That is every account whose role cannot sign in to the dashboard
     * (the Employee role and any other app-only role), so a factory's admins and a brand are not workers.
     */
    public function scopeWorkers(Builder $query): Builder
    {
        return $query->where(fn (Builder $q) => $q->whereNull('roleId')
            ->orWhereNotIn('roleId', Role::idsWithAnyPermission(['dashboard.access'])));
    }

    /** Accounts that see the listed factories read-only (brands). */
    public function scopeBrands(Builder $query): Builder
    {
        return $query->where('roleId', Role::BRAND);
    }
}
