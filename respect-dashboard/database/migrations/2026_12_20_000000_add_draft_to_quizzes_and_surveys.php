<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Quizzes and satisfaction surveys start as drafts: workers see nothing and nobody is notified until the
 * admin publishes them (after adding the questions). Everything that already exists stays live.
 */
return new class extends Migration
{
    private const TABLES = ['surveys', 'happiness'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            if (Schema::hasTable($table) && ! Schema::hasColumn($table, 'draft')) {
                Schema::table($table, function (Blueprint $table) {
                    $table->boolean('draft')->default(false);
                });
            }
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            if (Schema::hasColumn($table, 'draft')) {
                Schema::table($table, fn (Blueprint $table) => $table->dropColumn('draft'));
            }
        }
    }
};
