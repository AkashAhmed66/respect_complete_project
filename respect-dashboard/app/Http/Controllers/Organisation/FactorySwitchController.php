<?php

namespace App\Http\Controllers\Organisation;

use App\Http\Controllers\Controller;
use App\Support\Tenancy\FactoryContext;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Crypt;

/**
 * Moving between factories for users who work in more than one
 * (super admins, group admins, brands).
 */
class FactorySwitchController extends Controller
{
    /** Session key holding the factory the user was in when they opened the chooser. */
    public const PREVIOUS_FACTORY = 'factory_before_chooser';

    public function __construct(private readonly FactoryContext $context) {}

    /** Back to the factory chooser, remembering where the user came from. */
    public function chooser(): RedirectResponse
    {
        $current = $this->context->isChoosing() ? null : $this->context->id();
        $this->context->showChooser();

        if ($current) {
            session([self::PREVIOUS_FACTORY => $current]);
        }

        return redirect()->route('dashboard-analytics');
    }

    /** Leave the chooser without picking: back to the previous factory, or the platform view. */
    public function back(): RedirectResponse
    {
        $previous = (int) session(self::PREVIOUS_FACTORY, 0);

        if ($previous > 0 && $this->context->canAccess($previous)) {
            $this->context->enter($previous);
        } elseif ($this->context->canAccessAll()) {
            $this->context->enterPlatform();
        }

        return redirect()->route('dashboard-analytics');
    }

    /** Enter one factory. The id is encrypted in the chooser's links. */
    public function enter(string $factory): RedirectResponse
    {
        try {
            $factoryId = (int) Crypt::decryptString($factory);
        } catch (DecryptException) {
            abort(404);
        }

        $this->context->enter($factoryId);

        return redirect()->route('dashboard-analytics');
    }

    /** The platform-wide view (every factory). */
    public function platform(): RedirectResponse
    {
        $this->context->enterPlatform();

        return redirect()->route('dashboard-analytics');
    }
}
