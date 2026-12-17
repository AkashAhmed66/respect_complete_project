<?php

namespace App\Http\Middleware;

use App\Support\Tenancy\FactoryContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks the grievance pages and actions while the factory being worked in has Ticket Access turned off.
 * Super admins are never blocked. Workers in the mobile app are not affected (this is dashboard-only).
 */
class EnsureGrievancesEnabled
{
    public function __construct(private readonly FactoryContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($this->context->grievancesEnabled(), 403, 'Grievances are turned off for this factory.');

        return $next($request);
    }
}
