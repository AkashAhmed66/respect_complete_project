<?php

namespace Tests\Feature;

use App\Jobs\MonitorHeartbeat;
use App\Models\Role;
use App\Services\Monitoring\ConfigAudit;
use App\Services\Monitoring\ErrorRecorder;
use App\Services\Monitoring\Format;
use App\Services\Monitoring\Heartbeats;
use App\Services\Monitoring\HostReader;
use App\Services\Monitoring\Metrics;
use App\Services\Monitoring\ServiceChecks;
use App\Services\Monitoring\SystemHealth;
use App\Support\Navigation\Menu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\Support\DashboardFixtures;
use Tests\TestCase;

class SystemHealthTest extends TestCase
{
    use DashboardFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpFixtures();

        // Tests run their queues "sync"; the page is about real queue workers, so pretend they use the database.
        config([
            'monitoring.host' => 'test-host',
            'monitoring.queues.push.connection' => 'database',
            'monitoring.queues.files.connection' => 'database',
            'monitoring.api_health_url' => null,
        ]);
    }

    private function check(string $key): array
    {
        return collect(app(ServiceChecks::class)->run())->firstWhere('key', $key);
    }

    private function error(array $attributes = []): int
    {
        return DB::table('error_events')->insertGetId(array_merge([
            'app' => 'dashboard',
            'fingerprint' => sha1(Str::random()),
            'level' => 'error',
            'type' => 'RuntimeException',
            'message' => 'Something broke',
            'occurrences' => 1,
            'first_seen_at' => now()->subHour(),
            'last_seen_at' => now()->subMinutes(5),
        ], $attributes));
    }

    // ------------------------------------------------------------------ access

    public function test_only_people_with_the_permission_can_open_the_page_and_its_data(): void
    {
        $this->actingAs($this->superAdmin)->get('/system-health')->assertOk()->assertSee('System health')->assertSee('Services');
        $this->actingAs($this->superAdmin)->getJson('/system-health/live')->assertOk()->assertJsonStructure([
            'status', 'headline', 'problems', 'resources' => ['cpu', 'memory', 'disk', 'load', 'uptime'], 'checks', 'errors', 'failed_jobs',
        ]);

        foreach ([$this->factoryAdmin, $this->brand] as $user) {
            $this->actingAs($user)->get('/system-health')->assertForbidden();
            $this->actingAs($user)->getJson('/system-health/live')->assertForbidden();
            $this->actingAs($user)->postJson('/system-health/errors/resolve-all')->assertForbidden();
            $this->actingAs($user)->postJson('/system-health/failed-jobs/flush')->assertForbidden();
        }

        auth()->logout();
        $this->get('/system-health')->assertRedirect(route('login'));
    }

    public function test_the_sidebar_shows_the_page_to_super_admins_only(): void
    {
        $names = fn ($user) => collect(app(Menu::class)->for($user)->menu)->pluck('name')->all();

        $this->assertContains('System Health', $names($this->superAdmin));
        $this->assertNotContains('System Health', $names($this->factoryAdmin));
        $this->assertNotContains('System Health', $names($this->brand));
    }

    public function test_any_role_can_be_given_the_page_and_separately_the_right_to_act_on_it(): void
    {
        $this->actingAs($this->superAdmin)->get('/roles/create')->assertOk()
            ->assertSee('System health')
            ->assertSee('value="system.monitor"', false)
            ->assertSee('value="system.manage"', false);

        // A role that may look but not act.
        $this->actingAs($this->superAdmin)->post('/roles', [
            'name' => 'Server watcher',
            'permissions' => ['dashboard.access', 'system.monitor'],
        ])->assertRedirect('/roles');
        $role = Role::query()->where('roleName', 'Server watcher')->firstOrFail();
        $watcher = $this->makeUser($role->roleId, ['factory_id' => $this->factory->id]);
        $error = $this->error();

        $this->assertContains('System Health', collect(app(Menu::class)->for($watcher)->menu)->pluck('name')->all());
        $this->actingAs($watcher)->get('/system-health')->assertOk()
            ->assertSee('System health')
            ->assertDontSee('Mark all resolved')
            ->assertSee('"canManage":false', false);
        $this->actingAs($watcher)->getJson('/system-health/live')->assertOk();
        $this->actingAs($watcher)->getJson('/system-health/errors')->assertOk()->assertJsonPath('total', 1);
        $this->actingAs($watcher)->getJson("/system-health/errors/{$error}")->assertOk();
        $this->actingAs($watcher)->getJson('/system-health/failed-jobs')->assertOk();
        $this->actingAs($watcher)->postJson("/system-health/errors/{$error}/resolve")->assertForbidden();
        $this->actingAs($watcher)->postJson('/system-health/errors/resolve-all')->assertForbidden();
        $this->actingAs($watcher)->postJson('/system-health/failed-jobs/flush')->assertForbidden();
        $this->actingAs($watcher)->deleteJson('/system-health/failed-jobs/x')->assertForbidden();
        $this->assertNull(DB::table('error_events')->where('id', $error)->value('resolved_at'));

        // Ticking "Resolve errors, and retry or delete failed background jobs" on the role gives the actions.
        $this->actingAs($this->superAdmin)->put("/roles/{$role->roleId}", [
            'name' => 'Server watcher',
            'permissions' => ['dashboard.access', 'system.monitor', 'system.manage'],
        ])->assertRedirect('/roles');
        $watcher->refresh();
        $this->actingAs($watcher)->get('/system-health')->assertOk()->assertSee('Mark all resolved')->assertSee('"canManage":true', false);
        $this->actingAs($watcher)->postJson("/system-health/errors/{$error}/resolve")->assertOk()->assertJsonPath('resolved', 1);

        // Taking the page away hides it again.
        $this->actingAs($this->superAdmin)->put("/roles/{$role->roleId}", ['name' => 'Server watcher', 'permissions' => ['dashboard.access']]);
        $watcher->refresh();
        $this->actingAs($watcher)->get('/system-health')->assertForbidden();
        $this->assertNotContains('System Health', collect(app(Menu::class)->for($watcher)->menu)->pluck('name')->all());
    }

    // ------------------------------------------------------------------ live state

    public function test_a_scheduler_that_never_ran_makes_the_page_say_something_is_down(): void
    {
        $live = app(SystemHealth::class)->live();

        $this->assertSame('fail', $live['status']);
        $this->assertSame('Something is down', $live['headline']);
        $this->assertStringContainsString('Scheduler: Has not run on this server', $live['problems'][0]['text']);
        $this->assertSame('off', $this->check('api')['status'], 'The API check is "not set up" without an address');
        $this->assertSame('ok', $this->check('database')['status']);
    }

    public function test_the_sample_command_records_usage_and_sends_one_check_job_per_queue(): void
    {
        Queue::fake();

        $this->artisan('monitor:sample')->assertSuccessful();
        $this->artisan('monitor:sample')->assertSuccessful();

        $this->assertSame(2, DB::table('server_metrics')->where('host', 'test-host')->count());
        $this->assertNotNull(app(Heartbeats::class)->get('scheduler')->beat_at);
        // The second run does not pile up a second check while the first still waits for a worker.
        Queue::assertPushedOn('push', MonitorHeartbeat::class);
        Queue::assertPushedOn('files', MonitorHeartbeat::class);
        Queue::assertPushed(MonitorHeartbeat::class, 2);

        $this->assertSame('warn', $this->check('queue:push')['status']);
        $this->assertSame('ok', $this->check('scheduler')['status']);

        // A worker takes the check job: the queue is reported as working.
        (new MonitorHeartbeat('queue:push'))->handle(app(Heartbeats::class));
        $push = $this->check('queue:push');
        $this->assertSame('ok', $push['status']);
        $this->assertStringStartsWith('Worker active', $push['summary']);
    }

    public function test_a_queue_whose_check_job_waits_too_long_is_reported_as_stopped_or_busy(): void
    {
        DB::table('monitor_heartbeats')->insert([
            'name' => 'queue:push', 'beat_at' => now()->subMinutes(20), 'queued_at' => now()->subMinutes(10),
        ]);
        $push = $this->check('queue:push');
        $this->assertSame('fail', $push['status']);
        $this->assertStringContainsString('No worker has taken a job for 10 min', $push['summary']);

        // Every worker busy on a long job is not the same as no worker at all.
        DB::table('jobs')->insert([
            'queue' => 'push', 'payload' => '{}', 'attempts' => 1, 'reserved_at' => time() - 600, 'available_at' => time() - 600, 'created_at' => time() - 600,
        ]);
        $this->assertSame('warn', $this->check('queue:push')['status']);
        $this->assertStringStartsWith('Busy', $this->check('queue:push')['summary']);
    }

    public function test_usage_over_the_thresholds_is_named_in_the_verdict(): void
    {
        $resources = app(SystemHealth::class)->resources([
            'hostname' => 'x', 'os' => 'Linux', 'cpu_model' => null, 'cores' => 4, 'threads' => 4, 'cpu_percent' => 95.0,
            'memory_total' => 1000, 'memory_used' => 850, 'swap_total' => 0, 'swap_used' => 0,
            'load' => [3.0, 2.0, 1.0], 'uptime' => 86400, 'disk_total' => 100, 'disk_used' => 40,
        ]);

        $this->assertSame('fail', $resources['cpu']['status']);
        $this->assertSame('warn', $resources['memory']['status']);
        $this->assertSame('ok', $resources['disk']['status']);
        $this->assertSame(0.75, $resources['load']['per_thread']);
        $this->assertSame('ok', $resources['load']['status']);
        $this->assertSame('Processor at 95%', $resources['cpu']['problem']);
    }

    // ------------------------------------------------------------------ reading the machine

    public function test_linux_figures_are_read_from_proc(): void
    {
        $root = sys_get_temp_dir().DIRECTORY_SEPARATOR.'proc-test-'.uniqid();
        File::ensureDirectoryExists($root.'/proc');
        File::ensureDirectoryExists($root.'/etc');
        File::put($root.'/proc/meminfo', "MemTotal:        8000000 kB\nMemFree:          500000 kB\nMemAvailable:    2000000 kB\nSwapTotal:       1000000 kB\nSwapFree:         750000 kB\n");
        File::put($root.'/proc/loadavg', "0.50 0.40 0.30 1/200 12345\n");
        File::put($root.'/proc/uptime', "93784.12 180000.00\n");
        File::put($root.'/proc/stat', "cpu  2000 0 1000 7000 0 0 0 0 0 0\ncpu0 1000 0 500 3500 0 0 0 0 0 0\n");
        File::put($root.'/proc/cpuinfo', "processor\t: 0\nmodel name\t: Intel(R) Xeon(R)  CPU\nphysical id\t: 0\ncore id\t\t: 0\n\nprocessor\t: 1\nmodel name\t: Intel(R) Xeon(R)  CPU\nphysical id\t: 0\ncore id\t\t: 0\n");
        File::put($root.'/etc/os-release', "NAME=\"Ubuntu\"\nPRETTY_NAME=\"Ubuntu 24.04.1 LTS\"\n");

        // The previous reading, 15 seconds ago: since then 1000 of 2000 ticks were busy.
        Cache::put('monitor:cpu-times:test-host', ['total' => 8000, 'idle' => 6000, 'at' => microtime(true) - 15], 600);

        try {
            $host = (new HostReader($root, 'Linux'))->read();
        } finally {
            File::deleteDirectory($root);
        }

        $this->assertSame('linux', $host['source']);
        $this->assertSame('Ubuntu 24.04.1 LTS', $host['os']);
        $this->assertSame('Intel(R) Xeon(R) CPU', $host['cpu_model']);
        $this->assertSame(1, $host['cores']);
        $this->assertSame(2, $host['threads']);
        $this->assertSame(50.0, $host['cpu_percent']);
        $this->assertSame(8000000 * 1024, $host['memory_total']);
        $this->assertSame(6000000 * 1024, $host['memory_used'], 'Used is total minus available');
        $this->assertSame(250000 * 1024, $host['swap_used']);
        $this->assertSame([0.5, 0.4, 0.3], $host['load']);
        $this->assertSame(93784, $host['uptime']);
    }

    // ------------------------------------------------------------------ errors

    public function test_logged_errors_are_grouped_and_a_repeat_brings_a_resolved_one_back(): void
    {
        // The same throw site, as in real code: only the order number differs.
        $fail = fn (int $order) => new RuntimeException("Order {$order} could not be saved");
        Log::error('Payment failed', ['exception' => $fail(1234)]);
        Log::error('Payment failed', ['exception' => $fail(98)]);
        Log::warning('Only a warning');
        Log::error('A plain message without an exception');

        $this->assertSame(2, DB::table('error_events')->count());
        $group = DB::table('error_events')->where('type', RuntimeException::class)->first();
        $this->assertSame(2, (int) $group->occurrences, 'Numbers in the message do not split the group');
        $this->assertSame('dashboard', $group->app);
        $this->assertSame('Order 98 could not be saved', $group->message, 'The latest details are kept');
        $this->assertStringNotContainsString(base_path(), (string) $group->file);
        $this->assertNotNull(DB::table('error_events')->where('type', 'Log message')->first());

        DB::table('error_events')->where('id', $group->id)->update(['resolved_at' => now()]);
        Log::error('Payment failed', ['exception' => $fail(5)]);
        $group = DB::table('error_events')->where('id', $group->id)->first();
        $this->assertNull($group->resolved_at);
        $this->assertSame(3, (int) $group->occurrences);
    }

    public function test_recording_never_throws_even_when_the_table_is_missing(): void
    {
        $recorder = new class extends ErrorRecorder
        {
            protected const TABLE = 'no_such_table';
        };

        $recorder->record('error', 'Database is gone', new RuntimeException('x'));
        $this->assertSame(0, DB::table('error_events')->count());
    }

    public function test_the_errors_list_filters_pages_and_resolves(): void
    {
        $this->actingAs($this->superAdmin);
        foreach (range(1, 12) as $i) {
            $this->error(['message' => "Dashboard problem {$i}", 'last_seen_at' => now()->subMinutes($i)]);
        }
        $api = $this->error(['app' => 'api', 'message' => 'Firebase token rejected', 'type' => 'Kreait\\Firebase\\Exception\\MessagingException']);
        $this->error(['message' => 'Old and fixed', 'resolved_at' => now()]);

        $first = $this->getJson('/system-health/errors')->assertOk();
        $first->assertJsonPath('total', 13)->assertJsonPath('pages', 2)->assertJsonCount(10, 'data');
        $this->assertSame('Dashboard problem 1', $first->json('data.0.message'), 'Newest first');

        $this->getJson('/system-health/errors?page=2')->assertJsonCount(3, 'data');
        $this->getJson('/system-health/errors?app=api')->assertJsonPath('total', 1)->assertJsonPath('data.0.type', 'MessagingException');
        $this->getJson('/system-health/errors?q=firebase')->assertJsonPath('total', 1);
        $this->getJson('/system-health/errors?status=resolved')->assertJsonPath('total', 1)->assertJsonPath('data.0.message', 'Old and fixed');
        $this->getJson('/system-health/errors?status=all')->assertJsonPath('total', 14);

        $this->getJson("/system-health/errors/{$api}")->assertOk()->assertJsonPath('message', 'Firebase token rejected');
        $this->postJson("/system-health/errors/{$api}/resolve")->assertJsonPath('resolved', 1);
        $this->getJson('/system-health/errors?app=api')->assertJsonPath('total', 0);
        $this->postJson("/system-health/errors/{$api}/reopen")->assertJsonPath('reopened', 1);

        // "Mark all resolved" for the API leaves the dashboard's errors alone.
        $this->postJson('/system-health/errors/resolve-all', ['app' => 'api'])->assertJsonPath('resolved', 1);
        $this->getJson('/system-health/errors')->assertJsonPath('total', 12);
        $this->postJson('/system-health/errors/resolve-all')->assertJsonPath('resolved', 12);
        $this->getJson('/system-health/errors')->assertJsonPath('total', 0);
        $this->getJson('/system-health/errors/999999')->assertNotFound();
    }

    // ------------------------------------------------------------------ failed jobs

    public function test_failed_jobs_can_be_listed_retried_and_deleted(): void
    {
        $this->actingAs($this->superAdmin);
        // A real job's payload (queued, then moved to failed_jobs as a worker would), so it can be retried.
        $job = function (string $uuid) {
            MonitorHeartbeat::dispatch('queue:files')->onConnection('database')->onQueue('files');
            $queued = DB::table('jobs')->latest('id')->first();
            DB::table('jobs')->where('id', $queued->id)->delete();
            DB::table('failed_jobs')->insert([
                'uuid' => $uuid, 'connection' => 'database', 'queue' => 'files', 'payload' => $queued->payload,
                'exception' => "RuntimeException: Disk full\n#0 trace", 'failed_at' => now(),
            ]);
        };
        $job('aaaaaaaa-0000-0000-0000-000000000001');
        $job('aaaaaaaa-0000-0000-0000-000000000002');
        $job('aaaaaaaa-0000-0000-0000-000000000003');

        $this->getJson('/system-health/failed-jobs')->assertOk()->assertJsonPath('total', 3)
            ->assertJsonPath('data.0.job', 'MonitorHeartbeat')->assertJsonPath('data.0.error', 'RuntimeException: Disk full');

        $this->postJson('/system-health/failed-jobs/aaaaaaaa-0000-0000-0000-000000000001/retry')->assertOk();
        $this->assertSame(1, DB::table('jobs')->where('queue', 'files')->count(), 'Retry puts the job back on its queue');

        $this->deleteJson('/system-health/failed-jobs/aaaaaaaa-0000-0000-0000-000000000002')->assertOk();
        $this->deleteJson('/system-health/failed-jobs/does-not-exist')->assertNotFound();
        $this->assertSame(1, DB::table('failed_jobs')->count());

        $this->postJson('/system-health/failed-jobs/flush')->assertJsonPath('deleted', 1);
        $this->assertSame(0, DB::table('failed_jobs')->count());
    }

    // ------------------------------------------------------------------ history

    public function test_history_averages_samples_per_bucket_for_this_server_only(): void
    {
        $sample = fn (int $minutesAgo, float $cpu, string $host = 'test-host') => DB::table('server_metrics')->insert([
            'host' => $host, 'recorded_at' => now()->subMinutes($minutesAgo)->subSeconds(5), 'cpu_percent' => $cpu,
            'memory_used' => 50, 'memory_total' => 100, 'disk_used' => 20, 'disk_total' => 100, 'queue_waiting' => 2, 'db_connections' => 4,
        ]);
        $sample(3, 10);
        $sample(2, 30);
        $sample(2, 99, 'other-host');
        $sample(90, 80);

        $history = app(Metrics::class)->history('1h');
        $this->assertSame('1h', $history['range']);
        $this->assertCount(2, $history['points'], 'One point per minute in the last hour, other servers left out');
        $this->assertSame(50.0, $history['points'][0]['memory']);
        $this->assertSame(30.0, $history['peaks']['cpu']);
        $this->assertSame(20.0, $history['peaks']['cpu_avg']);

        $this->actingAs($this->superAdmin)->getJson('/system-health/history?range=nonsense')->assertJsonPath('range', '24h');
        $this->assertSame(3, app(Metrics::class)->history('24h')['peaks']['samples']);
    }

    public function test_old_samples_and_errors_are_removed(): void
    {
        DB::table('server_metrics')->insert([
            ['host' => 'test-host', 'recorded_at' => now()->subDays(31)],
            ['host' => 'test-host', 'recorded_at' => now()->subDays(2)],
        ]);
        $this->error(['last_seen_at' => now()->subDays(100)]);
        $this->error(['last_seen_at' => now()->subDays(1)]);

        $this->artisan('monitor:sample --prune')->assertSuccessful();

        $this->assertSame(2, DB::table('server_metrics')->count(), 'The old sample is gone and a new one was recorded');
        $this->assertSame(1, DB::table('error_events')->count());
    }

    // ------------------------------------------------------------------ configuration and formatting

    public function test_risky_production_settings_are_flagged(): void
    {
        $this->app['env'] = 'production';
        config(['app.debug' => true, 'queue.default' => 'sync', 'app.url' => 'http://dashboard.example.com']);

        $titles = collect(app(ConfigAudit::class)->findings())->pluck('title');
        $this->assertSame('Debug mode is on', $titles->first(), 'The most serious finding comes first');
        $this->assertContains('Background jobs run inside the request', $titles);
        $this->assertContains('The dashboard address is not https', $titles);

        $audit = app(ConfigAudit::class);
        $this->assertSame(40 * 1024 * 1024, $audit->bytes('40M'));
        $this->assertSame(2 * 1024 ** 3, $audit->bytes('2G'));
        $this->assertSame(0, $audit->bytes('-1'));
    }

    public function test_durations_and_sizes_read_naturally(): void
    {
        $this->assertSame('45 s', Format::duration(45));
        $this->assertSame('6 min', Format::duration(390));
        $this->assertSame('3 h 20 min', Format::duration(12000));
        $this->assertSame('1 day 2 h', Format::duration(93784));
        $this->assertSame('41 days', Format::duration(41 * 86400 + 7200));
        $this->assertSame('5.1 GB', Format::bytes(5.1 * 1024 ** 3));
        $this->assertSame('512 MB', Format::bytes(512 * 1024 ** 2));
        $this->assertSame('—', Format::bytes(null));
    }
}
