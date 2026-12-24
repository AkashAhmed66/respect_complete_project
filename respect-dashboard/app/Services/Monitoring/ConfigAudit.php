<?php

namespace App\Services\Monitoring;

/**
 * Settings that are risky or wrong for this server, each with what it means and what to change.
 * Values of secrets are never read or shown, only whether something is set.
 */
class ConfigAudit
{
    /** PHP extensions the dashboard needs (docs/QUEUE-WORKERS.md, Excel and photo thumbnails). */
    public const EXTENSIONS = ['pdo_mysql', 'mbstring', 'xml', 'curl', 'zip', 'gd', 'fileinfo', 'openssl'];

    /** @return list<array{level:string, title:string, detail:string}> sorted: danger first */
    public function findings(): array
    {
        $production = app()->environment('production');
        $found = [];
        $add = function (string $level, string $title, string $detail) use (&$found) {
            $found[] = compact('level', 'title', 'detail');
        };

        if ($production && config('app.debug')) {
            $add('danger', 'Debug mode is on', 'Error pages show code, settings and queries to anyone. Set APP_DEBUG=false.');
        }
        if (! $production) {
            $add('info', 'Running in "'.app()->environment().'" mode', 'Fine for development. The live server should use APP_ENV=production.');
        }

        $missing = array_values(array_filter(self::EXTENSIONS, fn ($ext) => ! extension_loaded($ext)));
        if ($missing !== []) {
            $add('danger', 'PHP extensions missing: '.implode(', ', $missing), 'Excel files, photos or the database connection fail without them. Install them for php-fpm and php-cli.');
        }

        if (config('queue.default') === 'sync') {
            $add('warning', 'Background jobs run inside the request', 'QUEUE_CONNECTION=sync makes pushes and Excel files slow the page down. Use "database" and run the workers.');
        }

        $channel = (string) config('logging.default');
        $stack = (array) config('logging.channels.stack.channels', []);
        if ($production && ($channel === 'single' || ($channel === 'stack' && in_array('single', $stack, true)))) {
            $add('warning', 'The log file never rotates', 'One laravel.log grows forever and can fill the disk. Set LOG_STACK=daily (keeps 14 days).');
        }
        if ($production && in_array(strtolower((string) config('logging.channels.'.$channel.'.level', 'debug')), ['debug'], true)) {
            $add('info', 'Logging everything, including debug lines', 'LOG_LEVEL=info keeps the log readable and small.');
        }

        $upload = $this->bytes((string) ini_get('upload_max_filesize'));
        $post = $this->bytes((string) ini_get('post_max_size'));
        $need = 12 * 1024 * 1024;
        if (($upload > 0 && $upload < $need) || ($post > 0 && $post < $need)) {
            $add('warning', 'Uploads are capped below 12 MB', 'upload_max_filesize is '.ini_get('upload_max_filesize').' and post_max_size '.ini_get('post_max_size').'; employee imports up to 10 MB need at least 12M.');
        }

        $memory = $this->bytes((string) ini_get('memory_limit'));
        if ($memory > 0 && $memory < 256 * 1024 * 1024) {
            $add('warning', 'PHP memory limit is '.ini_get('memory_limit'), 'Large lists and reports can run out of memory. 256M or more is recommended.');
        }

        if ($production && ! (function_exists('opcache_get_status') && @opcache_get_status(false))) {
            $add('warning', 'OPcache is off', 'PHP recompiles every file on every request. Turning on opcache makes pages noticeably faster.');
        }

        if ($production && str_starts_with((string) config('app.url'), 'http://')) {
            $add('warning', 'The dashboard address is not https', 'APP_URL starts with http://. Serve the dashboard over https so passwords are encrypted.');
        }

        if (! is_readable((string) config('services.firebase.credentials'))) {
            $add('warning', 'Firebase key file not found', 'Push notifications to the app are skipped until the service-account key is in place (FIREBASE_CREDENTIALS).');
        }

        $order = ['danger' => 0, 'warning' => 1, 'info' => 2];
        usort($found, fn ($a, $b) => $order[$a['level']] <=> $order[$b['level']]);

        return $found;
    }

    /** "40M" => 41943040; "-1" (no limit) => 0. */
    public function bytes(string $value): int
    {
        $value = trim($value);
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
