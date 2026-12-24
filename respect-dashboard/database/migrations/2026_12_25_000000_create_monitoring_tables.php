<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tables behind the System health page:
 *  - server_metrics: one row per server per minute (monitor:sample), kept 30 days, for the usage charts.
 *  - monitor_heartbeats: when the scheduler last ran and when each queue's workers last took a check job.
 *  - error_events: errors logged by the dashboard and the API, grouped (one row per kind of error, with a count).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('server_metrics', function (Blueprint $table) {
            $table->id();
            $table->string('host', 100);
            $table->timestamp('recorded_at')->useCurrent();
            $table->decimal('cpu_percent', 5, 1)->nullable();
            $table->unsignedBigInteger('memory_used')->nullable();
            $table->unsignedBigInteger('memory_total')->nullable();
            $table->unsignedBigInteger('swap_used')->nullable();
            $table->unsignedBigInteger('swap_total')->nullable();
            $table->unsignedBigInteger('disk_used')->nullable();
            $table->unsignedBigInteger('disk_total')->nullable();
            $table->decimal('load_1', 6, 2)->nullable();
            $table->decimal('load_5', 6, 2)->nullable();
            $table->decimal('load_15', 6, 2)->nullable();
            $table->unsignedInteger('db_connections')->nullable();
            $table->unsignedInteger('queue_waiting')->nullable();
            $table->unsignedInteger('failed_jobs')->nullable();

            $table->index(['host', 'recorded_at']);
            $table->index('recorded_at');
        });

        Schema::create('monitor_heartbeats', function (Blueprint $table) {
            $table->string('name', 60)->primary();
            $table->string('host', 100)->nullable();
            $table->timestamp('beat_at')->nullable();
            $table->timestamp('queued_at')->nullable();
        });

        Schema::create('error_events', function (Blueprint $table) {
            $table->id();
            $table->string('app', 20);
            $table->char('fingerprint', 40);
            $table->string('level', 20);
            $table->string('type', 255);
            $table->text('message');
            $table->string('file', 500)->nullable();
            $table->unsignedInteger('line')->nullable();
            $table->string('url', 1000)->nullable();
            $table->string('method', 10)->nullable();
            $table->string('request_id', 64)->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->mediumText('trace')->nullable();
            $table->unsignedInteger('occurrences')->default(1);
            $table->timestamp('first_seen_at')->useCurrent();
            $table->timestamp('last_seen_at')->useCurrent();
            $table->timestamp('resolved_at')->nullable();

            $table->unique(['app', 'fingerprint']);
            $table->index('last_seen_at');
            $table->index('resolved_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('error_events');
        Schema::dropIfExists('monitor_heartbeats');
        Schema::dropIfExists('server_metrics');
    }
};
