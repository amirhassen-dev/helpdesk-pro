<?php

namespace Database\Seeders;

use App\Models\AgentProfile;
use App\Models\Category;
use App\Models\CustomerOrganization;
use App\Models\Department;
use App\Models\ServiceLocation;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $itDept = Department::where('name', 'IT Infrastructure')->first();
        $financeDept = Department::where('name', 'Finance & Accounting')->first();
        $abyssiniaOrg = CustomerOrganization::where('organization_name', 'Abyssinia Trading PLC')->first();

        User::updateOrCreate(
            ['email' => 'admin@helpdesk.local'],
            [
                'name' => 'System Administrator',
                'password' => Hash::make('password'),
                'phone' => '+251911000001',
                'role' => 'admin',
                'user_type' => 'internal',
                'department_id' => $itDept?->id,
                'customer_organization_id' => null,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $agents = [
            [
                'name' => 'Dawit Bekele',
                'email' => 'dawit.net@helpdesk.local',
                'phone' => '+251911000101',
                'specialization_title' => 'Network Technician',
                'skill_level' => 'senior',
                'max_active_tickets' => 6,
                'categories' => ['Network', 'Internet'],
            ],
            [
                'name' => 'Sara Tadesse',
                'email' => 'sara.hw@helpdesk.local',
                'phone' => '+251911000102',
                'specialization_title' => 'Hardware & Printer Specialist',
                'skill_level' => 'mid',
                'max_active_tickets' => 5,
                'categories' => ['Hardware', 'Printer'],
            ],
            [
                'name' => 'Abel Girma',
                'email' => 'abel.sw@helpdesk.local',
                'phone' => '+251911000103',
                'specialization_title' => 'Software & Account Support',
                'skill_level' => 'junior',
                'max_active_tickets' => 4,
                'categories' => ['Software', 'Email & Account'],
            ],
        ];

        foreach ($agents as $agentData) {
            $agent = User::updateOrCreate(
                ['email' => $agentData['email']],
                [
                    'name' => $agentData['name'],
                    'password' => Hash::make('password'),
                    'phone' => $agentData['phone'],
                    'role' => 'agent',
                    'user_type' => 'internal',
                    'department_id' => $itDept?->id,
                    'customer_organization_id' => null,
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );

            AgentProfile::updateOrCreate(
                ['user_id' => $agent->id],
                [
                    'specialization_title' => $agentData['specialization_title'],
                    'skill_level' => $agentData['skill_level'],
                    'max_active_tickets' => $agentData['max_active_tickets'],
                    'is_available' => true,
                ]
            );

            $categoryIds = Category::whereIn('name', $agentData['categories'])->pluck('id')->all();
            $agent->categories()->sync($categoryIds);
        }

        // Internal employee requester
        User::updateOrCreate(
            ['email' => 'employee@helpdesk.local'],
            [
                'name' => 'Mekdes Alemu',
                'password' => Hash::make('password'),
                'phone' => '+251911000201',
                'role' => 'requester',
                'user_type' => 'internal',
                'department_id' => $financeDept?->id,
                'customer_organization_id' => null,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        // External individual customer + physical service location
        $individual = User::updateOrCreate(
            ['email' => 'individual@customer.local'],
            [
                'name' => 'Yohannes Kebede',
                'password' => Hash::make('password'),
                'phone' => '+251911000301',
                'role' => 'requester',
                'user_type' => 'external',
                'department_id' => null,
                'customer_organization_id' => null,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        ServiceLocation::firstOrCreate(
            ['user_id' => $individual->id, 'city' => 'Addis Ababa', 'house_number' => 'B-412'],
            [
                'sub_city' => 'Bole',
                'woreda' => '03',
                'address' => 'Near Edna Mall, Bole Medhanialem, Addis Ababa',
                'additional_information' => '4th floor office suite 412',
            ]
        );

        // External corporate customer + physical service location
        $companyUser = User::updateOrCreate(
            ['email' => 'company@abyssinia.local'],
            [
                'name' => 'Hanna Tesfaye',
                'password' => Hash::make('password'),
                'phone' => '+251911000302',
                'role' => 'requester',
                'user_type' => 'external',
                'department_id' => null,
                'customer_organization_id' => $abyssiniaOrg?->id,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        ServiceLocation::firstOrCreate(
            ['user_id' => $companyUser->id, 'city' => 'Addis Ababa', 'house_number' => 'HQ-18'],
            [
                'sub_city' => 'Kirkos',
                'woreda' => '02',
                'address' => 'Abyssinia Plaza, Olympia Area, Addis Ababa',
                'additional_information' => 'Main server & accounting office, 2nd floor',
            ]
        );
    }
}
