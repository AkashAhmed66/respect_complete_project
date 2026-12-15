<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Data written by workers through the mobile API: quiz / happiness answers,
 * grievance tickets with their chat, and notification bookkeeping.
 *
 * Ids are plain integers (no foreign keys) except where the live schema had
 * them, so worker data survives content being removed from the dashboard.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('survey_responses', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
            $table->integer('user_id')->nullable()->index('ui');
            $table->integer('factory_id')->nullable()->index('fi');
            $table->integer('question_id')->nullable()->index('qi');
            $table->integer('survey_id')->nullable()->index('si');
            $table->integer('answer')->nullable();

            $table->index(['user_id', 'survey_id'], 'survey_responses_user_survey_index');
        });

        Schema::create('happiness_responses', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
            $table->integer('user_id')->nullable();
            $table->mediumText('detail')->nullable();
            $table->integer('factory_id')->nullable()->index('fi');
            $table->integer('survey_id')->nullable()->index('si');
            $table->integer('answer')->nullable();
            $table->integer('question_id')->nullable();

            $table->index(['user_id', 'survey_id'], 'happiness_responses_user_survey_index');
        });

        Schema::create('tickets', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('topic');
            $table->string('title', 1000);
            $table->string('details', 4000);
            $table->string('imageUrl')->default('ticket.jpg');
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->bigInteger('factory_id')->nullable()->index('fi');
            $table->string('status', 100)->nullable();
            $table->integer('user_id')->nullable()->index('ui');
            $table->integer('anonymus')->nullable();
            $table->string('ticket_number', 10)->nullable();

            $table->index(['user_id', 'id'], 'tickets_user_index');
        });

        Schema::create('ticket_responses', function (Blueprint $table) {
            $table->id();
            $table->string('from');
            $table->string('response', 1000);
            $table->dateTime('time')->useCurrent();
            $table->integer('ticket_id')->index('ti');
            $table->unsignedBigInteger('reply_to_id')->nullable();
            $table->timestamps();
            $table->timestamp('edited_at')->nullable();
            $table->boolean('is_deleted')->default(false);

            $table->index(['ticket_id', 'id'], 'ticket_responses_ticket_index');
        });

        Schema::create('notification_queues', function (Blueprint $table) {
            $table->id();
            $table->string('type');
            $table->integer('not_id')->index('ni');
            $table->timestamps();
            $table->integer('user_id')->nullable()->index('ui');

            $table->unique(['type', 'not_id', 'user_id'], 'notification_queues_unique');
        });

        Schema::create('notification_counts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('factory_id')->index('fi');
            $table->integer('notice_count')->default(0);
            $table->integer('tips_count')->default(0);
            $table->integer('quiz_count')->default(0);
            $table->integer('survey_count')->default(0);
            $table->integer('ticket_count')->default(0);
            $table->integer('training_count')->default(0);
            $table->integer('more_count')->default(0);
            $table->timestamps();

            $table->unique('user_id', 'notification_counts_user_unique');
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        foreach (['notification_counts', 'notification_queues', 'ticket_responses', 'tickets', 'happiness_responses', 'survey_responses'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
