<?php

namespace App\Support\Navigation;

use App\Models\User;
use App\Support\Tenancy\FactoryContext;

/**
 * The sidebar menu (resources/menu/verticalMenu.json) for the signed-in user.
 * Each item may declare:
 *   "permission": "notices.view" or ["a", "b"] (any of them)
 *   "feature":    "grievances" (hidden while the current factory has Ticket Access off, except for super admins)
 *   "context":    "factory" (only inside a factory), "platform" (only in the platform-wide view) or
 *                 "scoped" (needs a factory or the platform view; hidden while a brand has not chosen a factory)
 */
class Menu
{
    public function __construct(private readonly FactoryContext $context) {}

    public function for(?User $user): object
    {
        $menu = json_decode((string) file_get_contents(resource_path('menu/verticalMenu.json')));
        if ($user === null) {
            return (object) ['menu' => []];
        }

        $menu->menu = array_values(array_filter($menu->menu, fn (object $item) => $this->visible($item, $user)));

        return $menu;
    }

    private function visible(object $item, User $user): bool
    {
        if (isset($item->permission) && ! $user->canAny((array) $item->permission)) {
            return false;
        }

        if (($item->feature ?? null) === 'grievances' && ! $this->context->grievancesEnabled()) {
            return false;
        }

        return match ($item->context ?? null) {
            'factory' => (int) $this->context->id() > 0,
            'platform' => $this->context->isPlatform(),
            'scoped' => $this->context->id() !== null,
            default => true,
        };
    }
}
