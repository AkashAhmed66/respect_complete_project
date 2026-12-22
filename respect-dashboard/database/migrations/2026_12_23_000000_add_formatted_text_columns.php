<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Notices, tips, trainings and grievances can be written with formatting (headings, bold, lists, colours, links).
 * The formatted text is kept next to the plain column, which stays what it always was: the same text without
 * formatting. Lists, searches, exports, push notifications and older app versions keep reading the plain column;
 * the new app reads the formatted one.
 */
return new class extends Migration
{
    private const COLUMNS = [
        'notices' => 'description_html',
        'tips' => 'description_html',
        'trainings' => 'description_html',
        'tickets' => 'details_html',
    ];

    public function up(): void
    {
        foreach (self::COLUMNS as $table => $column) {
            if (! Schema::hasColumn($table, $column)) {
                Schema::table($table, fn (Blueprint $blueprint) => $blueprint->mediumText($column)->nullable());
            }
        }
    }

    public function down(): void
    {
        foreach (self::COLUMNS as $table => $column) {
            if (Schema::hasColumn($table, $column)) {
                Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropColumn($column));
            }
        }
    }
};
