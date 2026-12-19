<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pushes are sent by queue workers in chunks of devices, so a delivery is no longer finished when its row is written:
 * the row says how many chunks there are, how many are done, and when the last one finished.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('push_deliveries', function (Blueprint $table) {
            $table->string('status', 12)->default('completed')->after('screen');   // sending | completed
            $table->unsignedInteger('chunks_total')->nullable()->after('shortened');
            $table->unsignedInteger('chunks_done')->default(0)->after('chunks_total');
            $table->timestamp('finished_at')->nullable()->after('created_at');
        });
    }

    public function down(): void
    {
        Schema::table('push_deliveries', function (Blueprint $table) {
            $table->dropColumn(['status', 'chunks_total', 'chunks_done', 'finished_at']);
        });
    }
};
