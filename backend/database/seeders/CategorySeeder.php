<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Network', 'description' => 'LAN, switches, routers, VPN, and firewall connectivity issues.'],
            ['name' => 'Internet', 'description' => 'ISP outage, slow bandwidth, DNS, and Wi-Fi access issues.'],
            ['name' => 'Hardware', 'description' => 'Desktops, laptops, UPS, RAM/SSD upgrades, and physical repairs.'],
            ['name' => 'Software', 'description' => 'OS errors, business software installation, licenses, and bugs.'],
            ['name' => 'Printer', 'description' => 'Office/network printer setup, driver errors, and paper/toner faults.'],
            ['name' => 'Email & Account', 'description' => 'Corporate email sync, password resets, MFA, and access permissions.'],
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(
                ['name' => $category['name']],
                ['description' => $category['description'], 'is_active' => true]
            );
        }
    }
}
