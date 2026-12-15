<?php

namespace App\Http\Controllers\Tools;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

/**
 * The tutorial videos in public/videos. Public: signed-in dashboard users see it inside the dashboard layout,
 * everyone else gets a standalone page branded for the portal.
 */
class TutorialController extends Controller
{
    public function __invoke(): View
    {
        $directory = public_path('videos');
        $files = File::isDirectory($directory) ? File::files($directory) : [];

        // File names start with the lesson number ("3. Grievance Mechanism.mp4"), so sort naturally on the name.
        usort($files, fn ($a, $b) => strnatcasecmp($a->getFilename(), $b->getFilename()));

        $lessons = collect($files)
            ->filter(fn ($file) => strtolower($file->getExtension()) === 'mp4')
            ->values()
            ->map(fn ($file, int $index) => [
                'number' => $index + 1,
                'title' => trim(preg_replace('/^\d+\s*[.\-)]\s*/', '', $file->getFilenameWithoutExtension())),
                'url' => asset('videos/'.rawurlencode($file->getFilename())),
            ]);

        $inDashboard = auth()->user()?->can('dashboard.access');

        return view($inDashboard ? 'content.tutorial.index' : 'content.tutorial.public', ['lessons' => $lessons]);
    }
}
