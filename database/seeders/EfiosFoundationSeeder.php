<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class EfiosFoundationSeeder extends Seeder
{
    public function run(): void
    {
        $rootOrg = Organization::query()->updateOrCreate(
            ['slug' => config('efios.public_organization_slug', 'edenville-constructions')],
            [
                'name' => config('efios.site_name', 'Edenville Constructions Limited'),
                'status' => Organization::STATUS_ACTIVE,
                'is_public_default' => true,
            ]
        );

        $owner = User::query()->updateOrCreate(
            ['email' => 'admin@edenville.co.ke'],
            [
                'name' => 'Edenville Principal Admin',
                'role' => User::ROLE_ADMIN,
                'password' => Hash::make('EdenvilleAdmin123!'),
                'is_active' => true,
                'session_version' => 1,
                'failed_login_attempts' => 0,
                'locked_until' => null,
                'email_verified_at' => now(),
            ]
        );

        OrganizationMembership::query()->updateOrCreate(
            [
                'organization_id' => $rootOrg->id,
                'user_id' => $owner->id,
            ],
            [
                'organization_role' => OrganizationMembership::ROLE_OWNER,
                'is_active' => true,
                'granted_by' => $owner->id,
            ]
        );

        $starterClient = Client::query()->updateOrCreate(
            [
                'organization_id' => $rootOrg->id,
                'slug' => 'nairobi-commercial-trust',
            ],
            [
                'name' => 'Nairobi Commercial Development Trust',
                'contact_email' => 'projects@nct.example.ke',
                'country_code' => 'KE',
                'status' => 'ACTIVE',
            ]
        );

        Project::query()->updateOrCreate(
            [
                'organization_id' => $rootOrg->id,
                'code' => 'EDV-2026-001',
            ],
            [
                'client_id' => $starterClient->id,
                'name' => 'Upper Hill Structural & MEP Upgrade',
                'status' => 'ACTIVE',
                'country_code' => 'KE',
                'location' => 'Upper Hill, Nairobi',
                'summary' => 'Baseline commercial civil, structural steel, and MEP infrastructure package.',
            ]
        );
    }
}
