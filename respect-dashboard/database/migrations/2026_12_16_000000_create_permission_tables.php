<?php

use App\Support\Authorization\PermissionSynchronizer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dynamic role & permission management.
 *
 * `roles` keeps its legacy shape (`roleId`, `roleName`) because the mobile API
 * reads `users.roleId`; it only gains descriptive columns. Permissions are
 * granted to roles through `permission_role`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->string('slug', 100)->nullable()->unique()->after('roleName');
            $table->string('description')->nullable()->after('slug');
            $table->boolean('is_system')->default(false)->after('description');
            $table->timestamps();
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('group', 100);
            $table->string('label');
            $table->timestamps();
        });

        Schema::create('permission_role', function (Blueprint $table) {
            $table->integer('role_id');
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();

            $table->primary(['role_id', 'permission_id']);
            $table->foreign('role_id')->references('roleId')->on('roles')->cascadeOnDelete();
        });

        // Existing databases already have their roles: give them the catalogue
        // and the default grants straight away.
        app(PermissionSynchronizer::class)->sync();
    }

    public function down(): void
    {
        Schema::dropIfExists('permission_role');
        Schema::dropIfExists('permissions');

        Schema::table('roles', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn(['slug', 'description', 'is_system', 'created_at', 'updated_at']);
        });
    }
};
