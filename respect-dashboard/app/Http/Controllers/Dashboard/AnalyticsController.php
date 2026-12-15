<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Organisation\FactorySwitchController;
use App\Services\Analytics\FactoryStats;
use App\Support\Tenancy\FactoryContext;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function __construct(
        private readonly FactoryContext $context,
        private readonly FactoryStats $stats,
    ) {}

    /** The dashboard home, or the factory chooser while the user is picking a factory. */
    public function index(): View
    {
        if ($this->context->isChoosing()) {
            return view('content.dashboard.choose-factory', [
                'factories' => $this->context->accessibleFactories(),
                'canOpenPlatform' => $this->context->canAccessAll(),
                'canGoBack' => $this->context->canAccessAll() || session()->has(FactorySwitchController::PREVIOUS_FACTORY),
            ]);
        }

        return view('content.dashboard.dashboards-analytics', [
            'success' => true,
            'currentFactory' => $this->context->factory(),
        ] + $this->stats->forFactory($this->context->id()));
    }

    /** Chart data for resources/assets/js/dashboards-analytics.js. */
    public function graphData(): JsonResponse
    {
        return response()->json($this->stats->forFactory($this->context->id()));
    }
}
