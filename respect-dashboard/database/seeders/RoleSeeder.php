<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('roles')->insert([
            ['roleId' => 1, 'roleName' => 'Super Admin'],
            ['roleId' => 2, 'roleName' => 'Factory Admin'],
            ['roleId' => 3, 'roleName' => 'Employee'],
            ['roleId' => 4, 'roleName' => 'Visitor'],
        ]);
    }
}
