<?php

namespace App\Http\Controllers\Tools;

use App\Http\Controllers\Controller;
use App\Services\TutorialVideos;
use Illuminate\View\View;

/**
 * The tutorial videos. Public: signed-in dashboard users see it inside the dashboard layout, everyone else gets
 * a standalone page branded for the portal. Super admins also get the controls to manage the videos.
 */
class TutorialController extends Controller
{
    public function __invoke(TutorialVideos $videos): View
    {
        $user = auth()->user();
        $inDashboard = (bool) $user?->can('dashboard.access');

        return view($inDashboard ? 'content.tutorial.index' : 'content.tutorial.public', [
            'lessons' => $videos->lessons(),
            'canManage' => $inDashboard && $user->can('tutorials.manage'),
            'nextPosition' => $videos->nextPosition(),
            'maxUploadMb' => (int) floor($videos->maxUploadBytes() / 1024 ** 2),
        ]);
    }
}
