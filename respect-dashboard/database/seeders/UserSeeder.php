<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $admin = Hash::make('Admin@12345');
        $worker = Hash::make('Worker@12345');

        $base = ['created_at' => $now, 'updated_at' => $now, 'email_verified_at' => $now, 'imageUrl' => 'user.jpg', 'countryCode' => '880'];

        $users = [
            // Super Admin sees every factory in the dashboard.
            $base + ['id' => 1, 'name' => 'Super Admin', 'email' => 'superadmin@respect.test', 'password' => $admin, 'phone' => '01700000001', 'roleId' => 1, 'factory_id' => 0, 'factories' => '1,2'],
            // Factory Admin manages Demo Garments Ltd only.
            $base + ['id' => 2, 'name' => 'Factory Admin', 'email' => 'admin@respect.test', 'password' => $admin, 'phone' => '01700000002', 'roleId' => 2, 'factory_id' => 1, 'factory_name' => 'Demo Garments Ltd', 'designation' => 'HR Manager', 'department' => 'HR'],
            // Brand visitor: read-only dashboard access to the listed factories.
            $base + ['id' => 3, 'name' => 'Brand Visitor', 'email' => 'brand@respect.test', 'password' => $admin, 'phone' => '01700000004', 'roleId' => 4, 'factory_id' => 1, 'factories' => '1,2'],
            // Workers sign in on the mobile app with their phone number.
            $base + ['id' => 4, 'name' => 'Demo Worker', 'email' => 'worker@respect.test', 'password' => $worker, 'phone' => '01700000003', 'roleId' => 3, 'factory_id' => 1, 'factory_name' => 'Demo Garments Ltd', 'designation' => 'Operator', 'companyId' => 'DG-0001', 'department' => 'Production', 'section' => 'Sewing', 'gender' => 'female'],
            $base + ['id' => 5, 'name' => 'Second Worker', 'email' => 'worker2@respect.test', 'password' => $worker, 'phone' => '01700000005', 'roleId' => 3, 'factory_id' => 1, 'factory_name' => 'Demo Garments Ltd', 'designation' => 'Quality Inspector', 'companyId' => 'DG-0002', 'department' => 'Quality', 'gender' => 'male'],
        ];

        // One insert per row: the rows have different columns.
        foreach ($users as $user) {
            DB::table('users')->insert($user);
        }
    }
}
