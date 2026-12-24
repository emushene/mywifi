<?php

namespace Database\Seeders;

use App\Models\Location;
use App\Models\Organization;
use Illuminate\Database\Seeder;

class OrganizationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $organization = Organization::firstOrCreate(
            ['is_platform' => true],
            [
                'name' => 'SwordTech Operations',
                'is_active' => true,
            ]
        );

        Location::whereNull('organization_id')
            ->update(['organization_id' => $organization->id]);
    }
}
