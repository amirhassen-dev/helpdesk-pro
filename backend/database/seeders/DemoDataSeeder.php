<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Optional demo data seeder for development showcase only (not called by DatabaseSeeder).
     */
    public function run(): void
    {
        $this->call([
            DepartmentSeeder::class,
            CustomerOrganizationSeeder::class,
            CategorySeeder::class,
            UserSeeder::class,
            SampleWorkflowSeeder::class,
        ]);
    }
}
