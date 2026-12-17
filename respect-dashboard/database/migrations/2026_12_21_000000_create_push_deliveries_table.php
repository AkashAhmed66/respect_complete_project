<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per published item that was pushed to workers' phones: how many devices it was meant for and how many
 * Firebase accepted. It answers "did everyone get it?" without reading the log files.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('push_deliveries', function (Blueprint $table) {
            $table->id();
            $table->string('screen', 60);
            $table->unsignedBigInteger('item_id')->nullable();
            $table->unsignedBigInteger('factory_id')->nullable()->index();
            $table->unsignedInteger('recipients')->default(0);
            $table->unsignedInteger('sent')->default(0);
            $table->unsignedInteger('failed')->default(0);
            $table->unsignedInteger('pruned')->default(0);
            $table->boolean('shortened')->default(false);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['screen', 'item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_deliveries');
    }
};
