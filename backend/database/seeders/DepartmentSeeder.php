<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            ['name' => 'IT Infrastructure', 'description' => 'Network, servers, endpoints, and technical support operations.'],
            ['name' => 'Software & Applications', 'description' => 'Enterprise business apps, ERP, and internal software systems.'],
            ['name' => 'Human Resources', 'description' => 'People operations, onboarding, and employee support.'],
            ['name' => 'Finance & Accounting', 'description' => 'Billing, procurement, payroll, and financial reporting.'],
            ['name' => 'Operations', 'description' => 'Daily business operations and field logistics.'],
        ];

        foreach ($departments as $department) {
            Department::updateOrCreate(
                ['name' => $department['name']],
                ['description' => $department['description'], 'is_active' => true]
            );
        }
    }
}
