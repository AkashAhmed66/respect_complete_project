<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Minimal demo data: enough to log into the dashboard and the mobile app and
 * see every feature once. All passwords are dev-only (see CREDENTIALS.md).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            OrganisationSeeder::class,
            UserSeeder::class,
            ContentSeeder::class,
            WorkerActivitySeeder::class,
        ]);
    }
}
