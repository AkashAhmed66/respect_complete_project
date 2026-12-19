<?php

namespace App\Support\Tasks;

use Throwable;

/** Small things every long-running job needs. */
final class Worker
{
    /** php-cli often has a 128 MB limit, far too little for a big workbook: raise it for this job only. */
    public static function allowMemory(string $limit): void
    {
        $current = self::bytes((string) ini_get('memory_limit'));
        if ($current !== -1 && $current < self::bytes($limit)) {
            @ini_set('memory_limit', $limit);
        }
    }

    /**
     * PhpSpreadsheet calls file_exists() on paths inside the zip; under open_basedir (production) that warns, and
     * Laravel turns the warning into an exception although the read is correct. Ignore just that warning.
     */
    public static function quietly(callable $read): mixed
    {
        $previous = set_error_handler(function ($level, $message, ...$rest) use (&$previous) {
            if (str_contains($message, 'open_basedir restriction in effect')) {
                return true;
            }

            return $previous ? $previous($level, $message, ...$rest) : false;
        });

        try {
            return $read();
        } finally {
            restore_error_handler();
        }
    }

    /** What to tell the person: our own messages as they are, anything unexpected as a calm general sentence. */
    public static function messageFor(Throwable $e, string $fallback): string
    {
        if ($e instanceof TaskException) {
            return $e->getMessage();
        }

        return config('app.debug') ? $fallback.' ('.class_basename($e).': '.$e->getMessage().')' : $fallback;
    }

    private static function bytes(string $value): int
    {
        $value = trim($value);
        if ($value === '-1') {
            return -1;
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
