<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The factory form always had a picture field, but there was nowhere to keep it. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('factorys', function (Blueprint $table) {
            $table->string('imageUrl', 255)->nullable()->after('location');
        });
    }

    public function down(): void
    {
        Schema::table('factorys', function (Blueprint $table) {
            $table->dropColumn('imageUrl');
        });
    }
};
