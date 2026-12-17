<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Satisfaction survey questions may have up to ten options (five by default). Answers keep
 * storing the option number, so existing answers and the five original columns are unchanged.
 */
return new class extends Migration
{
    private const NEW_OPTIONS = ['option6', 'option7', 'option8', 'option9', 'option10'];

    public function up(): void
    {
        Schema::table('happy_questions', function (Blueprint $table) {
            $after = 'option5';
            foreach (self::NEW_OPTIONS as $option) {
                $table->string($option)->nullable()->after($after);
                $after = $option;
            }
        });
    }

    public function down(): void
    {
        Schema::table('happy_questions', function (Blueprint $table) {
            $table->dropColumn(self::NEW_OPTIONS);
        });
    }
};
