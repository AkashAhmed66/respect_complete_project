<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\ImageStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Readiness probe for load balancers / orchestrators: is this instance able to serve traffic? */
class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $checks = [
            'database' => $this->check(fn () => DB::select('select 1')),
            'cache' => $this->check(function () {
                Cache::put('health', '1', 5);

                return Cache::get('health') === '1';
            }),
        ];

        $healthy = ! in_array('fail', $checks, true);

        // Whether uploaded photos (grievance evidence, profile pictures) can be saved. Reported, but it
        // does not take the instance out of service: everything else still works without it.
        $checks['images'] = $this->check(function () {
            $directory = ImageStorage::directory();

            return is_dir($directory) && is_writable($directory);
        });

        return response()->json(['status' => $healthy ? 'ok' : 'degraded', 'checks' => $checks], $healthy ? 200 : 503);
    }

    private function check(callable $probe): string
    {
        try {
            return $probe() === false ? 'fail' : 'ok';
        } catch (Throwable $e) {
            report($e);

            return 'fail';
        }
    }
}
