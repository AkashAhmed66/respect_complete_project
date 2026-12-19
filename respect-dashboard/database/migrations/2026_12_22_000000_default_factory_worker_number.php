<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Factories no longer carry a hand-typed head count: the dashboard counts the real workers of each factory.
 * The column stays (the API and old reports may still name it) but is optional now, so a factory can be created
 * without it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('factorys', function (Blueprint $table) {
            $table->integer('number_of_workers')->default(0)->change();
        });
    }

    public function down(): void
    {
        Schema::table('factorys', function (Blueprint $table) {
            $table->integer('number_of_workers')->change();
        });
    }
};
