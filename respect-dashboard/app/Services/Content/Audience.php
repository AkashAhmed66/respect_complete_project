<?php

namespace App\Services\Content;

use App\Models\ContentTarget;
use App\Models\Department;
use App\Models\Factory;
use App\Support\Tenancy\FactoryContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Validation\ValidationException;

/**
 * The audience a super admin picks in the editor: everyone, or chosen factories each with some of its departments.
 *
 * Wire format (the editor's hidden `audience` field):
 *   {"mode":"all"}
 *   {"mode":"targets","targets":[{"factory_id":3,"departments":["Production","Finishing"]},{"factory_id":5,"departments":[]}]}
 * (no departments = every department of that factory).
 */
final class Audience
{
    /** The separator the stored department lists use (the mobile API splits on a comma and trims). */
    public const SEPARATOR = ',       ';

    public const MAX_FACTORIES = 300;

    /**
     * Read and check the editor's choice.
     *
     * @return array{mode: string, targets: array<int, array{factory_id: int, departments: ?string, all: bool}>}
     */
    public static function parse(?string $json, FactoryContext $context): array
    {
        $data = json_decode((string) $json, true);
        if (! is_array($data) || ! in_array($data['mode'] ?? null, ['all', 'targets'], true)) {
            throw ValidationException::withMessages(['audience' => 'Choose who receives this.']);
        }
        if ($data['mode'] === 'all') {
            return ['mode' => 'all', 'targets' => []];
        }

        $entries = is_array($data['targets'] ?? null) ? $data['targets'] : [];
        if ($entries === [] || count($entries) > self::MAX_FACTORIES) {
            throw ValidationException::withMessages(['audience' => 'Choose at least one factory.']);
        }

        $targets = [];
        foreach ($entries as $entry) {
            $factoryId = (int) ($entry['factory_id'] ?? 0);
            if ($factoryId <= 0 || isset($targets[$factoryId]) || ! $context->canAccess($factoryId)) {
                throw ValidationException::withMessages(['audience' => 'One of the chosen factories is not valid.']);
            }
            $names = collect((array) ($entry['departments'] ?? []))->map(fn ($name) => trim((string) $name))->filter()->unique()->values();

            if ($names->isNotEmpty()) {
                $known = Department::query()->where('factoryId', $factoryId)->pluck('name')->map(fn ($name) => trim($name));
                if ($names->diff($known)->isNotEmpty()) {
                    throw ValidationException::withMessages(['audience' => 'One of the chosen departments does not exist in its factory.']);
                }
            }
            $targets[$factoryId] = [
                'factory_id' => $factoryId,
                'departments' => $names->isEmpty() ? null : $names->implode(self::SEPARATOR),
                'all' => $names->isEmpty(),
            ];
        }
        if (Factory::query()->whereIn('id', array_keys($targets))->count() !== count($targets)) {
            throw ValidationException::withMessages(['audience' => 'One of the chosen factories does not exist.']);
        }

        return ['mode' => 'targets', 'targets' => array_values($targets)];
    }

    /**
     * Every factory with its departments: what the pickers (who receives it, who to send a grievance to) offer.
     *
     * @return \Illuminate\Support\Collection<int, array{id: int, name: string, departments: array<int, string>}>
     */
    public static function factoryOptions(): \Illuminate\Support\Collection
    {
        $departments = Department::query()->orderBy('name')->get(['factoryId', 'name'])->groupBy('factoryId');

        return Factory::query()->orderBy('name')->get(['id', 'name'])->map(fn (Factory $factory) => [
            'id' => $factory->id,
            'name' => $factory->name,
            'departments' => ($departments[$factory->id] ?? collect())->pluck('name')->map(fn ($name) => trim($name))->unique()->values()->all(),
        ]);
    }

    /** Store the targets of a targeted item (replacing any it had). */
    public static function sync(Model $item, array $targets): void
    {
        $type = $item->getTable();
        ContentTarget::query()->where('content_type', $type)->where('content_id', $item->getKey())->delete();

        $now = now();
        ContentTarget::query()->insert(array_map(fn (array $target) => [
            'content_type' => $type,
            'content_id' => $item->getKey(),
            'factory_id' => $target['factory_id'],
            'departments' => $target['departments'],
            'created_at' => $now,
            'updated_at' => $now,
        ], $targets));
        $item->unsetRelation('targets');
    }

    /** What the editor needs to show an existing item's audience. */
    public static function describe(Model $item): array
    {
        if ((int) $item->factory_id === 0) {
            return ['mode' => 'all', 'targets' => []];
        }

        return [
            'mode' => 'targets',
            'targets' => collect($item->audience())->map(fn (array $entry) => [
                'factory_id' => $entry['factory_id'],
                'departments' => $entry['all'] ? [] : array_values(array_filter(array_map('trim', explode(',', (string) $entry['departments'])))),
            ])->values()->all(),
        ];
    }

    /** The audience in words, for lists and exports. */
    public static function text(Model $item, ?array $factoryNames = null): string
    {
        $factory = (int) $item->factory_id;
        if ($factory === 0) {
            return 'Everyone (all factories)';
        }
        if ($factory !== -1) {
            return implode(', ', array_filter(array_map('trim', explode(',', (string) $item->departments)), fn ($name) => $name !== ''));
        }

        $names = $factoryNames ?? Factory::query()->pluck('name', 'id')->all();

        return collect($item->audience())->map(function (array $entry) use ($names) {
            $name = $names[$entry['factory_id']] ?? 'Factory '.$entry['factory_id'];
            $departments = implode(', ', array_filter(array_map('trim', explode(',', (string) $entry['departments']))));

            return $name.($entry['all'] ? ' (all departments)' : ' ('.$departments.')');
        })->implode('; ');
    }

    /**
     * The publish time to stamp: the moment, in the time zone that is furthest behind among the factories it goes to,
     * so that every one of them already counts it as published (the app compares it with the factory's own clock).
     *
     * @param  array<int, array{factory_id: int}>  $audience
     */
    public static function publishTime(array $audience, string $fallbackZone): string
    {
        $ids = collect($audience)->pluck('factory_id')->all();
        $zones = in_array(0, $ids, true) || $ids === []
            ? Factory::query()->pluck('time_zone')
            : Factory::query()->whereIn('id', $ids)->pluck('time_zone');

        $times = $zones->filter()->unique()->map(fn ($zone) => Date::now()->setTimezone($zone)->format('Y-m-d H:i:s'));
        $times->push(Date::now()->setTimezone($fallbackZone)->format('Y-m-d H:i:s'));

        return $times->min();
    }
}
