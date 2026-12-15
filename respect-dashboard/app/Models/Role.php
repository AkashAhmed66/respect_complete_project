<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A role groups permissions. Users hold exactly one role (`users.roleId`).
 *
 * The ids of the built-in roles are shared with the mobile API, which is why
 * a few constants exist; use them only to *assign* the built-in role to a new
 * account, never to decide access (check a permission instead).
 */
class Role extends Model
{
    public const SUPER_ADMIN = 1;

    public const FACTORY_ADMIN = 2;

    public const EMPLOYEE = 3;

    public const BRAND = 4;

    protected $primaryKey = 'roleId';

    public $incrementing = false;

    protected $fillable = ['roleId', 'roleName', 'slug', 'description', 'is_system'];

    protected function casts(): array
    {
        return ['is_system' => 'boolean'];
    }

    /** @var array<int, string>|null */
    private ?array $permissionNameCache = null;

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'permission_role', 'role_id', 'permission_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'roleId', 'roleId');
    }

    /** @return array<int, string> */
    public function permissionNames(): array
    {
        return $this->permissionNameCache ??= $this->permissions()->pluck('name')->all();
    }

    public function hasPermission(string $permission): bool
    {
        return in_array($permission, $this->permissionNames(), true);
    }

    public function forgetPermissionCache(): void
    {
        $this->permissionNameCache = null;
    }

    /** Built-in roles with `'*'` in config always hold every permission and cannot be edited. */
    public function isLocked(): bool
    {
        return config("permissions.system_roles.{$this->roleId}.permissions") === '*';
    }

    /** Roles that may sign in to the dashboard (the employee role is app-only). */
    public function scopeDashboardRoles(Builder $query): Builder
    {
        return $query->whereHas('permissions', fn (Builder $q) => $q->where('name', 'dashboard.access'));
    }

    public function getNameAttribute(): string
    {
        return trim(str_replace('\n', '', (string) $this->roleName));
    }

    /**
     * @param  array<int, string>  $permissions
     * @return array<int, int>
     */
    public static function idsWithAnyPermission(array $permissions): array
    {
        return static::query()
            ->whereHas('permissions', fn (Builder $q) => $q->whereIn('name', $permissions))
            ->pluck('roleId')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    public static function nextId(): int
    {
        return ((int) static::query()->max('roleId')) + 1;
    }
}
