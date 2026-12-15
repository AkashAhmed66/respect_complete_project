<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Dashboard users who can work in several factories (super admins, brands)
 * pick one on the factory chooser. That state used to be stored in
 * `users.section` (`1` = choosing), which is really the employee's section.
 * It now has its own column.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_choosing_factory')->default(false)->after('factories');
        });

        DB::table('users')
            ->whereIn('roleId', [1, 2, 4])
            ->where('section', '1')
            ->update(['is_choosing_factory' => true, 'section' => null]);
    }

    public function down(): void
    {
        DB::table('users')->where('is_choosing_factory', true)->update(['section' => '1']);

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_choosing_factory');
        });
    }
};
