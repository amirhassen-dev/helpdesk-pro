<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            ['name' => 'IT', 'description' => 'Information technology infrastructure, network, and technical operations.'],
            ['name' => 'Finance', 'description' => 'Billing, procurement, payroll, and financial operations.'],
            ['name' => 'Human Resources', 'description' => 'People operations, onboarding, and employee administration.'],
            ['name' => 'Administration', 'description' => 'Executive management, facilities, and corporate services.'],
        ];

        $itDepartment = null;
        foreach ($departments as $deptData) {
            $dept = Department::updateOrCreate(
                ['name' => $deptData['name']],
                [
                    'description' => $deptData['description'],
                    'is_active' => true,
                ]
            );
            if ($dept->name === 'IT') {
                $itDepartment = $dept;
            }
        }

        $categories = [
            ['name' => 'Hardware', 'description' => 'Desktops, laptops, UPS, peripherals, and physical repairs.'],
            ['name' => 'Software', 'description' => 'OS errors, business software installation, licenses, and bugs.'],
            ['name' => 'Network', 'description' => 'LAN, switches, routers, VPN, and firewall connectivity issues.'],
            ['name' => 'Internet', 'description' => 'ISP outage, slow bandwidth, DNS, and Wi-Fi access issues.'],
            ['name' => 'Printer', 'description' => 'Office/network printer setup, driver errors, and paper/toner faults.'],
            ['name' => 'Account & Email', 'description' => 'Corporate email sync, password resets, MFA, and access permissions.'],
            ['name' => 'Other', 'description' => 'General IT inquiries and uncategorized technical assistance requests.'],
        ];

        foreach ($categories as $catData) {
            Category::updateOrCreate(
                ['name' => $catData['name']],
                [
                    'description' => $catData['description'],
                    'is_active' => true,
                ]
            );
        }

        User::updateOrCreate(
            ['email' => 'admin@helpdesk.com'],
            [
                'name' => 'System Admin',
                'password' => Hash::make('Admin@12345'),
                'phone' => '+251911000001',
                'role' => 'admin',
                'user_type' => 'internal',
                'department_id' => $itDepartment?->id,
                'customer_organization_id' => null,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
    }
}
