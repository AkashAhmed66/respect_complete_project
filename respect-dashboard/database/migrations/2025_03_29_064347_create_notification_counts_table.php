<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('notification_counts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('factory_id');
            $table->integer('notice_count')->default(0);
            $table->integer('tips_count')->default(0);
            $table->integer('quiz_count')->default(0);
            $table->integer('survey_count')->default(0);
            $table->integer('ticket_count')->default(0);
            $table->integer('training_count')->default(0);
            $table->integer('more_count')->default(0);
            $table->timestamps();
        });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notification_counts');
    }
};
