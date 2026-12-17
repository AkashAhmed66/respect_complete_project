<?php

namespace App\Http\Controllers\Organisation;

use App\Http\Controllers\Controller;
use App\Support\Tenancy\FactoryContext;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Crypt;
use Illuminate\View\View;

/**
 * Moving between factories for users who work in more than one
 * (super admins, group admins, brands).
 */
class FactorySwitchController extends Controller
{
    public function __construct(private readonly FactoryContext $context) {}

    /**
     * The factory chooser. It only lists factories: nothing changes until one is opened, so leaving it
     * (the sidebar's Dashboard, the Back button) returns to the factory the user was already working in.
     */
    public function chooser(): View
    {
        abort_unless($this->context->canSwitchFactories(), 403);

        return view('content.dashboard.choose-factory', [
            'factories' => $this->context->accessibleFactories(),
            'canOpenPlatform' => $this->context->canAccessAll(),
            // A user who has not picked a factory yet has nothing to go back to.
            'canGoBack' => ! $this->context->isChoosing(),
        ]);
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
