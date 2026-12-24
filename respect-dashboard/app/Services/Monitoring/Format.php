<?php

namespace App\Services\Monitoring;

use Illuminate\Support\Carbon;

/** Short, readable figures for the System health page: "6 min", "3 h 20 min", "41 days", "5.1 GB". */
final class Format
{
    public static function duration(int|float $seconds): string
    {
        $seconds = max(0, (int) round($seconds));

        return match (true) {
            $seconds < 60 => $seconds.' s',
            $seconds < 3600 => intdiv($seconds, 60).' min',
            $seconds < 86400 => intdiv($seconds, 3600).' h'.(($minutes = intdiv($seconds % 3600, 60)) > 0 ? ' '.$minutes.' min' : ''),
            default => ($days = intdiv($seconds, 86400)).' '.($days === 1 ? 'day' : 'days')
                .(($hours = intdiv($seconds % 86400, 3600)) > 0 && $days < 7 ? ' '.$hours.' h' : ''),
        };
    }

    public static function ago(string|\DateTimeInterface $time): string
    {
        $seconds = Carbon::parse($time)->diffInSeconds(now(), false);

        return $seconds < 5 ? 'just now' : self::duration($seconds).' ago';
    }

    public static function bytes(int|float|null $bytes, int $precision = 1): string
    {
        if ($bytes === null) {
            return '—';
        }
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $power = $bytes > 0 ? min(count($units) - 1, (int) floor(log($bytes, 1024))) : 0;

        return round($bytes / (1024 ** $power), $power >= 3 ? $precision : 0).' '.$units[$power];
    }
}
