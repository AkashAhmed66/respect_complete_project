<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Services\Analytics\FactoryStats;
use App\Support\Tenancy\FactoryContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function __construct(
        private readonly FactoryContext $context,
        private readonly FactoryStats $stats,
    ) {}

    /** The dashboard home, or the factory chooser for a user who has not picked a factory yet. */
    public function index(): View|RedirectResponse
    {
        if ($this->context->isChoosing()) {
            return redirect()->route('choose-factory');
        }

        return view('content.dashboard.dashboards-analytics', [
            'success' => true,
            'currentFactory' => $this->context->factory(),
            'showGrievances' => $this->context->grievancesEnabled(),
            'stats' => $this->stats(),
        ]);
    }

    /** The same figures as JSON (the page itself embeds them). */
    public function graphData(): JsonResponse
    {
        return response()->json($this->stats());
    }

    /** The factory's figures; grievance totals are withheld while Ticket Access is off for its users. */
    private function stats(): array
    {
        $stats = $this->stats->forFactory($this->context->id());

        if (! $this->context->grievancesEnabled()) {
            $stats['ticket_count'] = 0;
            $stats['resolved_ticket'] = 0;
            $stats['open_ticket'] = 0;
            $stats['topics'] = [];
            $stats['trend']['opened'] = array_fill(0, count($stats['trend']['labels']), 0);
            $stats['trend']['resolved'] = $stats['trend']['opened'];
        }

        return $stats;
    }
}
