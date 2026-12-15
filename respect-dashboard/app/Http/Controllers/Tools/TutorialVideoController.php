<?php

namespace App\Http\Controllers\Tools;

use App\Http\Controllers\Controller;
use App\Services\TutorialVideos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;

/** Super admins manage the tutorial videos: add, rename (which also reorders) and delete. */
class TutorialVideoController extends Controller
{
    public function __construct(private readonly TutorialVideos $videos) {}

    public function store(Request $request): RedirectResponse
    {
        $input = $request->validate([
            'position' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'title' => ['required', 'string', 'max:120'],
            'video' => ['required', 'file', 'mimetypes:video/mp4', 'max:'.config('tutorial.max_kilobytes')],
        ], [
            'video.uploaded' => 'The video could not be uploaded. The server accepts files up to '.$this->limit().'.',
            'video.max' => 'The video is too large. The server accepts files up to '.$this->limit().'.',
            'video.mimetypes' => 'Choose an MP4 video.',
        ]);

        $name = $this->videos->fileName($this->position($input), $input['title']);
        $this->guardName($name, 'title');

        File::ensureDirectoryExists($this->videos->directory());
        $request->file('video')->move($this->videos->directory(), $name);

        return $this->done("Added \"{$name}\".");
    }

    public function rename(Request $request): RedirectResponse
    {
        $input = $request->validate([
            'file' => ['required', 'string'],
            'position' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'title' => ['required', 'string', 'max:120'],
        ]);

        $current = $this->videos->pathOf($input['file']);
        abort_if($current === null, 404);

        $name = $this->videos->fileName($this->position($input), $input['title']);
        $this->guardName($name, 'title');

        if ($name !== $input['file']) {
            // A case-only change is the same file on Windows, so only a different file is a clash.
            if (strcasecmp($name, $input['file']) !== 0 && $this->videos->exists($name)) {
                throw ValidationException::withMessages(['title' => 'A video with this name already exists. Change the position or the title.']);
            }
            File::move($current, $this->videos->directory().DIRECTORY_SEPARATOR.$name);
        }

        return $this->done("Renamed to \"{$name}\".");
    }

    public function destroy(Request $request): RedirectResponse
    {
        $file = $request->validate(['file' => ['required', 'string']])['file'];

        $path = $this->videos->pathOf($file);
        abort_if($path === null, 404);
        File::delete($path);

        return $this->done("Deleted \"{$file}\".");
    }

    private function position(array $input): ?int
    {
        return isset($input['position']) && $input['position'] !== '' ? (int) $input['position'] : null;
    }

    /** The title must leave something after cleaning, and the name must be new (for uploads) or free (for renames). */
    private function guardName(string $name, string $field): void
    {
        if (preg_match('/^(\d+\.\s*)?\.mp4$/', $name)) {
            throw ValidationException::withMessages([$field => 'Enter a title for the video.']);
        }
        if (request()->routeIs('tutorial.videos.store') && $this->videos->exists($name)) {
            throw ValidationException::withMessages([$field => 'A video with this name already exists. Change the position or the title.']);
        }
    }

    private function limit(): string
    {
        return number_format($this->videos->maxUploadBytes() / 1024 ** 2, 0).' MB';
    }

    private function done(string $message): RedirectResponse
    {
        return redirect()->route('tutorial')->with('success', $message);
    }
}
