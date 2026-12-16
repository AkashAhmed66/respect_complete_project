<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Content saved without a picture gets the type's default picture, the same one the dashboard saves for new
 * content (and the column default). Rows that ended up with an empty value, for example from an older version,
 * otherwise show a broken picture in app versions that load `images/<imageUrl>` as is.
 */
return new class extends Migration
{
    private const DEFAULTS = [
        'notices' => 'notice.jpg',
        'tips' => 'tips.jpg',
        'trainings' => 'training.jpg',
        'surveys' => 'survey.jpg',
        'happiness' => 'happinesss.jpg',
    ];

    public function up(): void
    {
        foreach (self::DEFAULTS as $table => $image) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            DB::table($table)
                ->where(fn ($query) => $query->whereNull('imageUrl')->orWhere('imageUrl', ''))
                ->update(['imageUrl' => $image]);
        }
    }

    /** Nothing to undo: the filled-in rows cannot be told apart from ones saved with the default. */
    public function down(): void {}
};
