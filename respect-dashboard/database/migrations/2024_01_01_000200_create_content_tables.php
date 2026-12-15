<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Content published by the dashboard and read by the mobile API:
 * notices, tips (+categories), trainings, quizzes (surveys + questions)
 * and happiness surveys.
 *
 * `departments` columns hold a comma separated list of the departments the row is
 * published to ("Production, HR"); `factory_id` scopes the row (0 = every factory).
 * `questions.answer` is the 1-based index of the correct option.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notices', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('title', 1000);
            $table->string('description', 4000);
            $table->dateTime('date');
            $table->string('imageUrl', 500)->default('notice.jpg');
            $table->string('author');
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->bigInteger('factory_id')->nullable();
            $table->string('departments', 1000)->nullable();

            $table->index('factory_id', 'fi');
            $table->index(['factory_id', 'date', 'id'], 'notices_feed_index');
        });

        Schema::create('tipscategories', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('category');
            $table->string('logoUrl');
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('tips', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('title', 1000);
            $table->string('description', 4000);
            $table->dateTime('date');
            $table->string('imageUrl')->default('tips.jpg');
            $table->string('author');
            $table->integer('categoryId')->nullable();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->bigInteger('factory_id')->nullable();
            $table->string('departments', 1000)->nullable();
            $table->string('link', 1000)->nullable();

            $table->index('factory_id', 'fi');
            $table->index(['factory_id', 'date', 'id'], 'tips_feed_index');
            $table->foreign('categoryId', 'FK_434a82ce8f516d4135d9f9fc554')->references('id')->on('tipscategories');
        });

        Schema::create('trainings', function (Blueprint $table) {
            $table->id();
            $table->string('title', 1000);
            $table->string('description', 4000);
            $table->string('imageUrl')->default('training.jpg');
            $table->timestamps();
            $table->integer('factory_id')->nullable()->index('fi');
            $table->dateTime('date')->nullable();
            $table->string('author', 200)->nullable();
            $table->string('departments', 1000)->nullable();
            $table->string('link', 2000)->nullable();

            $table->index(['factory_id', 'date', 'id'], 'trainings_feed_index');
        });

        Schema::create('surveys', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('title', 1000);
            $table->dateTime('date');
            $table->string('imageUrl')->default('survey.jpg');
            $table->string('author');
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->bigInteger('factory_id')->nullable();
            $table->dateTime('endDate')->nullable();
            $table->string('departments', 1000)->nullable();

            $table->index('factory_id', 'fi');
            $table->index(['factory_id', 'date', 'id'], 'surveys_feed_index');
        });

        Schema::create('questions', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('questions', 1000);
            $table->string('option1');
            $table->string('option2');
            $table->string('option3')->nullable();
            $table->string('option4')->nullable();
            $table->integer('surveyId')->nullable();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->timestamp('created_at')->nullable();
            $table->integer('answer')->nullable();

            $table->foreign('surveyId', 'FK_8eee23e5ccebd4025ecaccda1b2')->references('id')->on('surveys');
        });

        Schema::create('happiness', function (Blueprint $table) {
            $table->integer('id', true);
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->integer('factory_id')->nullable();
            $table->string('title', 500)->nullable();
            $table->dateTime('date')->nullable();
            $table->dateTime('endDate')->nullable();
            $table->string('departments', 1000)->nullable();
            $table->string('imageUrl', 1000)->nullable()->default('happinesss.jpg');
            $table->string('category', 1000)->nullable();

            $table->index('factory_id', 'fi');
            $table->index(['factory_id', 'date', 'id'], 'happiness_feed_index');
        });

        Schema::create('happy_questions', function (Blueprint $table) {
            $table->id();
            $table->string('questions', 1000);
            $table->string('option1');
            $table->string('option2');
            $table->string('option3')->nullable();
            $table->string('option4')->nullable();
            $table->string('option5')->nullable();
            $table->integer('happy_id');
            $table->timestamps();
            $table->string('category', 1000)->nullable();

            $table->foreign('happy_id', 'fk_parent_child')->references('id')->on('happiness');
        });
    }

    public function down(): void
    {
        foreach (['happy_questions', 'happiness', 'questions', 'surveys', 'trainings', 'tips', 'tipscategories', 'notices'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
