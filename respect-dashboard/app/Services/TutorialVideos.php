<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use SplFileInfo;

/**
 * The tutorial videos: plain .mp4 files in a folder (config/tutorial.php). The order of the lessons is the natural
 * sort of the file names, so a lesson is moved by renaming its file ("3. Grievances.mp4" -> "1. Grievances.mp4").
 */
class TutorialVideos
{
    /** Characters that are not allowed in a file name on common systems. */
    private const FORBIDDEN = '/[\x00-\x1F\x7F\\\\\/:*?"<>|]/u';

    public function directory(): string
    {
        return (string) config('tutorial.directory');
    }

    /**
     * Lessons in play order.
     *
     * @return Collection<int, array{number:int, file:string, position:?int, title:string, url:string}>
     */
    public function lessons(): Collection
    {
        $directory = $this->directory();
        $files = File::isDirectory($directory) ? File::files($directory) : [];

        return collect($files)
            ->filter(fn (SplFileInfo $file) => strtolower($file->getExtension()) === 'mp4')
            ->sort(fn (SplFileInfo $a, SplFileInfo $b) => strnatcasecmp($a->getFilename(), $b->getFilename()))
            ->values()
            ->map(function (SplFileInfo $file, int $index) {
                [$position, $title] = $this->split($file->getFilenameWithoutExtension());

                return [
                    'number' => $index + 1,
                    'file' => $file->getFilename(),
                    'position' => $position,
                    'title' => $title,
                    'url' => asset('videos/'.rawurlencode($file->getFilename())),
                ];
            });
    }

    /** "3. Grievance Mechanism" -> [3, "Grievance Mechanism"]; a name without a number -> [null, name]. */
    public function split(string $name): array
    {
        if (preg_match('/^(\d{1,4})\s*[.\-)]\s*(.+)$/u', $name, $match)) {
            return [(int) $match[1], trim($match[2])];
        }

        return [null, trim($name)];
    }

    /** The next free position (one more than the largest number in use). */
    public function nextPosition(): int
    {
        return ($this->lessons()->max('position') ?? $this->lessons()->count()) + 1;
    }

    /** The file name for a lesson: "{position}. {title}.mp4", or "{title}.mp4" without a position. */
    public function fileName(?int $position, string $title): string
    {
        $title = trim(preg_replace('/\s+/u', ' ', preg_replace(self::FORBIDDEN, ' ', $title)), " .\t");

        return ($position !== null ? $position.'. ' : '').$title.'.mp4';
    }

    /** Full path of an existing lesson file, or null. Only names that are listed in the folder are accepted. */
    public function pathOf(string $file): ?string
    {
        $match = $this->lessons()->firstWhere('file', $file);

        return $match ? $this->directory().DIRECTORY_SEPARATOR.$match['file'] : null;
    }

    public function exists(string $file): bool
    {
        // Case-insensitive: "Tips.mp4" and "tips.mp4" would be the same file on Windows.
        return $this->lessons()->contains(fn (array $lesson) => strcasecmp($lesson['file'], $file) === 0);
    }

    /** The largest upload the server will take, in bytes (the smaller of the app and PHP limits). */
    public function maxUploadBytes(): int
    {
        $php = array_filter([$this->bytes(ini_get('upload_max_filesize')), $this->bytes(ini_get('post_max_size'))]);

        return min(config('tutorial.max_kilobytes') * 1024, ...($php ?: [PHP_INT_MAX]));
    }

    private function bytes(string|false $value): int
    {
        $value = trim((string) $value);
        if ($value === '' || $value === '-1') {
            return 0;
        }
        $number = (int) $value;

        return match (strtolower(substr($value, -1))) {
            'g' => $number * 1024 ** 3,
            'm' => $number * 1024 ** 2,
            'k' => $number * 1024,
            default => $number,
        };
    }
}
