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
    public function __construct(private readonly FactoryContext $context) {}

    /** Back to the factory chooser. */
    public function chooser(): RedirectResponse
    {
        $this->context->showChooser();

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
