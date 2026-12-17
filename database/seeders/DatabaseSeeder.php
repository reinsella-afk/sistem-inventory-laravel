<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            MasterDataSeeder::class,
            DashboardDemoSeeder::class,
            Phase3DemoSeeder::class,
            Phase4DemoSeeder::class,
        ]);
    }
}
