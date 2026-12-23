<?php

namespace App\Support\Tenancy;

use App\Models\Factory;
use App\Models\User;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * The factory the signed-in dashboard user is currently working in.
 *
 * The selection is stored on the user (`users.factory_id`), as the mobile API
 * and the legacy data expect:
 *  - a factory id      working inside that factory;
 *  - 0                 the platform-wide view (sees every factory's content;
 *                      content published here goes to every factory);
 *  - null              no factory selected (brands before choosing one).
 * A user whose `factory_id` is null has not picked a factory yet and is sent to the chooser.
 *
 * Which factories a user may enter is decided by permissions:
 * `factories.access-all`, `factories.access-assigned` (users.factories), or
 * otherwise only the user's own factory.
 */
class FactoryContext
{
    public const PLATFORM = 0;

    private ?Factory $factory = null;

    private bool $factoryLoaded = false;

    public function __construct(private readonly AuthFactory $auth) {}

    public function user(): ?User
    {
        return $this->auth->guard()->user();
    }

    /** The selected factory id: a factory, 0 (platform) or null (none). */
    public function id(): ?int
    {
        $id = $this->user()?->factory_id;

        return $id === null ? null : (int) $id;
    }

    public function isPlatform(): bool
    {
        return $this->id() === self::PLATFORM;
    }

    public function factory(): ?Factory
    {
        if (! $this->factoryLoaded) {
            $this->factory = $this->id() ? Factory::query()->find($this->id()) : null;
            $this->factoryLoaded = true;
        }

        return $this->factory;
    }

    /**
     * May the signed-in user use the dashboard's grievance pages in the current context?
     * A factory can turn Ticket Access off (`factorys.ticketAccess = '0'`), which hides grievances from every
     * user working in that factory. Super admins (users with access to every factory) always have them, in the
     * platform view and inside any factory. Only the dashboard is affected: workers still submit from the app.
     */
    public function grievancesEnabled(): bool
    {
        if ($this->canAccessAll()) {
            return true;
        }

        return $this->factory()?->ticketAccess !== '0';
    }

    /** Timezone used to stamp published content. */
    public function timezone(): string
    {
        return $this->factory()?->time_zone ?: config('app.timezone');
    }

    /** Local "now" in the factory's timezone, as the mobile API expects it. */
    public function now(): string
    {
        return now()->setTimezone($this->timezone())->format('Y-m-d H:i:s');
    }

    public function canAccessAll(?User $user = null): bool
    {
        return (bool) ($user ?? $this->user())?->can('factories.access-all');
    }

    public function canSwitchFactories(?User $user = null): bool
    {
        $user ??= $this->user();

        return $this->canAccessAll($user) || (bool) $user?->can('factories.access-assigned');
    }

    /** May the user enter (view or manage) the given factory? */
    public function canAccess(int|string|null $factoryId, ?User $user = null): bool
    {
        $user ??= $this->user();
        if ($user === null || $factoryId === null || $factoryId === '') {
            return false;
        }

        if ($this->canAccessAll($user)) {
            return true;
        }

        if ($user->can('factories.access-assigned')) {
            return in_array((int) $factoryId, $user->assignedFactoryIds(), true);
        }

        return $user->factory_id !== null && (int) $user->factory_id === (int) $factoryId;
    }

    /** Factories offered on the factory chooser. */
    public function accessibleFactories(): Collection
    {
        $user = $this->user();
        if ($this->canAccessAll($user)) {
            return Factory::query()->withWorkerCount()->orderBy('name')->get();
        }

        if ($user?->can('factories.access-assigned')) {
            return Factory::query()->withWorkerCount()->whereIn('id', $user->assignedFactoryIds())->orderBy('name')->get();
        }

        return Factory::query()->withWorkerCount()->whereKey($user?->factory_id)->get();
    }

    public function isChoosing(): bool
    {
        $user = $this->user();
        if ($user === null || ! $this->canSwitchFactories($user)) {
            return false;
        }

        // Only a user who has not picked a factory yet is held on the chooser. Opening it from the Switch button
        // changes nothing, so the dashboard always comes back to the factory they were working in.
        return $user->factory_id === null;
    }

    /**
     * Does a record owned by `$factoryId` belong to the current context?
     * The platform view (0) sees every factory's records.
     */
    public function owns(int|string|null $factoryId): bool
    {
        if ($this->isPlatform() && $this->canAccessAll()) {
            return true;
        }

        return $this->id() !== null && $factoryId !== null && (int) $factoryId === $this->id();
    }

    /** Abort with 404 unless the record belongs to the current context. */
    public function authorizeRecord(int|string|null $factoryId): void
    {
        abort_unless($this->owns($factoryId), 404);
    }

    /** Limit a query to the current context (the platform view sees everything). */
    public function scope(Builder $query, string $column = 'factory_id'): Builder
    {
        if ($this->isPlatform() && $this->canAccessAll()) {
            return $query;
        }

        return $query->where($query->getModel()->qualifyColumn($column), $this->id());
    }

    /**
     * Limit a query on notices, tips, trainings, quizzes or surveys to the current context: the platform view sees
     * everything; inside a factory, its own items, everyone's, and the ones a super admin sent to it.
     */
    public function scopeContent(Builder $query): Builder
    {
        if ($this->isPlatform() && $this->canAccessAll()) {
            return $query;
        }

        return $query->visibleInFactory((int) $this->id());
    }

    public function enter(int $factoryId): void
    {
        abort_unless($this->canAccess($factoryId), 403);

        $this->persist(['factory_id' => $factoryId, 'is_choosing_factory' => false]);
    }

    public function enterPlatform(): void
    {
        abort_unless($this->canAccessAll(), 403);

        $this->persist(['factory_id' => self::PLATFORM, 'is_choosing_factory' => false]);
    }

    private function persist(array $attributes): void
    {
        $this->user()->forceFill($attributes)->save();
        $this->factoryLoaded = false;
    }
}
