<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per Excel download or upload that a queue worker runs for someone. The page polls it to show a progress bar,
 * and the finished file is fetched through it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('background_tasks', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('factory_id')->nullable();
            $table->string('type', 10);                 // export | import
            $table->string('kind', 60);                 // employees.export, grievances.export, employees.import ...
            $table->string('title', 255);               // "Employees of Demo Garments Ltd"
            $table->string('status', 12)->default('queued')->index();   // queued | processing | completed | failed
            $table->string('stage', 255)->nullable();   // what the worker is doing right now, in words
            $table->unsignedTinyInteger('progress')->default(0);        // 0-100
            $table->unsignedInteger('processed_rows')->default(0);
            $table->unsignedInteger('total_rows')->nullable();
            $table->string('fingerprint', 40)->nullable();              // identical requests still running are reused
            $table->longText('payload')->nullable();    // what the worker needs; cleared when it is done
            $table->text('result')->nullable();         // summary, or the problems found in an uploaded file (json)
            $table->string('output_path', 500)->nullable();
            $table->string('download_name', 255)->nullable();
            $table->text('error')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamp('dismissed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'dismissed_at', 'created_at']);
            $table->index(['user_id', 'fingerprint']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('background_tasks');
    }
};
