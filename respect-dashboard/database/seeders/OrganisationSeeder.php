<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OrganisationSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        DB::table('factorys')->insert([
            ['id' => 1, 'name' => 'Demo Garments Ltd', 'location' => 'Gazipur, Dhaka', 'number_of_workers' => 500, 'suspand' => 0, 'time_zone' => 'Asia/Dhaka', 'ticketAccess' => '1', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'name' => 'Sample Textiles Ltd', 'location' => 'Chittagong', 'number_of_workers' => 300, 'suspand' => 0, 'time_zone' => 'Asia/Dhaka', 'ticketAccess' => '1', 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('departments')->insert([
            ['id' => 1, 'name' => 'Production', 'factoryId' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'name' => 'Quality', 'factoryId' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 3, 'name' => 'HR', 'factoryId' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 4, 'name' => 'Production', 'factoryId' => 2, 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('sections')->insert([
            ['id' => 1, 'name' => 'Sewing', 'departmentId' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'name' => 'Cutting', 'departmentId' => 1, 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('brands')->insert([
            ['id' => 1, 'name' => 'Demo Brand', 'email' => 'brand@respect.test', 'factories' => '1,2', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }
}
