<?php

namespace Database\Seeders;

use App\Models\CustomerOrganization;
use Illuminate\Database\Seeder;

class CustomerOrganizationSeeder extends Seeder
{
    public function run(): void
    {
        $organizations = [
            [
                'organization_name' => 'Abyssinia Trading PLC',
                'contact_email' => 'it@abyssiniatrading.com',
                'contact_phone' => '+251115501122',
                'address' => 'Bole Road, Addis Ababa, Ethiopia',
            ],
            [
                'organization_name' => 'Horizon Logistics Ethiopia',
                'contact_email' => 'support@horizonlogistics.et',
                'contact_phone' => '+251116623344',
                'address' => 'Kazanchis Business District, Addis Ababa, Ethiopia',
            ],
            [
                'organization_name' => 'Blue Nile Tech Solutions',
                'contact_email' => 'ops@blueniletech.com',
                'contact_phone' => '+251114409988',
                'address' => 'Megenagna Square, Addis Ababa, Ethiopia',
            ],
        ];

        foreach ($organizations as $org) {
            CustomerOrganization::updateOrCreate(
                ['organization_name' => $org['organization_name']],
                [
                    'contact_email' => $org['contact_email'],
                    'contact_phone' => $org['contact_phone'],
                    'address' => $org['address'],
                    'is_active' => true,
                ]
            );
        }
    }
}
