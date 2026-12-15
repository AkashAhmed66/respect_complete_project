<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
  use HasFactory, Notifiable;

  /**
   * The attributes that are mass assignable.
   *
   * @var array<int, string>
   */
  protected $fillable = [
    'name',
    'email',
    'password',
    'imageUrl',
  ];

  /**
   * The attributes that should be hidden for serialization.
   *
   * @var array<int, string>
   */
  protected $hidden = [
    'password',
    'remember_token',
  ];

  /**
   * Get the attributes that should be cast.
   *
   * @return array<string, string>
   */
  protected function casts(): array
  {
    return [
      'email_verified_at' => 'datetime',
      'password' => 'hashed',
    ];
  }

  /**
   * Super admins (role 1) and the legacy all-factories admin (factory 0)
   * manage every factory.
   */
  public function isSuperAdmin(): bool
  {
    return $this->roleId == 1 || ($this->roleId == 2 && $this->factory_id !== null && $this->factory_id == 0);
  }

  /**
   * Whether this user may view or manage the given factory's data.
   * Brands (role 4) only see the factories listed on their account.
   */
  public function canAccessFactory($factoryId): bool
  {
    if ($this->isSuperAdmin()) {
      return true;
    }

    if ($this->roleId == 4) {
      $brandFactoryIds = array_map('trim', explode(',', (string) $this->factories));
      return in_array((string) $factoryId, $brandFactoryIds, true);
    }

    return $this->factory_id !== null && $this->factory_id == $factoryId;
  }
}