<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Roles, factories, departments, sections, brands and users.
 *
 * Legacy names are kept on purpose because both the dashboard and the API
 * query them: `factorys`, `suspand`, `roleId`, `factory_id`, ...
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->integer('roleId')->primary();
            $table->string('roleName', 100)->nullable();
        });

        Schema::create('factorys', function (Blueprint $table) {
            $table->id();
            $table->string('name', 500);
            $table->string('location', 500);
            $table->integer('number_of_workers');
            $table->timestamps();
            $table->integer('suspand')->nullable()->default(0);
            $table->string('time_zone', 100)->nullable();
            $table->string('ticketAccess', 5)->nullable();
        });

        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name', 500);
            $table->timestamps();
            $table->integer('factoryId')->nullable()->index('fi');
        });

        Schema::create('sections', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
            $table->bigInteger('departmentId')->nullable();
        });

        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('factories');
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('remember_token', 1000)->nullable();
            $table->timestamps();
            $table->string('countryCode', 4)->nullable();
            $table->string('phone', 15)->nullable()->index('users_phone_index');
            $table->bigInteger('factory_id')->nullable()->index('fi');
            $table->string('imageUrl', 200)->nullable()->default('user.jpg');
            $table->string('factory_name', 1000)->nullable();
            $table->integer('roleId')->nullable();
            $table->string('designation', 100)->nullable();
            $table->string('companyId', 100)->nullable();
            $table->string('department', 100)->nullable();
            $table->string('section', 100)->nullable();
            $table->string('gender', 10)->nullable();
            $table->string('factories', 1000)->nullable();

            $table->foreign('roleId', 'fkroleId')->references('roleId')->on('roles');
        });
    }

    public function down(): void
    {
        foreach (['users', 'brands', 'sections', 'departments', 'factorys', 'roles'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
