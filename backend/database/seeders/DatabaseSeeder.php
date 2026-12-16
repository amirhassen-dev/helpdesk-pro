<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed only clean production-ready master data (no demo tickets/users/payments).
     */
    public function run(): void
    {
        $this->call([
            MasterDataSeeder::class,
        ]);
    }
}
